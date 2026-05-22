import base64
import io
import re
from pathlib import Path
from typing import Any, Dict, Tuple

from fastapi import HTTPException

TEXT_EXTENSIONS = {
    ".txt",
    ".md",
    ".json",
    ".csv",
    ".html",
    ".css",
    ".js",
    ".py",
    ".java",
    ".c",
    ".cpp",
    ".php",
}


def extract_text_from_payload(
    filename: str,
    mime_type: str | None,
    content_base64: str,
) -> Tuple[str, Dict[str, Any]]:
    try:
        file_bytes = base64.b64decode(content_base64, validate=True)
    except ValueError as exc:
        raise HTTPException(status_code=422, detail="Invalid base64 file content.") from exc

    extension = Path(filename).suffix.lower()

    if extension in TEXT_EXTENSIONS:
        text = decode_text(file_bytes)
        metadata = {"strategy": "plain-text", "extension": extension, "mime_type": mime_type}
    elif extension == ".pdf":
        text, metadata = extract_pdf(file_bytes)
    elif extension == ".docx":
        text, metadata = extract_docx(file_bytes)
    elif extension == ".pptx":
        text, metadata = extract_pptx(file_bytes)
    else:
        raise HTTPException(
            status_code=422,
            detail=f"Text extraction is not supported for '{extension or filename}'.",
        )

    normalized = normalize_text(text)
    if not normalized:
        raise HTTPException(status_code=422, detail="No readable text was found in this file.")

    metadata["characters"] = len(normalized)
    metadata["filename"] = filename

    return normalized, metadata


def decode_text(file_bytes: bytes) -> str:
    for encoding in ("utf-8", "utf-8-sig", "latin-1"):
        try:
            return file_bytes.decode(encoding)
        except UnicodeDecodeError:
            continue

    raise HTTPException(status_code=422, detail="The text file encoding is not supported.")


def extract_pdf(file_bytes: bytes) -> Tuple[str, Dict[str, Any]]:
    try:
        from pypdf import PdfReader
    except ImportError as exc:
        raise HTTPException(status_code=500, detail="The pypdf package is not installed.") from exc

    reader = PdfReader(io.BytesIO(file_bytes))
    page_text = [page.extract_text() or "" for page in reader.pages]

    return "\n\n".join(page_text), {
        "strategy": "pypdf",
        "extension": ".pdf",
        "pages": len(reader.pages),
    }


def extract_docx(file_bytes: bytes) -> Tuple[str, Dict[str, Any]]:
    try:
        from docx import Document
    except ImportError as exc:
        raise HTTPException(status_code=500, detail="The python-docx package is not installed.") from exc

    document = Document(io.BytesIO(file_bytes))
    paragraphs = [paragraph.text for paragraph in document.paragraphs if paragraph.text.strip()]
    table_cells = []

    for table in document.tables:
        for row in table.rows:
            table_cells.extend(cell.text for cell in row.cells if cell.text.strip())

    return "\n".join(paragraphs + table_cells), {
        "strategy": "python-docx",
        "extension": ".docx",
        "paragraphs": len(paragraphs),
        "table_cells": len(table_cells),
    }


def extract_pptx(file_bytes: bytes) -> Tuple[str, Dict[str, Any]]:
    try:
        from pptx import Presentation
    except ImportError as exc:
        raise HTTPException(status_code=500, detail="The python-pptx package is not installed.") from exc

    presentation = Presentation(io.BytesIO(file_bytes))
    slide_lines = []

    for index, slide in enumerate(presentation.slides, start=1):
        texts = []
        for shape in slide.shapes:
            if hasattr(shape, "text") and shape.text.strip():
                texts.append(shape.text.strip())

        if texts:
            slide_lines.append(f"Slide {index}\n" + "\n".join(texts))

    return "\n\n".join(slide_lines), {
        "strategy": "python-pptx",
        "extension": ".pptx",
        "slides": len(presentation.slides),
    }


def normalize_text(text: str) -> str:
    lines = []

    for line in text.replace("\r\n", "\n").replace("\r", "\n").split("\n"):
        cleaned_line = re.sub(r"[ \t]+", " ", line).strip()
        if cleaned_line:
            lines.append(cleaned_line)

    return "\n".join(lines).strip()
