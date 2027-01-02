<?php

namespace OmDiaries\AIEmailAssistant\Adapters;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use OmDiaries\AIEmailAssistant\Contracts\AIClientInterface;
use RuntimeException;
use Throwable;

abstract class AbstractAIAdapter implements AIClientInterface
{
    private const MAX_PROMPT_LENGTH = 100000;
    private const MAX_SYSTEM_PROMPT_LENGTH = 10000;
    private const MAX_RESPONSE_LENGTH = 200000;

    abstract protected function provider(): string;

    abstract protected function endpoint(string $model): string;

    abstract protected function headers(string $apiKey): array;

    abstract protected function payload(
        string $prompt,
        string $model,
        float $temperature,
        ?string $systemPrompt = null
    ): array;

    abstract protected function extractContent($response): mixed;

    public function generate(string $prompt, array $options = []): string
    {
        $provider = $this->provider();
        $config = "aiemail.providers.{$provider}";

        $apiKey = config("{$config}.api_key");
        $model = $options['model'] ?? config("{$config}.model");

        if (!is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException(
                ucfirst($provider) . ' API key is not configured.'
            );
        }

        if (
            !is_string($model) ||
            !preg_match('/\A[a-zA-Z0-9._-]+\z/', $model)
        ) {
            throw new RuntimeException('Invalid model configuration.');
        }

        if (trim($prompt) === '') {
            throw new RuntimeException('Prompt cannot be empty.');
        }

        if (strlen($prompt) > self::MAX_PROMPT_LENGTH) {
            throw new RuntimeException('Prompt exceeds the maximum allowed length.');
        }

        $systemPrompt = $options['system_prompt'] ?? null;

        if (
            $systemPrompt !== null &&
            (
                !is_string($systemPrompt) ||
                strlen($systemPrompt) > self::MAX_SYSTEM_PROMPT_LENGTH
            )
        ) {
            throw new RuntimeException('Invalid system prompt.');
        }

        $temperature = $options['temperature'] ?? 0.2;
        $timeout = $options['timeout'] ?? 30;

        if (
            !is_numeric($temperature) ||
            !is_finite((float) $temperature) ||
            $temperature < 0 ||
            $temperature > 2
        ) {
            throw new RuntimeException('Invalid temperature configuration.');
        }

        if (
            !is_numeric($timeout) ||
            !is_finite((float) $timeout)
        ) {
            throw new RuntimeException('Invalid timeout configuration.');
        }

        $timeout = max(5, min((int) $timeout, 120));

        try {
            $response = Http::connectTimeout(10)
                ->timeout($timeout)
                ->withHeaders($this->headers(trim($apiKey)))
                ->post(
                    $this->endpoint($model),
                    $this->payload(
                        $prompt,
                        $model,
                        (float) $temperature,
                        $systemPrompt
                    )
                );

            if ($response->failed()) {
                $status = $response->status();
                $name = ucfirst($provider);

                Log::warning("{$provider} API request failed.", [
                    'provider' => $provider,
                    'status' => $status,
                ]);

                if (in_array($status, [401, 403], true)) {
                    throw new RuntimeException(
                        "{$name} authentication failed. Check your API key and permissions."
                    );
                }

                if ($status === 429) {
                    throw new RuntimeException(
                        "{$name} rate limit exceeded. Please try again later."
                    );
                }

                if ($status >= 500) {
                    throw new RuntimeException(
                        "{$name} service is temporarily unavailable. Please try again later."
                    );
                }

                throw new RuntimeException(
                    "{$name} API request failed with HTTP status {$status}."
                );
            }

            $content = $this->extractContent($response);

            if (!is_string($content) || trim($content) === '') {
                throw new RuntimeException(
                    ucfirst($provider) . ' returned an empty or invalid response.'
                );
            }

            $content = trim($content);

            if (strlen($content) > self::MAX_RESPONSE_LENGTH) {
                throw new RuntimeException(
                    ucfirst($provider) . ' response exceeds the maximum allowed length.'
                );
            }

            return $content;

        } catch (ConnectionException $e) {
            Log::warning("{$provider} connection failed.", [
                'provider' => $provider,
            ]);

            throw new RuntimeException(
                'Unable to connect to ' . ucfirst($provider) . '. Please try again.',
                0,
                $e
            );

        } catch (Throwable $e) {
            if ($e instanceof RuntimeException) {
                throw $e;
            }

            Log::error("{$provider} generation failed.", [
                'provider' => $provider,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Unable to generate content using ' . ucfirst($provider) . '.',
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
        $tone = trim($tone);
        $output = strtolower(trim($output));

        if (
            $tone === '' ||
            strlen($tone) > 50 ||
            preg_match('/[\x00-\x1F\x7F]/', $tone)
        ) {
            throw new RuntimeException('Invalid email tone.');
        }

        if (!in_array($output, ['plain', 'html'], true)) {
            throw new RuntimeException(
                'Invalid email output format. Use plain or html.'
            );
        }

        $systemPrompt = sprintf(
            'You are a professional email writer. Write in a %s tone and respond in %s format. Return %s content only.',
            $tone,
            strtoupper($output),
            $output === 'html' ? 'HTML' : 'plain text'
        );

        return $this->generate($prompt, [
            'system_prompt' => $systemPrompt,
        ]);
    }
}
