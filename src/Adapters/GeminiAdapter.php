
<?php

namespace OmDiaries\AIEmailAssistant\Adapters;

use Illuminate\Support\Facades\Http;
use OmDiaries\AIEmailAssistant\Contracts\AIClientInterface;
use RuntimeException;
use Throwable;

class GeminiAdapter implements AIClientInterface
{
    public function generate(string $prompt, array $options = []): string
    {
        $apiKey = config('aiemail.providers.gemini.api_key');

        $model = $options['model']
            ?? config('aiemail.providers.gemini.model', 'gemini-1.5-flash');

        if (!is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException(
                'Gemini API key is not configured.'
            );
        }

        if (!is_string($model) || !preg_match('/^[a-zA-Z0-9._-]+$/', $model)) {
            throw new RuntimeException(
                'Invalid Gemini model configuration.'
            );
        }

        if (!is_string($prompt) || trim($prompt) === '') {
            throw new RuntimeException(
                'Prompt cannot be empty.'
            );
        }

        $timeout = max(5, min((int) ($options['timeout'] ?? 30), 120));

        $temperature = $options['temperature'] ?? 0.2;

        if (
            !is_numeric($temperature) ||
            $temperature < 0 ||
            $temperature > 2
        ) {
            throw new RuntimeException(
                'Invalid Gemini temperature configuration.'
            );
        }

        try {
            $response = Http::connectTimeout(10)
                ->timeout($timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                    [
                        'contents' => [
                            [
                                'parts' => [
                                    [
                                        'text' => $prompt,
                                    ],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => (float) $temperature,
                        ],
                    ]
                );

            if ($response->failed()) {
                throw new RuntimeException(
                    'Gemini API request failed with HTTP status '
                    . $response->status() . '.'
                );
            }

            $content = $response->json('candidates.0.content.parts.0.text');

            if (!is_string($content) || trim($content) === '') {
                throw new RuntimeException(
                    'Gemini returned an empty or invalid response.'
                );
            }

            return trim($content);

        } catch (Throwable $e) {
            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException(
                'Unable to generate content using Gemini.',
                0,
                $e
            );
        }
    }

    public function generateEmail(
        string $prompt,
        string $tone = 'friendly',
        string $output = 'plain'
    ): string {
        $systemPrompt = sprintf(
            'You are a professional email writer. Write the email in a %s tone and respond in %s format (%s content only).',
            $tone,
            strtoupper($output),
            $output === 'html' ? 'HTML' : 'plain text'
        );

        return $this->generate(
            $systemPrompt . "\n\n" . $prompt
        );
    }
}
