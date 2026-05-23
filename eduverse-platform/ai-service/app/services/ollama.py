import json
import os
import re
import time
import unicodedata
from typing import Any, Dict, List, Optional, Tuple

import httpx
from fastapi import HTTPException


QuestionMode = str
BANNED_ASSESSMENT_TERMS = (
    "ollama",
    "eduverse",
    "fallback",
    "assistant ia",
    "service ia",
    "modele ia",
    "modèle ia",
    "support",
    "document fourni",
    "contenu source",
    "fait exact",
)
GENERIC_ASSESSMENT_PATTERNS = (
    "quelle affirmation est correcte concernant",
    "idee principale",
    "idée principale",
    "concept important",
    "notion importante",
    "resume le mieux",
    "résume le mieux",
    "support numero",
    "numero ",
    "support numéro",
)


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
            if response.is_error:
                raise httpx.HTTPStatusError(
                    ollama_error_message(response, model),
                    request=response.request,
                    response=response,
                )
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
    multiple_choice_count: Optional[int],
    open_question_count: Optional[int],
    question_order: str,
    ai_level: Optional[int],
) -> Tuple[List[Dict[str, Any]], Dict[str, Any]]:
    clean_source_text = prepare_assessment_source(source_text)
    if not clean_source_text:
        raise HTTPException(status_code=422, detail="No course content remained after cleaning the selected files.")

    mcq_count, oq_count = resolve_question_counts(
        question_mode,
        questions_count,
        multiple_choice_count,
        open_question_count,
    )
    max_chars = int(os.getenv("OLLAMA_ASSESSMENT_MAX_CHARS", "7000"))

    try:
        questions, metadata = await collect_assessment_questions(
            title=title,
            source_text=clean_source_text,
            question_mode=question_mode,
            multiple_choice_count=mcq_count,
            open_question_count=oq_count,
            question_order=question_order,
            ai_level=ai_level,
            max_chars=max_chars,
        )
        metadata["source_characters_used"] = min(len(clean_source_text), max_chars)
        metadata["quality_gate"] = "strict_ollama_validated"
        return questions, metadata
    except (httpx.HTTPError, ValueError, json.JSONDecodeError) as exc:
        raise HTTPException(
            status_code=502,
            detail=(
                "Assessment generation failed because no valid AI-generated question set could be completed. "
                "No heuristic fallback was used. "
                "Try fewer questions, verify that the extracted text is readable, or use another Ollama model. "
                f"Reason: {exc}"
            ),
        ) from exc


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


async def ollama_generate(
    prompt: str,
    num_predict: Optional[int] = None,
    temperature: Optional[float] = None,
    json_format: bool = False,
) -> Tuple[str, Dict[str, Any]]:
    base_url = os.getenv("OLLAMA_BASE_URL", "http://127.0.0.1:11434")
    model = os.getenv("OLLAMA_MODEL", "llama3.1")
    timeout = float(os.getenv("OLLAMA_TIMEOUT", "45"))
    resolved_num_predict = num_predict or int(os.getenv("OLLAMA_NUM_PREDICT", "900"))
    resolved_temperature = temperature if temperature is not None else float(os.getenv("OLLAMA_TEMPERATURE", "0.2"))
    started_at = time.monotonic()

    async with httpx.AsyncClient(base_url=base_url, timeout=timeout) as client:
        request_payload = {
            "model": model,
            "prompt": prompt,
            "stream": False,
            "options": {
                "num_predict": resolved_num_predict,
                "temperature": resolved_temperature,
            },
        }

        if json_format:
            request_payload["format"] = "json"

        response = await client.post("/api/generate", json=request_payload)
        if response.is_error:
            raise httpx.HTTPStatusError(
                ollama_error_message(response, model),
                request=response.request,
                response=response,
            )

    content = (response.json().get("response") or "").strip()
    if not content:
        raise ValueError("Ollama returned an empty response.")

    return content, {
        "provider": "ollama",
        "model": model,
        "duration_seconds": round(time.monotonic() - started_at, 3),
        "num_predict": resolved_num_predict,
    }


