from fastapi import FastAPI
from dotenv import load_dotenv

from app.schemas import (
    ExtractTextRequest,
    ExtractTextResponse,
    GenerateAssessmentFromFilesRequest,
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
        multiple_choice_count=payload.multiple_choice_count,
        open_question_count=payload.open_question_count,
        question_order=payload.question_order,
        ai_level=payload.ai_level,
    )

    return GenerateAssessmentResponse(
        title=payload.title,
        questions=questions,
        metadata=metadata,
    )


@app.post("/generate-assessment-from-files", response_model=GenerateAssessmentResponse)
async def create_assessment_from_files(payload: GenerateAssessmentFromFilesRequest):
    source_sections = []
    file_metadata = []

    for source_file in payload.files:
        text, metadata = extract_text_from_payload(
            filename=source_file.filename,
            mime_type=source_file.mime_type,
            content_base64=source_file.content_base64,
        )
        source_sections.append(f"## {source_file.filename}\n\n{text}")
        file_metadata.append(metadata)

    questions, metadata = await generate_assessment(
        title=payload.title,
        source_text="\n\n---\n\n".join(source_sections),
        question_mode=payload.question_mode,
        questions_count=payload.questions_count,
        multiple_choice_count=payload.multiple_choice_count,
        open_question_count=payload.open_question_count,
        question_order=payload.question_order,
        ai_level=payload.ai_level,
    )
    metadata["source_mode"] = "uploaded_files"
    metadata["file_sources"] = file_metadata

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
