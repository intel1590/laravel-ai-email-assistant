<?php

namespace OmDiaries\AIEmailAssistant\Adapters;

class GeminiAdapter extends AbstractAIAdapter
{
    protected function provider(): string
    {
        return 'gemini';
    }

    protected function endpoint(string $model): string
    {
        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
    }

    protected function headers(string $apiKey): array
    {
        return [
            'Content-Type' => 'application/json',
            'x-goog-api-key' => $apiKey,
        ];
    }

    protected function payload(
        string $prompt,
        string $model,
        float $temperature
    ): array {
        return [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => $temperature,
            ],
        ];
    }

    protected function extractContent($response): mixed
    {
        return $response->json('candidates.0.content.parts.0.text');
    }
}
