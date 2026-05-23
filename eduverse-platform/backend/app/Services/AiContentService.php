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

    public function generateAssessmentFromFiles(array $payload, $sourceFiles): array
    {
        $files = [];

        foreach ($sourceFiles as $sourceFile) {
            if (! Storage::disk('local')->exists($sourceFile->path)) {
                throw new RuntimeException("The source file '{$sourceFile->original_name}' could not be read.");
            }

            $files[] = [
                'filename' => $sourceFile->original_name,
                'mime_type' => $sourceFile->mime_type,
                'content_base64' => base64_encode(Storage::disk('local')->get($sourceFile->path)),
            ];
        }

        $response = $this->client()->post('/generate-assessment-from-files', array_merge($payload, [
            'files' => $files,
        ]));

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), 'Assessment generation from files failed.'));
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
            ->connectTimeout(10)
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