def ollama_error_message(response: httpx.Response, model: str) -> str:
    detail = ""

    try:
        payload = response.json()
        if isinstance(payload, dict):
            detail = str(payload.get("error") or payload.get("detail") or payload)
    except json.JSONDecodeError:
        detail = response.text.strip()

    if not detail:
        detail = response.reason_phrase

    message = f"Ollama returned HTTP {response.status_code} for model '{model}': {detail}"

    if "requires more system memory" in detail.lower():
        message += (
            " Configure a smaller local model, for example after running "
            "`ollama pull qwen2.5:3b`, set OLLAMA_MODEL=qwen2.5:3b in ai-service/.env."
        )

    return message


async def collect_assessment_questions(
    title: str,
    source_text: str,
    question_mode: QuestionMode,
    multiple_choice_count: int,
    open_question_count: int,
    question_order: str,
    ai_level: Optional[int],
    max_chars: int,
) -> Tuple[List[Dict[str, Any]], Dict[str, Any]]:
    attempts = int(os.getenv("OLLAMA_ASSESSMENT_ATTEMPTS", "2"))
    num_predict = int(os.getenv("OLLAMA_ASSESSMENT_NUM_PREDICT", os.getenv("OLLAMA_NUM_PREDICT", "900")))
    configured_batch_num_predict = int(os.getenv("OLLAMA_ASSESSMENT_BATCH_NUM_PREDICT", "1600"))
    accepted: List[Dict[str, Any]] = []
    seen_prompts = set()
    last_metadata: Dict[str, Any] = {}
    rejected_rounds = 0
    facts = assessment_facts(source_text[:max_chars])
    fact_index = 0
    total_requested = multiple_choice_count + open_question_count
    max_generation_rounds = max(1, total_requested * attempts)
    if total_requested > 1:
        batch_plans = []
        if multiple_choice_count > 0:
            batch_plans.append(("multiple_choice", multiple_choice_count, 0, "mcq_first"))
        if open_question_count > 0:
            batch_plans.append(("open", 0, open_question_count, "open_first"))

        for batch_index, (batch_mode, batch_mcq_count, batch_open_count, batch_order) in enumerate(batch_plans):
            batch_total = batch_mcq_count + batch_open_count
            batch_num_predict = max(configured_batch_num_predict, batch_total * 320)
            batch_facts = facts[multiple_choice_count:] if batch_index > 0 and len(facts) > multiple_choice_count else facts

            prompt = build_batch_fact_question_prompt(
                title=title,
                facts=batch_facts,
                multiple_choice_count=batch_mcq_count,
                open_question_count=batch_open_count,
                question_order=batch_order,
                ai_level=ai_level,
            )

            try:
                content, last_metadata = await ollama_generate(prompt, num_predict=batch_num_predict, json_format=True)
                payload = parse_json_response(content)
                candidates = normalize_questions(
                    payload.get("questions", []),
                    batch_mode,
                    batch_mcq_count,
                    batch_open_count,
                    batch_order,
                    source_text=source_text,
                )
                before_count = len(accepted)
                merge_questions(
                    accepted=accepted,
                    candidates=candidates,
                    seen_prompts=seen_prompts,
                    multiple_choice_count=multiple_choice_count,
                    open_question_count=open_question_count,
                )
                if len(accepted) == before_count:
                    rejected_rounds += 1
            except (httpx.HTTPError, ValueError, json.JSONDecodeError) as exc:
                last_metadata = {
                    "provider": "ollama",
                    "batch_generation_error": str(exc) or exc.__class__.__name__,
                    "failed_batch_mode": batch_mode,
                }
                rejected_rounds += 1

    for generation_round in range(1, max_generation_rounds + 1):
        next_type = next_required_question_type(accepted, multiple_choice_count, open_question_count, question_order)
        if not next_type:
            break

        fact = facts[fact_index % len(facts)]
        fact_index += 1
        prompt = build_fact_question_prompt(
            title=title,
            fact=fact,
            question_type=next_type,
            previous_prompts=[question["prompt"] for question in accepted],
            ai_level=ai_level,
            generation_round=generation_round,
        )
        try:
            content, last_metadata = await ollama_generate(prompt, num_predict=num_predict, json_format=True)
            payload = parse_json_response(content)
            candidates = normalize_questions(
                payload.get("questions", []),
                next_type,
                1 if next_type == "multiple_choice" else 0,
                1 if next_type == "open" else 0,
                "as_generated",
                source_text=source_text,
            )
            before_count = len(accepted)
            merge_questions(
                accepted=accepted,
                candidates=candidates,
                seen_prompts=seen_prompts,
                multiple_choice_count=multiple_choice_count,
                open_question_count=open_question_count,
            )
        except (httpx.HTTPError, ValueError, json.JSONDecodeError) as exc:
            last_metadata = {
                "provider": "ollama",
                "question_generation_error": str(exc) or exc.__class__.__name__,
                "failed_question_type": next_type,
            }
            rejected_rounds += 1
            continue

        if len(accepted) == before_count:
            rejected_rounds += 1

    accepted_mcq_count = count_questions(accepted, "multiple_choice")
    accepted_open_count = count_questions(accepted, "open")
    accepted_total_count = accepted_mcq_count + accepted_open_count
    missing_mcq_count = max(0, multiple_choice_count - accepted_mcq_count)
    missing_open_count = max(0, open_question_count - accepted_open_count)

    if accepted_total_count == 0:
        raise ValueError(
            "Ollama did not produce any valid course-specific assessment questions. "
            "Try fewer questions, verify that text extraction is readable, or use a stronger local model."
        )

    metadata = dict(last_metadata)
    metadata["assessment_attempts"] = max_generation_rounds
    metadata["batch_generation_used"] = total_requested > 1
    metadata["rejected_rounds"] = rejected_rounds
    metadata["validation_rejection_count"] = rejected_rounds
    metadata["requested_multiple_choice_count"] = multiple_choice_count
    metadata["requested_open_question_count"] = open_question_count
    metadata["requested_total_count"] = total_requested
    metadata["accepted_multiple_choice_count"] = accepted_mcq_count
    metadata["accepted_open_question_count"] = accepted_open_count
    metadata["accepted_total_count"] = accepted_total_count
    metadata["missing_multiple_choice_count"] = missing_mcq_count
    metadata["missing_open_question_count"] = missing_open_count
    metadata["missing_total_count"] = missing_mcq_count + missing_open_count
    metadata["is_partial"] = accepted_total_count < total_requested

    return order_questions(
        [question for question in accepted if question["type"] == "multiple_choice"][:multiple_choice_count],
        [question for question in accepted if question["type"] == "open"][:open_question_count],
        question_order,
    ), metadata


