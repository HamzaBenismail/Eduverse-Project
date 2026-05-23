import base64
import json

from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def test_extract_text_from_plain_text_file():
    payload = {
        "filename": "lesson.txt",
        "mime_type": "text/plain",
        "content_base64": base64.b64encode(b"Variables store values.").decode("ascii"),
    }

    response = client.post("/extract-text", json=payload)

    assert response.status_code == 200
    assert response.json()["text"] == "Variables store values."
    assert response.json()["metadata"]["strategy"] == "plain-text"


def test_generate_notes_can_use_development_fallback(monkeypatch):
    monkeypatch.setenv("OLLAMA_BASE_URL", "http://127.0.0.1:9")
    monkeypatch.setenv("AI_ALLOW_FALLBACK", "true")

    response = client.post(
        "/generate-notes",
        json={
            "title": "lesson.txt",
            "source_text": "Variables store values in memory.",
            "ai_level": 50,
        },
    )

    assert response.status_code == 200
    assert "Notes techniques" in response.json()["notes_markdown"]
    assert response.json()["metadata"]["provider"] == "fallback"


def test_generate_assessment_respects_multiple_choice_mode(monkeypatch):
    calls = []

    async def fake_ollama_generate(prompt, **kwargs):
        calls.append(prompt)
        index = len(calls)

        return (
            json.dumps(
                {
                    "questions": [
                        {
                            "type": "multiple_choice",
                            "prompt": f"Que permettent de conserver les variables en memoire, cas {index} ?",
                            "options": {
                                "A": "Des valeurs",
                                "B": "Des styles CSS uniquement",
                                "C": "Des routes HTTP uniquement",
                                "D": "Des images compilees uniquement",
                            },
                            "correct_option": "A",
                            "points": 1,
                            "metadata": {"source_quote": "Les variables stockent des valeurs en memoire."},
                        }
                    ]
                }
            ),
            {"provider": "ollama"},
        )

    monkeypatch.setattr("app.services.ollama.ollama_generate", fake_ollama_generate)

    response = client.post(
        "/generate-assessment",
        json={
            "title": "Variables",
            "source_text": "Les variables stockent des valeurs en memoire.",
            "question_mode": "multiple_choice",
            "questions_count": 3,
            "ai_level": 50,
        },
    )

    assert response.status_code == 200
    assert len(response.json()["questions"]) == 3
    assert all(question["type"] == "multiple_choice" for question in response.json()["questions"])


def test_generate_assessment_removes_platform_terms_from_questions(monkeypatch):
    async def fake_ollama_generate(prompt, **kwargs):
        return (
            json.dumps(
                {
                    "questions": [
                        {
                            "type": "multiple_choice",
                            "prompt": "Quelle affirmation est correcte concernant programmation / orientee / objetpr ?",
                            "options": {"A": "Bad", "B": "Bad", "C": "Bad", "D": "Bad"},
                            "correct_option": "A",
                            "points": 1,
                        },
                        {
                            "type": "multiple_choice",
                            "prompt": "En Java, quel element permet d'initialiser l'etat d'un objet ?",
                            "options": {
                                "A": "Le constructeur",
                                "B": "Le commentaire",
                                "C": "Le package",
                                "D": "Le fichier CSS",
                            },
                            "correct_option": "A",
                            "points": 1,
                            "metadata": {
                                "source_quote": "un constructeur charge d'initialiser l'etat initial"
                            },
                        },
                        {
                            "type": "open",
                            "prompt": "Explique le role d'une classe en programmation orientee objet.",
                            "expected_answer": "Une classe definit la structure et les comportements des objets.",
                            "points": 2,
                            "metadata": {
                                "source_quote": "En Java, une classe definit un modele d'objet"
                            },
                        },
                    ]
                }
            ),
            {"provider": "ollama"},
        )

    monkeypatch.setattr("app.services.ollama.ollama_generate", fake_ollama_generate)

    response = client.post(
        "/generate-assessment",
        json={
            "title": "Java classes",
            "source_text": (
                "Le service Ollama n'a pas ete joignable. Eduverse a produit une note de developpement.\n"
                "En Java, une classe definit un modele d'objet avec des attributs, des methodes "
                "et un constructeur charge d'initialiser l'etat initial."
            ),
            "question_mode": "mixed",
            "questions_count": 2,
            "multiple_choice_count": 1,
            "open_question_count": 1,
            "ai_level": 50,
        },
    )

    assert response.status_code == 200
    serialized_questions = json.dumps(response.json()["questions"]).lower()
    assert "java" in serialized_questions
    assert "ollama" not in serialized_questions
    assert "eduverse" not in serialized_questions
    assert "support" not in serialized_questions
    assert "programmation / orientee / objetpr" not in serialized_questions


