
<?php

namespace OmDiaries\AIEmailAssistant\Services;

use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use OmDiaries\AIEmailAssistant\Adapters\GeminiAdapter;
use OmDiaries\AIEmailAssistant\Adapters\OpenAIAdapter;
use OmDiaries\AIEmailAssistant\Contracts\AIClientInterface;
use OmDiaries\AIEmailAssistant\Support\PromptTemplates;
use RuntimeException;
use Stringable;
use Throwable;

class AIEmailService
{
    private const ALLOWED_PROVIDERS = ['openai', 'gemini'];

    private const ALLOWED_TONES = [
        'friendly',
        'formal',
        'marketing',
    ];

    private const ALLOWED_OUTPUTS = ['plain', 'html'];

    private const MAX_TEMPLATE_LENGTH = 100000;

    private const MAX_PLACEHOLDER_LENGTH = 20000;

    protected string $provider;

    protected string $tone;

    protected string $outputType;

    public function __construct()
    {
        $provider = config('aiemail.default', 'openai');
        $tone = config('aiemail.tone', 'friendly');
        $output = config('aiemail.output', 'html');

        if (
            !is_string($provider)
            || !in_array($provider, self::ALLOWED_PROVIDERS, true)
        ) {
            throw new InvalidArgumentException(
                'Invalid AI email provider configuration.'
            );
        }

        if (
            !is_string($tone)
            || !in_array($tone, self::ALLOWED_TONES, true)
        ) {
            throw new InvalidArgumentException(
                'Invalid AI email tone configuration.'
            );
        }

        if (
            !is_string($output)
            || !in_array($output, self::ALLOWED_OUTPUTS, true)
        ) {
            throw new InvalidArgumentException(
                'Invalid AI email output configuration.'
            );
        }

        $this->provider = $provider;
        $this->tone = $tone;
        $this->outputType = $output;
    }

    /**
     * Generate an email using a template and the configured AI provider.
     */
    public function generate(
        string $templateName,
        array $data = []
    ): string {
        try {
            $template = PromptTemplates::get(
                $templateName,
                $this->tone,
                $this->outputType
            );

            if (strlen($template) > self::MAX_TEMPLATE_LENGTH) {
                throw new InvalidArgumentException(
                    'Email template exceeds the maximum allowed length.'
                );
            }

            $template = $this->replacePlaceholders($template, $data);

            $prompt = $this->buildPrompt($template);

            $client = $this->getClient();

            return $client->generateEmail(
                $prompt,
                $this->tone,
                $this->outputType
            );
        } catch (InvalidArgumentException $e) {
            // Do not log user-supplied template content or placeholder data.
            Log::warning('AI email generation validation failed.', [
                'exception' => get_class($e),
            ]);

            throw $e;
        } catch (Throwable $e) {
            // Avoid logging the complete exception, which may contain
            // provider URLs, request details, or other sensitive information.
            Log::error('AI email generation failed.', [
                'provider' => $this->provider,
                'exception' => get_class($e),
            ]);

            throw new RuntimeException(
                'Unable to generate the email at this time.',
                0,
                $e
            );
        }
    }

    /**
     * Replace {{variable}} placeholders in the template.
     */
    protected function replacePlaceholders(
        string $content,
        array $data
    ): string {
        $values = [];

        foreach ($data as $key => $value) {
            if (
                !is_string($key)
                || !preg_match('/\A[a-zA-Z0-9_.-]+\z/', $key)
            ) {
                throw new InvalidArgumentException(
                    'Invalid email template variable name.'
                );
            }

            if ($value === null) {
                $value = '';
            } elseif (is_scalar($value) || $value instanceof Stringable) {
                $value = (string) $value;
            } else {
                throw new InvalidArgumentException(
                    'Email template values must be scalar or stringable.'
                );
            }

            if (strlen($value) > self::MAX_PLACEHOLDER_LENGTH) {
                throw new InvalidArgumentException(
                    'Email template variable exceeds the maximum allowed length.'
                );
            }

            // Escape dynamic values for HTML output.
            if ($this->outputType === 'html') {
                $value = e($value);
            }

            $values[$key] = $value;
        }

        // Callback replacement prevents special interpretation of
        // dollar signs and backslashes in customer-provided values.
        return preg_replace_callback(
            '/{{\s*([a-zA-Z0-9_.-]+)\s*}}/',
            static function (array $matches) use ($values): string {
                $key = $matches[1];

                // Preserve unknown placeholders.
                return array_key_exists($key, $values)
                    ? $values[$key]
                    : $matches[0];
            },
            $content
        ) ?? $content;
    }

    /**
     * Resolve the configured AI provider.
     */
    protected function getClient(): AIClientInterface
    {
        return match ($this->provider) {
            'openai' => new OpenAIAdapter(),
            'gemini' => new GeminiAdapter(),
        };
    }

    /**
     * Build the prompt sent to the AI provider.
     */
    protected function buildPrompt(string $template): string
    {
        $toneInstruction = match ($this->tone) {
            'formal' => 'Use a professional and polite tone.',
            'marketing' => 'Use an engaging, persuasive, and promotional tone.',
            default => 'Use a friendly and natural tone.',
        };

        $formatInstruction = $this->outputType === 'html'
            ? 'Respond with a well-formatted HTML email using valid HTML. Return email content only.'
            : 'Respond in plain text format. Return email content only.';

        return "{$toneInstruction}\n"
            . "{$formatInstruction}\n\n"
            . "Generate the following email:\n\n"
            . $template;
    }
}