def count_questions(questions: List[Dict[str, Any]], question_type: str) -> int:
    return len([question for question in questions if question["type"] == question_type])


def next_required_question_type(
    accepted: List[Dict[str, Any]],
    multiple_choice_count: int,
    open_question_count: int,
    question_order: str,
) -> Optional[str]:
    needs_mcq = count_questions(accepted, "multiple_choice") < multiple_choice_count
    needs_open = count_questions(accepted, "open") < open_question_count

    if question_order == "open_first" and needs_open:
        return "open"

    if question_order == "mcq_first" and needs_mcq:
        return "multiple_choice"

    if question_order == "open_first" and needs_mcq:
        return "multiple_choice"

    if question_order == "mcq_first" and needs_open:
        return "open"

    if needs_mcq and needs_open:
        return "multiple_choice" if count_questions(accepted, "multiple_choice") <= count_questions(accepted, "open") else "open"

    if needs_mcq:
        return "multiple_choice"

    if needs_open:
        return "open"

    return None


def merge_questions(
    accepted: List[Dict[str, Any]],
    candidates: List[Dict[str, Any]],
    seen_prompts: set[str],
    multiple_choice_count: int,
    open_question_count: int,
) -> None:
    for question in candidates:
        if (
            question["type"] == "multiple_choice"
            and count_questions(accepted, "multiple_choice") >= multiple_choice_count
        ):
            continue

        if question["type"] == "open" and count_questions(accepted, "open") >= open_question_count:
            continue

        prompt_key = question_fingerprint(question["prompt"])
        if prompt_key in seen_prompts:
            continue

        seen_prompts.add(prompt_key)
        accepted.append(question)


