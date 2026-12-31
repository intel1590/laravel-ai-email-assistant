<?php

namespace OmDiaries\AIEmailAssistant\Adapters;

use Illuminate\Support\Facades\Http;
use OmDiaries\AIEmailAssistant\Contracts\AIClientInterface;
use RuntimeException;
use Throwable;

class OllamaAdapter implements AIClientInterface
{
    public const DEFAULT_BASE_URL = 'http://localhost:11434';

    public const DEFAULT_MODEL = 'hf.co/laravelcompany/laravelmail';

    public const DEFAULT_TIMEOUT = 120;

    public function generate(string $prompt, array $options = []): string
    {
        $baseUrl = $options['base_url']
            ?? config('aiemail.providers.ollama.base_url', self::DEFAULT_BASE_URL);

        $model = $options['model']
            ?? config('aiemail.providers.ollama.model', self::DEFAULT_MODEL);

        $apiKey = $options['api_key']
            ?? config('aiemail.providers.ollama.api_key');

        if (!is_string($baseUrl) || trim($baseUrl) === '') {
            throw new RuntimeException(
                'Ollama base URL is not configured.'
            );
        }

        $baseUrl = rtrim(trim($baseUrl), '/');
        $scheme = parse_url($baseUrl, PHP_URL_SCHEME);

        if (
            filter_var($baseUrl, FILTER_VALIDATE_URL) === false
            || !in_array($scheme, ['http', 'https'], true)
        ) {
            throw new RuntimeException(
                'Invalid Ollama base URL configuration.'
            );
        }

        if (!is_string($model) || !preg_match('/\A[a-zA-Z0-9._:\/-]+\z/', $model)) {
            throw new RuntimeException(
                'Invalid Ollama model configuration.'
            );
        }

        if (trim($prompt) === '') {
            throw new RuntimeException(
                'Prompt cannot be empty.'
            );
        }

        $configuredTimeout = config('aiemail.providers.ollama.timeout', self::DEFAULT_TIMEOUT);
        $timeout = max(5, min((int) ($options['timeout'] ?? $configuredTimeout), 600));

        $temperature = $options['temperature'] ?? 0.2;

        if (
            !is_numeric($temperature)
            || $temperature < 0
            || $temperature > 2
        ) {
            throw new RuntimeException(
                'Invalid Ollama temperature configuration.'
            );
        }

        $messages = [];

        if (isset($options['system']) && is_string($options['system']) && trim($options['system']) !== '') {
            $messages[] = [
                'role' => 'system',
                'content' => $options['system'],
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
        ];

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
            'options' => [
                'temperature' => (float) $temperature,
            ],
        ];

        if (isset($options['format']) && (is_string($options['format']) || is_array($options['format']))) {
            $payload['format'] = $options['format'];
        }

        try {
            $request = Http::connectTimeout(10)
                ->timeout($timeout)
                ->acceptJson();

            if (is_string($apiKey) && trim($apiKey) !== '') {
                $request = $request->withToken($apiKey);
            }

            $response = $request->post("{$baseUrl}/api/chat", $payload);

            if ($response->failed()) {
                throw new RuntimeException(
                    'Ollama API request failed with HTTP status '
                    . $response->status() . '.'
                );
            }

            $content = $response->json('message.content');

            if (!is_string($content) || trim($content) === '') {
                throw new RuntimeException(
                    'Ollama returned an empty or invalid response.'
                );
            }

            return trim($content);
        } catch (Throwable $e) {
            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException(
                'Unable to generate content using Ollama.',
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

        return $this->generate($prompt, [
            'system' => $systemPrompt,
        ]);
    }
}
