from typing import Any, Dict, List, Literal, Optional

from pydantic import BaseModel, Field


class ExtractTextRequest(BaseModel):
    filename: str = Field(..., min_length=1)
    mime_type: Optional[str] = None
    content_base64: str = Field(..., min_length=1)


class ExtractTextResponse(BaseModel):
    text: str
    metadata: Dict[str, Any] = Field(default_factory=dict)


class GenerateNotesRequest(BaseModel):
    title: Optional[str] = None
    source_text: str = Field(..., min_length=1)
    ai_level: Optional[int] = Field(default=None, ge=0, le=100)


class GenerateNotesResponse(BaseModel):
    title: str
    notes_markdown: str
    metadata: Dict[str, Any] = Field(default_factory=dict)


class GenerateAssessmentRequest(BaseModel):
    title: str = Field(..., min_length=1)
    source_text: str = Field(..., min_length=1)
    question_mode: Literal["open", "multiple_choice", "mixed"]
    questions_count: int = Field(..., ge=1, le=20)
    multiple_choice_count: Optional[int] = Field(default=None, ge=0, le=20)
    open_question_count: Optional[int] = Field(default=None, ge=0, le=20)
    question_order: Literal["mixed", "mcq_first", "open_first", "as_generated"] = "mixed"
    ai_level: Optional[int] = Field(default=None, ge=0, le=100)


class AssessmentSourceFile(BaseModel):
    filename: str = Field(..., min_length=1)
    mime_type: Optional[str] = None
    content_base64: str = Field(..., min_length=1)


class GenerateAssessmentFromFilesRequest(BaseModel):
    title: str = Field(..., min_length=1)
    files: List[AssessmentSourceFile] = Field(..., min_length=1)
    question_mode: Literal["open", "multiple_choice", "mixed"]
    questions_count: int = Field(..., ge=1, le=20)
    multiple_choice_count: Optional[int] = Field(default=None, ge=0, le=20)
    open_question_count: Optional[int] = Field(default=None, ge=0, le=20)
    question_order: Literal["mixed", "mcq_first", "open_first", "as_generated"] = "mixed"
    ai_level: Optional[int] = Field(default=None, ge=0, le=100)


class GeneratedQuestion(BaseModel):
    type: Literal["open", "multiple_choice"]
    prompt: str = Field(..., min_length=1)
    options: Optional[Dict[str, str]] = None
    correct_option: Optional[str] = None
    expected_answer: Optional[str] = None
    points: float = Field(default=1, gt=0)
    metadata: Dict[str, Any] = Field(default_factory=dict)


class GenerateAssessmentResponse(BaseModel):
    title: str
    questions: List[GeneratedQuestion]
    metadata: Dict[str, Any] = Field(default_factory=dict)


class GradeOpenAnswerRequest(BaseModel):
    question: str = Field(..., min_length=1)
    expected_answer: Optional[str] = None
    student_answer: str = Field(..., min_length=1)
    max_points: float = Field(..., gt=0)


class GradeOpenAnswerResponse(BaseModel):
    score: float
    feedback: str
    metadata: Dict[str, Any] = Field(default_factory=dict)
