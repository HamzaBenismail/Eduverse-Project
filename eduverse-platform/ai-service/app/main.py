from fastapi import FastAPI
from dotenv import load_dotenv

from app.schemas import (
    ExtractTextRequest,
    ExtractTextResponse,
    GenerateAssessmentRequest,
    GenerateAssessmentResponse,
    GenerateNotesRequest,
    GenerateNotesResponse,
    GradeOpenAnswerRequest,
    GradeOpenAnswerResponse,
)
from app.services.extraction import extract_text_from_payload
from app.services.ollama import generate_assessment, generate_notes, grade_open_answer

load_dotenv()

app = FastAPI(
    title="Eduverse AI Service",
    description="Internal service for text extraction and Ollama-powered content generation.",
    version="0.2.0",
)


@app.get("/health")
async def health():
    return {"status": "ok", "service": "eduverse-ai-service"}


@app.post("/extract-text", response_model=ExtractTextResponse)
async def extract_text(payload: ExtractTextRequest):
    text, metadata = extract_text_from_payload(
        filename=payload.filename,
        mime_type=payload.mime_type,
        content_base64=payload.content_base64,
    )

    return ExtractTextResponse(text=text, metadata=metadata)


@app.post("/generate-notes", response_model=GenerateNotesResponse)
async def create_notes(payload: GenerateNotesRequest):
    notes, metadata = await generate_notes(
        title=payload.title,
        source_text=payload.source_text,
        ai_level=payload.ai_level,
    )

    return GenerateNotesResponse(
        title=payload.title or "Notes Eduverse",
        notes_markdown=notes,
        metadata=metadata,
    )


@app.post("/generate-assessment", response_model=GenerateAssessmentResponse)
async def create_assessment(payload: GenerateAssessmentRequest):
    questions, metadata = await generate_assessment(
        title=payload.title,
        source_text=payload.source_text,
        question_mode=payload.question_mode,
        questions_count=payload.questions_count,
        ai_level=payload.ai_level,
    )

    return GenerateAssessmentResponse(
        title=payload.title,
        questions=questions,
        metadata=metadata,
    )


@app.post("/grade-open-answer", response_model=GradeOpenAnswerResponse)
async def grade_answer(payload: GradeOpenAnswerRequest):
    score, feedback, metadata = await grade_open_answer(
        question=payload.question,
        expected_answer=payload.expected_answer,
        student_answer=payload.student_answer,
        max_points=payload.max_points,
    )

    return GradeOpenAnswerResponse(score=score, feedback=feedback, metadata=metadata)