def test_generate_assessment_from_files_extracts_uploaded_sources(monkeypatch):
    calls = []

    async def fake_ollama_generate(prompt, **kwargs):
        calls.append(prompt)
        assert "Java classes define object attributes" in prompt
        index = len(calls)

        if index == 1:
            prompt_text = "What does a Java class define?"
            options = {
                "A": "Object attributes, methods, and constructors",
                "B": "Only database tables",
                "C": "Only CSS styles",
                "D": "Only shell commands",
            }
        else:
            prompt_text = "Which class member can Java classes define?"
            options = {
                "A": "Constructors",
                "B": "A selector",
                "C": "A route",
                "D": "A package lock",
            }

        return (
            json.dumps(
                {
                    "questions": [
                        {
                            "type": "multiple_choice",
                            "prompt": prompt_text,
                            "options": options,
                            "correct_option": "A",
                            "points": 1,
                            "metadata": {
                                "source_quote": "Java classes define object attributes, methods, and constructors."
                            },
                        },
                    ]
                }
            ),
            {"provider": "ollama"},
        )

    monkeypatch.setattr("app.services.ollama.ollama_generate", fake_ollama_generate)

    response = client.post(
        "/generate-assessment-from-files",
        json={
            "title": "Java classes",
            "files": [
                {
                    "filename": "java.txt",
                    "mime_type": "text/plain",
                    "content_base64": base64.b64encode(
                        b"Java classes define object attributes, methods, and constructors."
                    ).decode("ascii"),
                }
            ],
            "question_mode": "multiple_choice",
            "questions_count": 2,
            "multiple_choice_count": 2,
            "open_question_count": 0,
            "ai_level": 50,
        },
    )

    assert response.status_code == 200
    assert len(response.json()["questions"]) == 2
    assert response.json()["metadata"]["source_mode"] == "uploaded_files"
    assert response.json()["metadata"]["file_sources"][0]["filename"] == "java.txt"


def test_generate_assessment_collects_valid_questions_across_rounds(monkeypatch):
    calls = []

    async def fake_ollama_generate(prompt, **kwargs):
        calls.append(prompt)
        if len(calls) == 1:
            questions = [
                {
                    "type": "multiple_choice",
                    "prompt": "Quel mot-cle Java declare une classe ?",
                    "options": {"A": "class", "B": "table", "C": "route", "D": "style"},
                    "correct_option": "A",
                    "points": 1,
                    "metadata": {"source_quote": "Une classe Java est declaree avec class."},
                }
            ]
        else:
            questions = [
                {
                    "type": "multiple_choice",
                    "prompt": "Quel element initialise un objet Java ?",
                    "options": {"A": "Un constructeur", "B": "Un commentaire", "C": "Un import", "D": "Un package"},
                    "correct_option": "A",
                    "points": 1,
                    "metadata": {"source_quote": "Un constructeur initialise les objets."},
                }
            ]

        return json.dumps({"questions": questions}), {"provider": "ollama"}

    monkeypatch.setattr("app.services.ollama.ollama_generate", fake_ollama_generate)

    response = client.post(
        "/generate-assessment",
        json={
            "title": "Java classes",
            "source_text": "Une classe Java est declaree avec class. Un constructeur initialise les objets.",
            "question_mode": "multiple_choice",
            "questions_count": 2,
            "multiple_choice_count": 2,
            "open_question_count": 0,
            "ai_level": 50,
        },
    )

    assert response.status_code == 200
    assert len(response.json()["questions"]) == 2
    assert len(calls) == 2
    assert response.json()["metadata"]["accepted_multiple_choice_count"] == 2
    assert response.json()["metadata"]["missing_total_count"] == 0
    assert response.json()["metadata"]["is_partial"] is False
    assert "grounded_completion_count" not in response.json()["metadata"]