def assessment_facts(source_text: str) -> List[str]:
    candidates = [
        normalize_sentence(fragment)
        for fragment in re.split(r"(?<=[.!?;])\s+|\n+", source_text)
    ]
    facts = [
        fact
        for fact in deduplicate_preserving_order(candidates)
        if len(fact.split()) >= 5 and not is_course_noise_line(fact) and is_useful_assessment_fact(fact)
    ]

    if facts:
        return facts

    compact = normalize_sentence(source_text)
    if compact:
        return [compact]

    raise ValueError("No usable course facts were found after cleaning the selected files.")


def build_fact_question_prompt(
    title: str,
    fact: str,
    question_type: str,
    previous_prompts: List[str],
    ai_level: Optional[int],
    generation_round: int,
) -> str:
    level = "non precise" if ai_level is None else f"{ai_level}%"
    previous_section = ""

    if previous_prompts:
        previous_section = "\nQuestions deja acceptees a ne pas repeter:\n" + "\n".join(
            f"- {prompt}" for prompt in previous_prompts
        )

    if question_type == "multiple_choice":
        schema = """
{"questions":[{"type":"multiple_choice","prompt":"...","options":{"A":"...","B":"...","C":"...","D":"..."},"correct_option":"A","points":1,"metadata":{"source_quote":"FAIT EXACT"}}]}
""".strip()
    else:
        schema = """
{"questions":[{"type":"open","prompt":"...","expected_answer":"...","points":2,"metadata":{"source_quote":"FAIT EXACT"}}]}
""".strip()

    return f"""
Retourne uniquement un objet JSON valide.
Genere exactement 1 question de type {question_type} en francais.
Titre du cours: {title}
Tour de generation: {generation_round}
Niveau d'assistance IA: {level}

FAIT EXACT:
{fact}

Regles:
- Utilise uniquement le FAIT EXACT. N'ajoute aucune notion externe.
- metadata.source_quote doit etre exactement le FAIT EXACT, sans reformulation.
- La question et la reponse correcte doivent etre directement justifiees par ce fait.
- Pour un QCM, les trois mauvaises reponses doivent rester plausibles mais clairement fausses par rapport au fait.
- Pour une question ouverte, expected_answer doit reprendre les elements importants du fait.
- Ne mentionne jamais Eduverse, Ollama, assistant IA, service IA, support, source, document ou fait exact.
- Ne genere pas de question vague comme "idee principale" ou "quelle affirmation est correcte".
{previous_section}

Schema obligatoire:
{schema}
""".strip()


def build_batch_fact_question_prompt(
    title: str,
    facts: List[str],
    multiple_choice_count: int,
    open_question_count: int,
    question_order: str,
    ai_level: Optional[int],
) -> str:
    total_requested = multiple_choice_count + open_question_count
    level = "non precise" if ai_level is None else f"{ai_level}%"
    fact_limit = min(len(facts), max(total_requested, 1))
    facts_section = "\n".join(f"{index}. {fact}" for index, fact in enumerate(facts[:fact_limit], start=1))
    if multiple_choice_count > 0 and open_question_count > 0:
        schema = """{"questions":[{"type":"multiple_choice","prompt":"...","options":{"A":"...","B":"...","C":"...","D":"..."},"correct_option":"A","points":1,"metadata":{"source_quote":"un fait exact de la liste"}},{"type":"open","prompt":"...","expected_answer":"...","points":2,"metadata":{"source_quote":"un fait exact de la liste"}}]}"""
    elif multiple_choice_count > 0:
        schema = """{"questions":[{"type":"multiple_choice","prompt":"...","options":{"A":"...","B":"...","C":"...","D":"..."},"correct_option":"A","points":1,"metadata":{"source_quote":"un fait exact de la liste"}}]}"""
    else:
        schema = """{"questions":[{"type":"open","prompt":"...","expected_answer":"...","points":2,"metadata":{"source_quote":"un fait exact de la liste"}}]}"""

    return f"""
Retourne uniquement un objet JSON valide.
Genere une evaluation en francais a partir des faits exacts ci-dessous.
Titre du cours: {title}
Nombre total de questions: {total_requested}
Nombre de QCM: {multiple_choice_count}
Nombre de questions ouvertes: {open_question_count}
Ordre demande: {question_order}
Niveau d'assistance IA: {level}

FAITS EXACTS AUTORISES:
{facts_section}

Regles:
- Utilise uniquement les FAITS EXACTS AUTORISES. N'ajoute aucune notion externe.
- Genere exactement {total_requested} question(s): une question pour chaque fait numerote.
- Chaque question doit avoir metadata.source_quote avec un fait exact copie depuis la liste, sans reformulation.
- Ne cree pas de question sur le nom du fichier, le nom du professeur, Eduverse, Ollama, le service IA ou le mot support.
- Les questions doivent viser des notions concretes du cours: definition, classe, objet, methode, attribut, constructeur, syntaxe, regle ou exemple.
- Pour un QCM, la bonne option doit reprendre la notion correcte du fait cite.
- Pour une question ouverte, expected_answer doit reprendre les elements importants du fait cite.
- Evite les questions vagues comme "idee principale", "quelle affirmation est correcte" ou "concept important".
- Ne repete pas deux fois le meme enonce.

Schema obligatoire:
{schema}
""".strip()


