import json
import os
import re
import time
from typing import Any, Dict, List, Optional, Tuple

import httpx
from fastapi import HTTPException


QuestionMode = str

async def generate_notes(
    title: Optional[str],
    source_text: str,
    ai_level: Optional[int],
) -> Tuple[str, Dict[str, Any]]:
    base_url = os.getenv("OLLAMA_BASE_URL", "http://127.0.0.1:11434")
    model = os.getenv("OLLAMA_MODEL", "llama3.1")
    timeout = float(os.getenv("OLLAMA_TIMEOUT", "45"))
    max_chars = int(os.getenv("OLLAMA_MAX_CHARS", "6000"))
    num_predict = int(os.getenv("OLLAMA_NUM_PREDICT", "900"))
    temperature = float(os.getenv("OLLAMA_TEMPERATURE", "0.2"))
    allow_fallback = os.getenv("AI_ALLOW_FALLBACK", "true").lower() == "true"
    prompt = build_notes_prompt(
        title=title,
        source_text=source_text,
        ai_level=ai_level,
        max_chars=max_chars,
    )
    started_at = time.monotonic()

    try:
        async with httpx.AsyncClient(base_url=base_url, timeout=timeout) as client:
            response = await client.post(
                "/api/generate",
                json={
                    "model": model,
                    "prompt": prompt,
                    "stream": False,
                    "options": {
                        "num_predict": num_predict,
                        "temperature": temperature,
                    },
                },
            )
            response.raise_for_status()
    except httpx.HTTPError as exc:
        if allow_fallback:
            return fallback_notes(title, source_text), {
                "provider": "fallback",
                "model": model,
                "timeout_seconds": timeout,
                "source_characters_used": min(len(source_text), max_chars),
                "fallback_reason": str(exc),
            }

        raise HTTPException(status_code=502, detail=f"Ollama request failed: {exc}") from exc

    payload = response.json()
    notes = (payload.get("response") or "").strip()

    if not notes:
        raise HTTPException(status_code=502, detail="Ollama returned an empty response.")

    return notes, {
        "provider": "ollama",
        "model": model,
        "duration_seconds": round(time.monotonic() - started_at, 3),
        "source_characters_used": min(len(source_text), max_chars),
        "num_predict": num_predict,
    }


def build_notes_prompt(
    title: Optional[str],
    source_text: str,
    ai_level: Optional[int],
    max_chars: int,
) -> str:
    limited_text = source_text[:max_chars]
    level = "non precise" if ai_level is None else f"{ai_level}%"

    return f"""
Tu es Eduverse, un assistant pedagogique specialise dans l'enseignement de la programmation.

Transforme le contenu ci-dessous en notes techniques structurees en francais.
Le niveau d'assistance IA autorise pour ce contexte est: {level}.

Contraintes de sortie:
- Reponds uniquement en Markdown.
- Commence par un titre clair.
- Ajoute un resume court.
- Liste les concepts importants.
- Explique les notions progressivement.
- Ajoute des exemples de code lorsque le contenu s'y prete.
- Ajoute une section d'exercices pratiques.
- Ne fabrique pas de details qui ne sont pas deduisibles du contenu.

Titre source: {title or "Document sans titre"}

Contenu source:
{limited_text}
""".strip()


def fallback_notes(title: Optional[str], source_text: str) -> str:
    preview = source_text[:1200].strip()
    display_title = title or "Document sans titre"

    return f"""# Notes techniques - {display_title}

## Resume

Le service Ollama n'a pas ete joignable pendant cette generation. Eduverse a donc produit une version de developpement basee sur le texte extrait afin de garder le flux fonctionnel.

## Contenu extrait

```text
{preview}
```

## Points a retenir

- Identifier les concepts principaux du support.
- Transformer les definitions en explications progressives.
- Reperer les exemples de code et les relier aux notions du cours.
- Preparer des exercices courts a partir des parties les plus importantes.

## Exercices pratiques proposes

1. Resumer le support en cinq idees essentielles.
2. Relever les mots-cles techniques et donner une definition pour chacun.
3. Creer un petit exercice de programmation inspire du contenu.
"""


