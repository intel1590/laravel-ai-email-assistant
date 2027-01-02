<?php

namespace OmDiaries\AIEmailAssistant\Adapters;

class OpenAIAdapter extends AbstractAIAdapter
{
    protected function provider(): string
    {
        return 'openai';
    }

    protected function endpoint(string $model): string
    {
        return 'https://api.openai.com/v1/chat/completions';
    }

    protected function headers(string $apiKey): array
    {
        return ['Authorization' => 'Bearer ' . $apiKey];
    }

    protected function payload(
        string $prompt,
        string $model,
        float $temperature,
        ?string $systemPrompt = null
    ): array {
        $messages = [];

        if ($systemPrompt !== null && trim($systemPrompt) !== '') {
            $messages[] = [
                'role' => 'system',
                'content' => $systemPrompt,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
        ];

        return [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ];
    }

    protected function extractContent($response): mixed
    {
        return $response->json('choices.0.message.content');
    }
}