def build_assessment_prompt(
    title: str,
    source_text: str,
    question_mode: QuestionMode,
    questions_count: int,
    multiple_choice_count: int,
    open_question_count: int,
    question_order: str,
    ai_level: Optional[int],
    max_chars: int,
    previous_prompts: Optional[List[str]] = None,
    attempt: int = 1,
) -> str:
    limited_text = source_text[:max_chars]
    level = "non precise" if ai_level is None else f"{ai_level}%"
    previous_section = ""

    if previous_prompts:
        previous_section = "\nQuestions deja acceptees a ne pas repeter:\n" + "\n".join(
            f"- {prompt}" for prompt in previous_prompts
        )

    return f"""
Tu es un generateur d'evaluations pedagogiques specialise dans l'enseignement de la programmation.

Genere une evaluation en francais a partir du cours ci-dessous.
Tour de generation: {attempt}.
Mode de questions demande: {question_mode}.
Nombre exact de questions candidates: {questions_count}.
Nombre exact de QCM candidates: {multiple_choice_count}.
Nombre exact de questions ouvertes candidates: {open_question_count}.
Ordre demande: {question_order}.
Niveau d'assistance IA de la classe: {level}.

Contraintes strictes:
- Reponds uniquement avec un objet JSON valide.
- La racine doit contenir une cle "questions".
- Chaque question doit avoir: type, prompt, points.
- type vaut uniquement "multiple_choice" ou "open".
- Pour multiple_choice, ajoute options avec les cles A, B, C, D et correct_option.
- Pour open, ajoute expected_answer.
- Les questions doivent porter sur des notions concretes du cours, pas sur des formulations vagues.
- Les mauvaises options doivent etre plausibles mais fausses dans le contexte du cours.
- Les reponses attendues doivent etre utiles pour une correction pedagogique.
- Chaque question doit viser un element explicitement present dans le cours: syntaxe, mot-cle, classe, methode, regle, exemple, erreur courante ou definition.
- Chaque question doit contenir metadata.source_quote avec une citation exacte de 6 a 25 mots copiee depuis le cours.
- La question, la bonne reponse et la reponse attendue doivent etre justifiees uniquement par metadata.source_quote.
- Ne cree jamais de question a partir du nom de l'enseignant, du titre de page, d'un numero de diapositive ou d'un fragment mal extrait.
- Ne repete pas deux questions sur le meme concept.
- Evite les questions vagues comme "idee principale", "concept important", "quel enonce resume", "quelle affirmation est correcte concernant" ou "support numero".
- N'utilise jamais les mots Eduverse, Ollama, fallback, assistant IA, service IA, support ou contenu source dans les questions, options ou reponses attendues.
- Si le cours parle de Java, PHP, Python ou d'un autre langage, les questions doivent citer les notions du langage et non la plateforme.
- N'ajoute aucun texte hors JSON.
{previous_section}

Titre: {title}

Cours:
{limited_text}
""".strip()


