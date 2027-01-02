<?php

namespace Tests\Unit;

use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use OmDiaries\AIEmailAssistant\AIEmailServiceProvider;
use OmDiaries\AIEmailAssistant\Contracts\AIClientInterface;
use OmDiaries\AIEmailAssistant\Services\AIEmailService;

class AIEmailServiceTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [AIEmailServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'aiemail.default' => 'openai',
            'aiemail.tone' => 'friendly',
            'aiemail.output' => 'html',
        ]);
    }

    public function test_html_output_is_sanitized(): void
    {
        $service = new class extends AIEmailService {
            protected function getClient(): AIClientInterface
            {
                return new class implements AIClientInterface {
                    public function generate(string $prompt, array $options = []): string
                    {
                        return '<p>Hello</p><script>alert(1)</script><img src=x onerror=alert(1)>';
                    }

                    public function generateEmail(string $prompt, string $tone = 'friendly', string $output = 'plain'): string
                    {
                        return '';
                    }
                };
            }
        };

        $result = $service->generate('welcome', [
            'product' => 'Demo',
            'customer_name' => 'Alex',
            'company_name' => 'Example',
        ]);

        $this->assertStringContainsString('<p>Hello</p>', $result);
        $this->assertStringNotContainsString('<script', strtolower($result));
        $this->assertStringNotContainsString('onerror', strtolower($result));
    }

    public function test_placeholder_values_are_html_escaped_before_being_sent(): void
    {
        $client = new class implements AIClientInterface {
            public string $prompt = '';
            public array $options = [];

            public function generate(string $prompt, array $options = []): string
            {
                $this->prompt = $prompt;
                $this->options = $options;
                return '<p>safe</p>';
            }

            public function generateEmail(string $prompt, string $tone = 'friendly', string $output = 'plain'): string
            {
                return '';
            }
        };

        $service = new class($client) extends AIEmailService {
            public function __construct(private AIClientInterface $fake)
            {
                parent::__construct();
            }

            protected function getClient(): AIClientInterface
            {
                return $this->fake;
            }
        };

        $service->generate('welcome', [
            'product' => '<script>bad()</script>',
            'customer_name' => 'Alex',
            'company_name' => 'Example',
        ]);

        $this->assertStringNotContainsString('<script>', $client->prompt);
        $this->assertStringContainsString('&lt;script&gt;', $client->prompt);
        $this->assertArrayHasKey('system_prompt', $client->options);
        $this->assertStringContainsString('untrusted data', $client->options['system_prompt']);
    }

    public function test_too_many_template_variables_are_rejected(): void
    {
        $service = new class extends AIEmailService {
            public function replaceForTest(array $data): string
            {
                return $this->replacePlaceholders('Hello', $data);
            }
        };

        $data = [];
        for ($i = 0; $i < 51; $i++) {
            $data['field' . $i] = 'x';
        }

        $this->expectException(InvalidArgumentException::class);
        $service->replaceForTest($data);
    }

    public function test_non_scalar_template_values_are_rejected(): void
    {
        $service = new class extends AIEmailService {
            public function replaceForTest(array $data): string
            {
                return $this->replacePlaceholders('{{name}}', $data);
            }
        };

        $this->expectException(InvalidArgumentException::class);
        $service->replaceForTest(['name' => ['not', 'allowed']]);
    }

    public function test_plain_text_output_does_not_run_html_sanitization(): void
    {
        config(['aiemail.output' => 'plain']);

        $service = new class extends AIEmailService {
            protected function getClient(): AIClientInterface
            {
                return new class implements AIClientInterface {
                    public function generate(string $prompt, array $options = []): string
                    {
                        return '<b>literal text</b>';
                    }

                    public function generateEmail(string $prompt, string $tone = 'friendly', string $output = 'plain'): string
                    {
                        return '';
                    }
                };
            }
        };

        $this->assertSame(
            '<b>literal text</b>',
            $service->generate('welcome', [
                'product' => 'Demo',
                'customer_name' => 'Alex',
                'company_name' => 'Example',
            ])
        );
    }
}