def test_generate_assessment_returns_partial_ai_draft_without_local_completion(monkeypatch):
    monkeypatch.setenv("OLLAMA_ASSESSMENT_ATTEMPTS", "1")
    calls = []

    async def fake_ollama_generate(prompt, **kwargs):
        calls.append(prompt)
        if len(calls) == 1:
            questions = [
                {
                    "type": "multiple_choice",
                    "prompt": "Quel mot-cle Java permet de declarer une classe ?",
                    "options": {"A": "class", "B": "SELECT", "C": "href", "D": "docker"},
                    "correct_option": "A",
                    "points": 1,
                    "metadata": {"source_quote": "En Java, une classe est declaree avec le mot-cle class."},
                }
            ]
        else:
            questions = [
                {
                    "type": "multiple_choice",
                    "prompt": "Que propose Eduverse dans ce support ?",
                    "options": {"A": "Une plateforme", "B": "Une classe", "C": "Un objet", "D": "Un constructeur"},
                    "correct_option": "A",
                    "points": 1,
                    "metadata": {"source_quote": "En Java, une classe est declaree avec le mot-cle class."},
                }
            ]

        return json.dumps({"questions": questions}), {"provider": "ollama"}

    monkeypatch.setattr("app.services.ollama.ollama_generate", fake_ollama_generate)

    response = client.post(
        "/generate-assessment",
        json={
            "title": "Java classes",
            "source_text": "En Java, une classe est declaree avec le mot-cle class. "
            "Un constructeur initialise les objets.",
            "question_mode": "multiple_choice",
            "questions_count": 3,
            "multiple_choice_count": 3,
            "open_question_count": 0,
            "ai_level": 50,
        },
    )

    assert response.status_code == 200
    payload = response.json()
    assert len(payload["questions"]) == 1
    assert payload["metadata"]["is_partial"] is True
    assert payload["metadata"]["requested_multiple_choice_count"] == 3
    assert payload["metadata"]["accepted_multiple_choice_count"] == 1
    assert payload["metadata"]["missing_multiple_choice_count"] == 2
    assert payload["metadata"]["validation_rejection_count"] >= 1
    assert not payload["questions"][0]["prompt"].startswith("Que faut-il retenir concernant")


def test_generate_assessment_fails_when_zero_ai_questions_are_valid(monkeypatch):
    async def fake_ollama_generate(prompt, **kwargs):
        return json.dumps({"questions": []}), {"provider": "ollama"}

    monkeypatch.setattr("app.services.ollama.ollama_generate", fake_ollama_generate)

    response = client.post(
        "/generate-assessment",
        json={
            "title": "Java classes",
            "source_text": "En Java, une classe est declaree avec le mot-cle class.",
            "question_mode": "multiple_choice",
            "questions_count": 1,
            "multiple_choice_count": 1,
            "open_question_count": 0,
            "ai_level": 50,
        },
    )

    assert response.status_code == 502
    assert "Ollama did not produce any valid course-specific assessment questions" in response.json()["detail"]


def test_generate_assessment_does_not_use_heuristic_fallback(monkeypatch):
    monkeypatch.setenv("OLLAMA_BASE_URL", "http://127.0.0.1:9")
    monkeypatch.setenv("AI_ALLOW_FALLBACK", "true")

    response = client.post(
        "/generate-assessment",
        json={
            "title": "Variables",
            "source_text": "Variables store values in memory.",
            "question_mode": "multiple_choice",
            "questions_count": 1,
            "multiple_choice_count": 1,
            "open_question_count": 0,
            "ai_level": 50,
        },
    )

    assert response.status_code == 502
    assert "No heuristic fallback" in response.json()["detail"]


def test_grade_open_answer_uses_fallback_when_ollama_is_unavailable(monkeypatch):
    monkeypatch.setenv("OLLAMA_BASE_URL", "http://127.0.0.1:9")
    monkeypatch.setenv("AI_ALLOW_FALLBACK", "true")

    response = client.post(
        "/grade-open-answer",
        json={
            "question": "What is a variable?",
            "expected_answer": "A variable stores a value in memory.",
            "student_answer": "A variable stores a value.",
            "max_points": 2,
        },
    )

    assert response.status_code == 200
    assert response.json()["score"] > 0
    assert response.json()["metadata"]["provider"] == "fallback"