def build_grading_prompt(
    question: str,
    expected_answer: Optional[str],
    student_answer: str,
    max_points: float,
) -> str:
    return f"""
Tu es un correcteur pedagogique de programmation.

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
    multiple_choice_count: int,
    open_question_count: int,
    question_order: str,
    source_text: str = "",
) -> List[Dict[str, Any]]:
    normalized = []
    seen_prompts = set()

    for question in questions:
        question_type = question.get("type")
        if question_type not in {"multiple_choice", "open"}:
            continue

        if question_mode == "open" and question_type != "open":
            continue

        if question_mode == "multiple_choice" and question_type != "multiple_choice":
            continue

        prompt = clean_question_prompt(str(question.get("prompt") or "").strip())
        if not prompt:
            continue

        prompt_key = question_fingerprint(prompt)
        if prompt_key in seen_prompts:
            continue

        metadata = dict(question.get("metadata") or {})
        source_quote = str(question.get("source_quote") or metadata.get("source_quote") or "").strip()
        if not source_quote or is_placeholder_source_quote(source_quote):
            continue

        metadata["source_quote"] = source_quote

        default_points = 1 if question_type == "multiple_choice" else 2
        item = {
            "type": question_type,
            "prompt": prompt,
            "points": float(question.get("points") or default_points),
            "metadata": metadata,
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

        if contains_banned_assessment_terms(item):
            continue

        if contains_generic_assessment_pattern(item):
            continue

        if source_text and not is_grounded_question(item, source_text):
            continue

        if source_text and not has_grounded_answer(item):
            continue

        seen_prompts.add(prompt_key)
        normalized.append(item)

    mcq = [question for question in normalized if question["type"] == "multiple_choice"][:multiple_choice_count]
    open_questions = [question for question in normalized if question["type"] == "open"][:open_question_count]

    return order_questions(mcq, open_questions, question_order)


def resolve_question_counts(
    question_mode: QuestionMode,
    questions_count: int,
    multiple_choice_count: Optional[int],
    open_question_count: Optional[int],
) -> Tuple[int, int]:
    if multiple_choice_count is not None or open_question_count is not None:
        return multiple_choice_count or 0, open_question_count or 0

    if question_mode == "multiple_choice":
        return questions_count, 0

    if question_mode == "open":
        return 0, questions_count

    return (questions_count + 1) // 2, questions_count // 2


def order_questions(
    mcq: List[Dict[str, Any]],
    open_questions: List[Dict[str, Any]],
    question_order: str,
) -> List[Dict[str, Any]]:
    if question_order == "mcq_first":
        return mcq + open_questions

    if question_order == "open_first":
        return open_questions + mcq

    ordered = []
    while mcq or open_questions:
        if mcq:
            ordered.append(mcq.pop(0))
        if open_questions:
            ordered.append(open_questions.pop(0))

    return ordered


def prepare_assessment_source(source_text: str) -> str:
    source_text = sanitize_assessment_source(source_text)
    lines = []

    for raw_line in source_text.split("\n"):
        raw_line = raw_line.strip()
        ends_sentence = bool(re.search(r"[.!?]\s*$", raw_line))
        line = normalize_sentence(raw_line)
        line = re.sub(r"^[\s\-\u2022\u25aa\u25ab\u2023]+", "", line)
        line = re.sub(r"(?<=[a-z])Pr\s*:\s*[^.?!\n]+", "", line)
        line = re.sub(r"\bPr\s*:\s*[^.?!\n]+", "", line, flags=re.IGNORECASE)
        line = re.sub(r"\b(?:M|Mr|Mme|Dr)\.?\s*[A-Z][A-Z ._-]{2,}", "", line)
        line = normalize_sentence(line)

        if not line or is_course_noise_line(line):
            continue

        lines.append((line, ends_sentence))

    cleaned = "\n".join(deduplicate_preserving_order(merge_wrapped_lines(lines)))
    cleaned = re.sub(r"\n{3,}", "\n\n", cleaned)

    return cleaned.strip()


def merge_wrapped_lines(lines: List[Tuple[str, bool]]) -> List[str]:
    merged = []
    buffer: List[str] = []
    buffer_ends_sentence = False

    for line, ends_sentence in lines:
        if not buffer:
            buffer = [line]
            buffer_ends_sentence = ends_sentence
            continue

        if buffer_ends_sentence or starts_new_course_fact(line):
            merged.append(normalize_sentence(" ".join(buffer)))
            buffer = [line]
        else:
            buffer.append(line)

        buffer_ends_sentence = ends_sentence

        if len(" ".join(buffer).split()) >= 60:
            merged.append(normalize_sentence(" ".join(buffer)))
            buffer = []
            buffer_ends_sentence = False

    if buffer:
        merged.append(normalize_sentence(" ".join(buffer)))

    return merged


def starts_new_course_fact(line: str) -> bool:
    lowered = line.lower()
    starters = (
        "exemple",
        "de manière générale",
        "de maniere generale",
        "ce concept",
        "un objet",
        "une classe",
        "chaque objet",
        "en d'autres termes",
        "objet informatique",
        "la classification",
        "l'objet",
        "l’objet",
        "les traitements",
    )

    return lowered.startswith(starters)


def is_course_noise_line(line: str) -> bool:
    lowered = line.lower()
    if re.match(r"^#+\s+", line):
        return True

    if re.fullmatch(r"[-_]{3,}", line):
        return True

    if re.fullmatch(r".*\.(pdf|docx|pptx|txt|java|py|php|js|ts|vue)$", lowered):
        return True

    if "@" in line:
        return True

    if re.search(r"\bdu\s+\d+\s+au\s+\d+|\b\d{4}\b", lowered):
        return True

    if any(marker in lowered for marker in ("universite", "faculte", "annee universitaire", "page ")):
        return True

    if re.fullmatch(r"\d+", line):
        return True

    if len(line) < 12 and not any(char in line for char in "{}();=<>"):
        return True

    if looks_like_heading(line):
        return True

    return False


def looks_like_heading(line: str) -> bool:
    lowered = f" {line.lower()} "
    words = re.findall(r"\w+", lowered)

    if line[:1].islower():
        return False

    if len(words) > 5 or any(char in line for char in "=():;{}"):
        return False

    verb_markers = (
        " est ",
        " sont ",
        " signifie ",
        " permet ",
        " organise ",
        " comprend ",
        " regroupe ",
        " possede ",
        " possède ",
        " initialise ",
        " protege ",
        " protège ",
        " caracterise ",
        " caractérise ",
        " distingue ",
        " represente ",
        " représente ",
        " definit ",
        " définit ",
        " peut ",
        " store ",
        " stores ",
        " define ",
        " defines ",
        " contain ",
        " contains ",
    )

    return not any(marker in lowered for marker in verb_markers)


def is_useful_assessment_fact(fact: str) -> bool:
    lowered = f" {fact.lower()} "
    words = re.findall(r"\w+", lowered)
    verb_markers = (
        " a ",
        " est ",
        " sont ",
        " signifie ",
        " permet ",
        " organise ",
        " comprend ",
        " regroupe ",
        " possede ",
        " possède ",
        " initialise ",
        " protege ",
        " protège ",
        " caracterise ",
        " caractérise ",
        " distingue ",
        " represente ",
        " représente ",
        " definit ",
        " définit ",
        " decrit ",
        " décrit ",
        " appelle ",
        " consistant ",
        " peut ",
    )

    if len(words) < 6:
        return False

    if len(re.findall(r"[a-zA-ZÀ-ÿ]{3,}", fact)) < 5:
        return False

    if re.search(r"\b(?:de|du|des|la|le|les|un|une|et|ou|à|a|dans|par|pour|avec)$", lowered.strip()):
        return False

    if lowered.strip().startswith(("et ", "données ", "donnees ", "description ")):
        return False

    if not any(marker in lowered for marker in verb_markers) and not any(char in fact for char in "{}=();"):
        return False

    if len(re.findall(r"[^\w\sÀ-ÿ.,;:()'’\"-]", fact)) > max(2, len(words) // 3):
        return False

    return not looks_like_heading(fact)


def deduplicate_preserving_order(lines: List[str]) -> List[str]:
    seen = set()
    unique = []

    for line in lines:
        key = question_fingerprint(line)
        if key in seen:
            continue

        seen.add(key)
        unique.append(line)

    return unique


def question_fingerprint(text: str) -> str:
    return re.sub(r"\W+", " ", text.lower()).strip()


def clean_question_prompt(prompt: str) -> str:
    cleaned = re.sub(
        r"^\s*(?:selon|d'apres|d apres|d'après)\s+le\s+fait\s+exact\s*,?\s*",
        "",
        prompt,
        flags=re.IGNORECASE,
    )
    cleaned = re.sub(r"^\s*fait\s+exact\s*:?\s*", "", cleaned, flags=re.IGNORECASE).strip()

    if not cleaned:
        return prompt

    return cleaned[:1].upper() + cleaned[1:]


def normalize_sentence(sentence: str) -> str:
    return re.sub(r"\s+", " ", sentence).strip(" .:-")


def sanitize_assessment_source(source_text: str) -> str:
    cleaned = source_text.replace("\r\n", "\n").replace("\r", "\n")
    cleaned = re.sub(
        r"^.*\b(?:Ollama|Eduverse|fallback|assistant IA|service IA|modele IA|modèle IA)\b.*$",
        " ",
        cleaned,
        flags=re.IGNORECASE | re.MULTILINE,
    )
    cleaned = re.sub(r"\bsupport\b", "cours", cleaned, flags=re.IGNORECASE)
    cleaned = re.sub(r"[ \t]+", " ", cleaned)
    cleaned = re.sub(r"\n{3,}", "\n\n", cleaned)
    return cleaned.strip()


def contains_banned_assessment_terms(value: Any) -> bool:
    if isinstance(value, dict):
        return any(contains_banned_assessment_terms(item) for item in value.values())

    if isinstance(value, list):
        return any(contains_banned_assessment_terms(item) for item in value)

    text = str(value).lower()
    return any(
        term in text if " " in term else re.search(rf"\b{re.escape(term)}\b", text)
        for term in BANNED_ASSESSMENT_TERMS
    )


def contains_generic_assessment_pattern(value: Any) -> bool:
    if isinstance(value, dict):
        return any(contains_generic_assessment_pattern(item) for item in value.values())

    if isinstance(value, list):
        return any(contains_generic_assessment_pattern(item) for item in value)

    text = str(value).lower()
    return any(pattern in text for pattern in GENERIC_ASSESSMENT_PATTERNS)


def is_grounded_question(question: Dict[str, Any], source_text: str) -> bool:
    quote = str((question.get("metadata") or {}).get("source_quote") or "").strip()
    if len(quote.split()) < 4:
        return False

    normalized_quote = normalize_for_grounding(quote)
    normalized_source = normalize_for_grounding(source_text)

    return normalized_quote in normalized_source


def is_placeholder_source_quote(quote: str) -> bool:
    return normalize_for_grounding(quote) in {"fait exact", "source quote", "citation exacte"}


def has_grounded_answer(question: Dict[str, Any]) -> bool:
    quote = str((question.get("metadata") or {}).get("source_quote") or "")
    quote_words = important_words(quote)

    if not quote_words:
        return False

    if question["type"] == "multiple_choice":
        correct_option = question.get("correct_option")
        options = question.get("options") or {}
        answer_text = str(options.get(correct_option) or "")
    else:
        answer_text = str(question.get("expected_answer") or "")

    answer_words = important_words(answer_text)

    if not answer_words:
        return False

    overlap_count = len(answer_words.intersection(quote_words))
    required_overlap = 1 if len(answer_words) <= 2 else 2

    return overlap_count >= required_overlap


def normalize_for_grounding(text: str) -> str:
    text = "".join(
        char
        for char in unicodedata.normalize("NFKD", text)
        if not unicodedata.combining(char)
    )
    text = re.sub(r"[^\w\s]", " ", text.lower())
    return re.sub(r"\s+", " ", text).strip()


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
        normalize_important_word(word)
        for word in re.split(r"\W+", normalize_for_grounding(text))
        if len(word) >= 4
    }


def normalize_important_word(word: str) -> str:
    if len(word) > 5 and word.endswith("s"):
        return word[:-1]

    return word


def clamp_score(score: float, max_points: float) -> float:
    return min(max_points, max(0, score))