async def generate_assessment(
    title: str,
    source_text: str,
    question_mode: QuestionMode,
    questions_count: int,
    ai_level: Optional[int],
) -> Tuple[List[Dict[str, Any]], Dict[str, Any]]:
    max_chars = int(os.getenv("OLLAMA_ASSESSMENT_MAX_CHARS", "7000"))
    prompt = build_assessment_prompt(
        title=title,
        source_text=source_text,
        question_mode=question_mode,
        questions_count=questions_count,
        ai_level=ai_level,
        max_chars=max_chars,
    )

    try:
        content, metadata = await ollama_generate(prompt)
        payload = parse_json_response(content)
        questions = normalize_questions(payload.get("questions", []), question_mode, questions_count)

        if not questions:
            raise ValueError("No valid questions were found in the Ollama response.")

        metadata["source_characters_used"] = min(len(source_text), max_chars)
        return questions, metadata
    except (httpx.HTTPError, ValueError, json.JSONDecodeError) as exc:
        if os.getenv("AI_ALLOW_FALLBACK", "true").lower() == "true":
            return fallback_assessment(source_text, question_mode, questions_count), {
                "provider": "fallback",
                "fallback_reason": str(exc),
                "source_characters_used": min(len(source_text), max_chars),
            }

        raise HTTPException(status_code=502, detail=f"Assessment generation failed: {exc}") from exc


async def grade_open_answer(
    question: str,
    expected_answer: Optional[str],
    student_answer: str,
    max_points: float,
) -> Tuple[float, str, Dict[str, Any]]:
    prompt = build_grading_prompt(question, expected_answer, student_answer, max_points)

    try:
        content, metadata = await ollama_generate(prompt)
        payload = parse_json_response(content)
        score = clamp_score(float(payload.get("score", 0)), max_points)
        feedback = str(payload.get("feedback") or "Reponse corrigee automatiquement.")
        metadata["strategy"] = "ollama_open_answer_grading"

        return score, feedback, metadata
    except (httpx.HTTPError, ValueError, json.JSONDecodeError) as exc:
        if os.getenv("AI_ALLOW_FALLBACK", "true").lower() == "true":
            score, feedback = fallback_open_grade(expected_answer, student_answer, max_points)
            return score, feedback, {
                "provider": "fallback",
                "strategy": "keyword_overlap",
                "fallback_reason": str(exc),
            }

        raise HTTPException(status_code=502, detail=f"Open-answer grading failed: {exc}") from exc


async def ollama_generate(prompt: str) -> Tuple[str, Dict[str, Any]]:
    base_url = os.getenv("OLLAMA_BASE_URL", "http://127.0.0.1:11434")
    model = os.getenv("OLLAMA_MODEL", "llama3.1")
    timeout = float(os.getenv("OLLAMA_TIMEOUT", "45"))
    num_predict = int(os.getenv("OLLAMA_NUM_PREDICT", "900"))
    temperature = float(os.getenv("OLLAMA_TEMPERATURE", "0.2"))
    started_at = time.monotonic()

    async with httpx.AsyncClient(base_url=base_url, timeout=timeout) as client:
        response = await client.post(
            "/api/generate",
            json={
                "model": model,
                "prompt": prompt,
                "stream": False,
                "options": {
                    "num_predict": num_predict,
                    "temperature": temperature,
                },
            },
        )
        response.raise_for_status()

    content = (response.json().get("response") or "").strip()
    if not content:
        raise ValueError("Ollama returned an empty response.")

    return content, {
        "provider": "ollama",
        "model": model,
        "duration_seconds": round(time.monotonic() - started_at, 3),
        "num_predict": num_predict,
    }


def build_assessment_prompt(
    title: str,
    source_text: str,
    question_mode: QuestionMode,
    questions_count: int,
    ai_level: Optional[int],
    max_chars: int,
) -> str:
    limited_text = source_text[:max_chars]
    level = "non precise" if ai_level is None else f"{ai_level}%"

    return f"""
Tu es Eduverse, un assistant pedagogique pour l'enseignement de la programmation.

Genere une evaluation en francais a partir du contenu source.
Mode de questions demande: {question_mode}.
Nombre exact de questions: {questions_count}.
Niveau d'assistance IA de la classe: {level}.

Contraintes strictes:
- Reponds uniquement avec un objet JSON valide.
- La racine doit contenir une cle "questions".
- Chaque question doit avoir: type, prompt, points.
- type vaut uniquement "multiple_choice" ou "open".
- Pour multiple_choice, ajoute options avec les cles A, B, C, D et correct_option.
- Pour open, ajoute expected_answer.
- N'ajoute aucun texte hors JSON.

Titre: {title}

Contenu source:
{limited_text}
""".strip()


