<?php

namespace App\Services;

use App\Models\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AiContentService
{
    public function extractText(UploadedFile $file): array
    {
        $contents = Storage::disk('local')->get($file->path);

        $response = $this->client()->post('/extract-text', [
            'filename' => $file->original_name,
            'mime_type' => $file->mime_type,
            'content_base64' => base64_encode($contents),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), 'Text extraction failed.'));
        }

        return $response->json();
    }

    public function generateNotes(UploadedFile $file, ?int $aiLevel = null): array
    {
        if (! $file->extracted_text) {
            throw new RuntimeException('The file has no extracted text yet.');
        }

        $response = $this->client()->post('/generate-notes', [
            'title' => $file->original_name,
            'source_text' => $file->extracted_text,
            'ai_level' => $aiLevel,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), 'Notes generation failed.'));
        }

        return $response->json();
    }

    public function generateAssessment(array $payload): array
    {
        $response = $this->client()->post('/generate-assessment', $payload);

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), 'Assessment generation failed.'));
        }

        return $response->json();
    }

    public function gradeOpenAnswer(array $payload): array
    {
        $response = $this->client()->post('/grade-open-answer', $payload);

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), 'Open-answer grading failed.'));
        }

        return $response->json();
    }

    private function client()
    {
        return Http::baseUrl(rtrim(config('services.ai_service.url'), '/'))
            ->timeout((int) config('services.ai_service.timeout', 90))
            ->acceptJson()
            ->asJson();
    }

    private function errorMessage(?array $payload, string $fallback): string
    {
        if (! $payload) {
            return $fallback;
        }

        if (! empty($payload['detail']) && is_string($payload['detail'])) {
            return $payload['detail'];
        }

        if (! empty($payload['message']) && is_string($payload['message'])) {
            return $payload['message'];
        }

        return $fallback;
    }
}
