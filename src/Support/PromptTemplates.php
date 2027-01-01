
<?php

namespace OmDiaries\AIEmailAssistant\Support;

use InvalidArgumentException;
use RuntimeException;

class PromptTemplates
{
    private const MAX_TEMPLATE_LENGTH = 100000;

    /**
     * Default built-in templates.
     */
    protected static array $defaults = [
        'welcome' => "Subject: Welcome to {{product}}\n\nHello {{customer_name}},\n\nWelcome to {{product}}! We're excited to have you.\n\nBest regards,\n{{company_name}}",

        'follow_up' => "Subject: Checking in about {{product}}\n\nHi {{customer_name}},\n\nJust following up regarding {{product}}.\n\nCheers,\n{{company_name}}",

        'invoice' => "Subject: Invoice Reminder for {{product}}\n\nHi {{customer_name}},\n\nJust a friendly reminder about your payment for {{product}}.\n\nThanks,\n{{company_name}}",

        'support' => "Subject: Support Request for {{product}}\n\nHi {{customer_name}},\n\nWe've received your request about {{product}} and will get back to you soon.\n\nKind regards,\n{{company_name}}",
    ];

    /**
     * Get a template by name.
     *
     * Supports custom HTML and plain-text templates,
     * with built-in templates as fallback.
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public static function get(
        string $name,
        string $tone = 'friendly',
        string $output = 'plain'
    ): string {
        if (!preg_match('/\A[a-zA-Z0-9_-]+\z/', $name)) {
            throw new InvalidArgumentException(
                'Invalid email template name.'
            );
        }

        if (!in_array($output, ['plain', 'html'], true)) {
            throw new InvalidArgumentException(
                'Invalid email output format.'
            );
        }

        if (
            trim($tone) === ''
            || strlen($tone) > 50
            || preg_match('/[\x00-\x1F\x7F]/', $tone)
        ) {
            throw new InvalidArgumentException(
                'Invalid email tone.'
            );
        }

        $basePath = resource_path('ai-templates');
        $realBasePath = realpath($basePath);

        if ($realBasePath !== false && is_dir($realBasePath)) {
            $extensions = $output === 'html'
                ? ['html', 'txt']
                : ['txt'];

            foreach ($extensions as $extension) {
                $templatePath = $realBasePath
                    . DIRECTORY_SEPARATOR
                    . $name
                    . '.'
                    . $extension;

                $realTemplatePath = realpath($templatePath);

                if ($realTemplatePath === false) {
                    continue;
                }

                $allowedPrefix = rtrim(
                    $realBasePath,
                    DIRECTORY_SEPARATOR
                ) . DIRECTORY_SEPARATOR;

                if (!str_starts_with(
                    $realTemplatePath,
                    $allowedPrefix
                )) {
                    throw new RuntimeException(
                        'Template path is outside the allowed directory.'
                    );
                }

                if (
                    !is_file($realTemplatePath)
                    || !is_readable($realTemplatePath)
                ) {
                    throw new RuntimeException(
                        'Email template is not readable.'
                    );
                }

                $size = filesize($realTemplatePath);

                if (
                    $size === false ||
                    $size > self::MAX_TEMPLATE_LENGTH
                ) {
                    throw new InvalidArgumentException(
                        'Email template exceeds the maximum allowed length.'
                    );
                }

                $content = file_get_contents($realTemplatePath);

                if ($content === false) {
                    throw new RuntimeException(
                        'Unable to read email template.'
                    );
                }

                return $content;
            }
        }

        if (!isset(static::$defaults[$name])) {
            throw new InvalidArgumentException(
                'Email template not found.'
            );
        }

        $content = static::$defaults[$name];

        if (strlen($content) > self::MAX_TEMPLATE_LENGTH) {
            throw new InvalidArgumentException(
                'Email template exceeds the maximum allowed length.'
            );
        }

        return $content;
    }
}
