<?php

namespace OmDiaries\AIEmailAssistant\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use OmDiaries\AIEmailAssistant\Adapters\OllamaAdapter;
use OmDiaries\AIEmailAssistant\Data\EmailAnalysis;
use OmDiaries\AIEmailAssistant\Services\AIEmailService;
use OmDiaries\AIEmailAssistant\Services\EmailAnalyzer;
use OmDiaries\AIEmailAssistant\Tests\TestCase;
use RuntimeException;

class AIEmailServiceOllamaTest extends TestCase
{
    public function test_default_ollama_config_is_merged_by_service_provider(): void
    {
        $this->assertSame('ollama', config('aiemail.providers.ollama.driver'));
        $this->assertSame('http://localhost:11434', config('aiemail.providers.ollama.base_url'));
        $this->assertSame('hf.co/laravelcompany/laravelmail', config('aiemail.providers.ollama.model'));
        $this->assertSame(120, config('aiemail.providers.ollama.timeout'));
    }

    public function test_service_generates_email_using_ollama_provider(): void
    {
        config()->set('aiemail.default', 'ollama');
        config()->set('aiemail.tone', 'friendly');
        config()->set('aiemail.output', 'html');

        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => '<p>Welcome, Jane &amp; Co!</p>',
                ],
            ], 200),
        ]);

        $service = new AIEmailService();

        $email = $service->generate('welcome', [
            'customer_name' => 'Jane & Co',
            'product' => 'Laravel Assistant',
            'company_name' => 'Laravel Company',
        ]);

        $this->assertSame('<p>Welcome, Jane &amp; Co!</p>', $email);

        Http::assertSent(function (Request $request): bool {
            $userContent = $request['messages'][1]['content'] ?? '';

            return $request->url() === 'http://localhost:11434/api/chat'
                && $request['model'] === 'hf.co/laravelcompany/laravelmail'
                && str_contains($userContent, 'Jane &amp; Co')
                && str_contains($userContent, 'Laravel Assistant')
                && str_contains($userContent, 'Laravel Company');
        });
    }

    public function test_service_rejects_unsupported_provider(): void
    {
        config()->set('aiemail.default', 'unknown-provider');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid AI email provider configuration.');

        new AIEmailService();
    }

    public function test_service_wraps_ollama_runtime_errors(): void
    {
        config()->set('aiemail.default', 'ollama');
        config()->set('aiemail.tone', 'formal');
        config()->set('aiemail.output', 'plain');

        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([], 500),
        ]);

        $service = new AIEmailService();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to generate the email at this time.');

        $service->generate('welcome', [
            'customer_name' => 'Jane',
            'product' => 'Laravel Assistant',
            'company_name' => 'Laravel Company',
        ]);
    }

    public function test_email_analyzer_works_with_ollama_adapter(): void
    {
        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => json_encode([
                        'category' => 'billing',
                        'intent' => 'Request invoice copy',
                        'sentiment' => 'neutral',
                        'priority' => 'high',
                        'summary' => 'Customer needs last month invoice.',
                        'action_items' => ['Resend invoice PDF'],
                    ]),
                ],
            ], 200),
        ]);

        $analyzer = new EmailAnalyzer(new OllamaAdapter());
        $analysis = $analyzer->analyze('Hi, could you please resend my invoice from last month?');

        $this->assertInstanceOf(EmailAnalysis::class, $analysis);
        $this->assertSame('billing', $analysis->category);
        $this->assertSame('Request invoice copy', $analysis->intent);
        $this->assertSame('neutral', $analysis->sentiment);
        $this->assertSame('high', $analysis->priority);
        $this->assertSame('Customer needs last month invoice.', $analysis->summary);
        $this->assertSame(['Resend invoice PDF'], $analysis->actionItems);
    }

    public function test_artisan_test_command_supports_ollama_provider(): void
    {
        Http::fake([
            'http://localhost:11434/api/chat' => Http::response([
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Subject: Welcome! Hello Radhika.',
                ],
            ], 200),
        ]);

        $this->artisan('aiemail:test', [
            '--provider' => 'ollama',
            '--tone' => 'friendly',
            '--output' => 'plain',
        ])
            ->expectsOutputToContain('Using provider: ollama')
            ->expectsOutputToContain('Subject: Welcome! Hello Radhika.')
            ->assertExitCode(0);
    }
}
