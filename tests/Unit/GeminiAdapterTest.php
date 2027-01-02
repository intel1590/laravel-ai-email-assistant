<?php

namespace Tests\Unit;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use OmDiaries\AIEmailAssistant\Adapters\GeminiAdapter;
use RuntimeException;

class GeminiAdapterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'aiemail.providers.gemini.api_key' => 'test-gemini-key',
            'aiemail.providers.gemini.model' => 'gemini-1.5-flash',
        ]);
    }

    public function test_request_uses_gemini_system_instruction_separately(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Generated email']]]],
                ],
            ], 200),
        ]);

        $result = app(GeminiAdapter::class)->generate('Draft this email', [
            'system_prompt' => 'You are an email assistant.',
        ]);

        $this->assertSame('Generated email', $result);

        Http::assertSent(function (Request $request): bool {
            $payload = $request->data();

            return str_contains($request->url(), ':generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && $payload['systemInstruction']['parts'][0]['text'] === 'You are an email assistant.'
                && $payload['contents'][0]['parts'][0]['text'] === 'Draft this email';
        });
    }

    public function test_http_429_is_reported_as_rate_limit(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'rate limited'], 429),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('rate limit exceeded');

        app(GeminiAdapter::class)->generate('Draft this email');
    }

    public function test_missing_api_key_is_rejected_before_request(): void
    {
        config(['aiemail.providers.gemini.api_key' => null]);

        Http::fake();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('API key is not configured');

        app(GeminiAdapter::class)->generate('Draft this email');
    }

    public function test_empty_provider_response_is_rejected(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => []], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('empty or invalid response');

        app(GeminiAdapter::class)->generate('Draft this email');
    }

    public function test_prompt_length_limit_is_enforced(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('maximum allowed length');

        app(GeminiAdapter::class)->generate(str_repeat('x', 100001));
    }
}
