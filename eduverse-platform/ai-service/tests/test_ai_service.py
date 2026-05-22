import base64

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
    monkeypatch.setenv("OLLAMA_BASE_URL", "http://127.0.0.1:9")
    monkeypatch.setenv("AI_ALLOW_FALLBACK", "true")

    response = client.post(
        "/generate-assessment",
        json={
            "title": "Variables",
            "source_text": "Variables store values in memory.",
            "question_mode": "multiple_choice",
            "questions_count": 3,
            "ai_level": 50,
        },
    )

    assert response.status_code == 200
    assert len(response.json()["questions"]) == 3
    assert all(question["type"] == "multiple_choice" for question in response.json()["questions"])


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
