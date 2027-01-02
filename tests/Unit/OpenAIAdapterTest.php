<?php

namespace Tests\Unit;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use OmDiaries\AIEmailAssistant\Adapters\OpenAIAdapter;
use RuntimeException;

class OpenAIAdapterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'aiemail.providers.openai.api_key' => 'test-openai-key',
            'aiemail.providers.openai.model' => 'gpt-4o-mini',
        ]);
    }

    public function test_request_uses_system_and_user_messages_separately(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Generated email']],
                ],
            ], 200),
        ]);

        $result = app(OpenAIAdapter::class)->generate('Draft this email', [
            'system_prompt' => 'You are an email assistant.',
        ]);

        $this->assertSame('Generated email', $result);

        Http::assertSent(function (Request $request): bool {
            $messages = $request['messages'];

            return $request->url() === 'https://api.openai.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-openai-key')
                && $messages[0]['role'] === 'system'
                && $messages[0]['content'] === 'You are an email assistant.'
                && $messages[1]['role'] === 'user'
                && $messages[1]['content'] === 'Draft this email';
        });
    }

    public function test_http_429_is_reported_as_rate_limit(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response(['error' => 'rate limited'], 429),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('rate limit exceeded');

        app(OpenAIAdapter::class)->generate('Draft this email');
    }

    public function test_missing_api_key_is_rejected_before_request(): void
    {
        config(['aiemail.providers.openai.api_key' => null]);

        Http::fake();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('API key is not configured');

        app(OpenAIAdapter::class)->generate('Draft this email');
    }

    public function test_empty_provider_response_is_rejected(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response(['choices' => []], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('empty or invalid response');

        app(OpenAIAdapter::class)->generate('Draft this email');
    }

    public function test_prompt_length_limit_is_enforced(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('maximum allowed length');

        app(OpenAIAdapter::class)->generate(str_repeat('x', 100001));
    }
}