def build_grading_prompt(
    question: str,
    expected_answer: Optional[str],
    student_answer: str,
    max_points: float,
) -> str:
    return f"""
Tu es Eduverse, un correcteur pedagogique de programmation.

Corrige la reponse ouverte de l'etudiant.
Retourne uniquement un objet JSON valide avec:
- score: nombre entre 0 et {max_points}
- feedback: feedback court, clair et utile en francais

Question:
{question}

Reponse attendue:
{expected_answer or "Non fournie"}

Reponse etudiante:
{student_answer}
""".strip()


def parse_json_response(content: str) -> Dict[str, Any]:
    try:
        return json.loads(content)
    except json.JSONDecodeError:
        match = re.search(r"\{.*\}", content, re.DOTALL)
        if not match:
            raise

        return json.loads(match.group(0))


def normalize_questions(
    questions: List[Dict[str, Any]],
    question_mode: QuestionMode,
    questions_count: int,
) -> List[Dict[str, Any]]:
    normalized = []

    for question in questions:
        question_type = question.get("type")
        if question_type not in {"multiple_choice", "open"}:
            continue

        if question_mode == "open" and question_type != "open":
            continue

        if question_mode == "multiple_choice" and question_type != "multiple_choice":
            continue

        prompt = str(question.get("prompt") or "").strip()
        if not prompt:
            continue

        item = {
            "type": question_type,
            "prompt": prompt,
            "points": float(question.get("points") or 1),
            "metadata": question.get("metadata") or {},
        }

        if question_type == "multiple_choice":
            options = question.get("options") or {}
            correct_option = str(question.get("correct_option") or "").upper()
            if not options or correct_option not in options:
                continue

            item["options"] = options
            item["correct_option"] = correct_option
        else:
            item["expected_answer"] = str(question.get("expected_answer") or "").strip()

        normalized.append(item)

        if len(normalized) >= questions_count:
            break

    return normalized


def fallback_assessment(
    source_text: str,
    question_mode: QuestionMode,
    questions_count: int,
) -> List[Dict[str, Any]]:
    source_preview = " ".join(source_text.split())[:500]
    questions = []

    for index in range(questions_count):
        question_type = fallback_question_type(question_mode, index)

        if question_type == "multiple_choice":
            questions.append(
                {
                    "type": "multiple_choice",
                    "prompt": f"Quel enonce resume le mieux l'idee principale numero {index + 1} du support ?",
                    "options": {
                        "A": "Le support presente un concept technique a comprendre.",
                        "B": "Le support ne contient aucun contenu exploitable.",
                        "C": "Le support concerne uniquement la gestion administrative.",
                        "D": "Le support demande d'ignorer les exemples.",
                    },
                    "correct_option": "A",
                    "points": 1,
                    "metadata": {"source_preview": source_preview},
                }
            )
        else:
            questions.append(
                {
                    "type": "open",
                    "prompt": f"Explique avec tes mots un concept important du support numero {index + 1}.",
                    "expected_answer": source_preview,
                    "points": 1,
                    "metadata": {"source_preview": source_preview},
                }
            )

    return questions


def fallback_question_type(question_mode: QuestionMode, index: int) -> str:
    if question_mode == "multiple_choice":
        return "multiple_choice"

    if question_mode == "open":
        return "open"

    return "multiple_choice" if index % 2 == 0 else "open"


def fallback_open_grade(
    expected_answer: Optional[str],
    student_answer: str,
    max_points: float,
) -> Tuple[float, str]:
    expected_words = important_words(expected_answer or "")
    student_words = important_words(student_answer)

    if not expected_words:
        ratio = 0.5 if student_answer.strip() else 0
    else:
        ratio = len(expected_words.intersection(student_words)) / max(1, len(expected_words))

    score = clamp_score(round(max_points * min(1, ratio), 2), max_points)

    return score, "Correction automatique heuristique basee sur les mots-cles attendus."


def important_words(text: str) -> set[str]:
    return {
        word
        for word in re.split(r"\W+", text.lower())
        if len(word) >= 4
    }


def clamp_score(score: float, max_points: float) -> float:
    return min(max_points, max(0, score))
