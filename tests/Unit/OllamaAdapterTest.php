<?php

namespace OmDiaries\AIEmailAssistant\Tests\Unit;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use OmDiaries\AIEmailAssistant\Adapters\OllamaAdapter;
use OmDiaries\AIEmailAssistant\Tests\TestCase;
use RuntimeException;

class OllamaAdapterTest extends TestCase
{
    public function test_it_uses_default_ollama_configuration_and_model(): void
    {
        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([
                'model' => 'hf.co/laravelcompany/laravelmail',
                'message' => [
                    'role' => 'assistant',
                    'content' => "  Hello from Ollama!  \n",
                ],
                'done' => true,
            ], 200),
        ]);

        $adapter = new OllamaAdapter();

        $result = $adapter->generate('Write a short greeting.');

        $this->assertSame('Hello from Ollama!', $result);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://localhost:11434/api/chat'
                && $request->method() === 'POST'
                && $request['model'] === 'hf.co/laravelcompany/laravelmail'
                && $request['stream'] === false
                && $request['options']['temperature'] === 0.2
                && $request['messages'] === [
                    [
                        'role' => 'user',
                        'content' => 'Write a short greeting.',
                    ],
                ]
                && !$request->hasHeader('Authorization');
        });
    }

    public function test_it_supports_custom_options_base_url_auth_token_system_prompt_and_format(): void
    {
        config()->set('aiemail.providers.ollama', [
            'driver' => 'ollama',
            'base_url' => 'https://ollama.example.com/',
            'model' => 'hf.co/laravelcompany/laravelmail',
            'api_key' => 'secret-ollama-token',
            'timeout' => 90,
        ]);

        Http::fake([
            'https://ollama.example.com/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => '{"status":"ok"}',
                ],
            ], 200),
        ]);

        $adapter = new OllamaAdapter();

        $result = $adapter->generate('Return JSON status', [
            'model' => 'hf.co/prism-ml/Ternary-Bonsai-2.5-27B-GGUF:Q2_0',
            'temperature' => 0.7,
            'system' => 'Always reply with valid JSON.',
            'format' => 'json',
        ]);

        $this->assertSame('{"status":"ok"}', $result);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://ollama.example.com/api/chat'
                && $request->hasHeader('Authorization', 'Bearer secret-ollama-token')
                && $request['model'] === 'hf.co/prism-ml/Ternary-Bonsai-2.5-27B-GGUF:Q2_0'
                && $request['format'] === 'json'
                && $request['options']['temperature'] === 0.7
                && $request['messages'] === [
                    [
                        'role' => 'system',
                        'content' => 'Always reply with valid JSON.',
                    ],
                    [
                        'role' => 'user',
                        'content' => 'Return JSON status',
                    ],
                ];
        });
    }

    public function test_generate_email_sends_system_prompt_with_tone_and_output_format(): void
    {
        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => '<p>Welcome aboard!</p>',
                ],
            ], 200),
        ]);

        $adapter = new OllamaAdapter();

        $result = $adapter->generateEmail('Welcome Alice to Acme.', 'formal', 'html');

        $this->assertSame('<p>Welcome aboard!</p>', $result);

        Http::assertSent(function (Request $request): bool {
            $messages = $request['messages'];

            return count($messages) === 2
                && $messages[0]['role'] === 'system'
                && str_contains($messages[0]['content'], 'formal tone')
                && str_contains($messages[0]['content'], 'HTML format (HTML content only)')
                && $messages[1] === [
                    'role' => 'user',
                    'content' => 'Welcome Alice to Acme.',
                ];
        });
    }

    public function test_it_throws_when_base_url_is_empty(): void
    {
        config()->set('aiemail.providers.ollama.base_url', '');

        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ollama base URL is not configured.');

        $adapter->generate('Hello');
    }

    public function test_it_throws_when_base_url_is_invalid(): void
    {
        config()->set('aiemail.providers.ollama.base_url', 'ftp://localhost:11434');

        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid Ollama base URL configuration.');

        $adapter->generate('Hello');
    }

    public function test_it_throws_when_model_name_is_invalid(): void
    {
        config()->set('aiemail.providers.ollama.model', 'invalid model name!');

        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid Ollama model configuration.');

        $adapter->generate('Hello');
    }

    public function test_it_throws_when_prompt_is_empty(): void
    {
        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Prompt cannot be empty.');

        $adapter->generate('   ');
    }

    public function test_it_throws_when_temperature_is_out_of_range(): void
    {
        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid Ollama temperature configuration.');

        $adapter->generate('Hello', ['temperature' => 2.5]);
    }

    public function test_it_throws_when_ollama_returns_http_error(): void
    {
        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([
                'error' => 'model not found',
            ], 404),
        ]);

        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ollama API request failed with HTTP status 404.');

        $adapter->generate('Hello');
    }

    public function test_it_throws_when_ollama_returns_empty_content(): void
    {
        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => '   ',
                ],
            ], 200),
        ]);

        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ollama returned an empty or invalid response.');

        $adapter->generate('Hello');
    }

    public function test_it_wraps_connection_exceptions(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $adapter = new OllamaAdapter();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to generate content using Ollama.');

        $adapter->generate('Hello');
    }
}
