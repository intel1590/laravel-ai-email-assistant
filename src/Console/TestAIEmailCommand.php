<?php

namespace OmDiaries\AIEmailAssistant\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use OmDiaries\AIEmailAssistant\Facades\AIEmail;

class TestAIEmailCommand extends Command
{
    protected $signature = 'aiemail:test
                            {--provider= : Choose provider (openai or gemini)}
                            {--tone=friendly : Email tone (friendly, formal, marketing)}
                            {--output=plain : Output type (plain or html)}';

    protected $description = 'Test AI email generation using your configured provider';

    public function handle(): int
    {
        // Use the explicitly provided provider or fall back to configuration.
        $provider = $this->option('provider') ?: config('aiemail.default');
        $tone = $this->option('tone');
        $output = $this->option('output');

        // Validate provider.
        if (!in_array($provider, ['openai', 'gemini'], true)) {
            $this->error('Invalid AI provider. Choose openai or gemini.');
            return self::FAILURE;
        }

        // Validate tone.
        if (!in_array($tone, ['friendly', 'formal', 'marketing'], true)) {
            $this->error('Invalid email tone. Choose friendly, formal, or marketing.');
            return self::FAILURE;
        }

        // Validate output format.
        if (!in_array($output, ['plain', 'html'], true)) {
            $this->error('Invalid output format. Choose plain or html.');
            return self::FAILURE;
        }

        // Apply selected configuration.
        config([
            'aiemail.default' => $provider,
            'aiemail.tone' => $tone,
            'aiemail.output' => $output,
        ]);

        $this->info('Using provider: ' . $provider);
        $this->info('Tone: ' . $tone);
        $this->info('Output: ' . $output);

        // Generate sample email.
        try {
            $email = AIEmail::generate('welcome', [
                'customer_name' => 'Customer',
                'product' => 'My Product',
                'company_name' => 'My Company',
            ]);
        } catch (\Throwable $exception) {
            $this->error('Email generation failed: ' . $exception->getMessage());
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Generated Email:');
        $this->newLine();
        $this->line($email);

        return self::SUCCESS;
    }
}
