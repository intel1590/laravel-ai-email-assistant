
<?php

namespace Tests\Unit;

use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use OmDiaries\AIEmailAssistant\Support\PromptTemplates;
use RuntimeException;

class PromptTemplatesTest extends TestCase
{
    protected string $tempDir;

    protected string $templatesDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'ai-email-tests-'
            . uniqid('', true);

        $this->templatesDir = $this->tempDir
            . DIRECTORY_SEPARATOR
            . 'resources'
            . DIRECTORY_SEPARATOR
            . 'ai-templates';

        mkdir($this->templatesDir, 0755, true);

        // Point Laravel's resource_path() helper to our temporary directory.
        $this->app->instance(
            'path.resources',
            $this->tempDir . DIRECTORY_SEPARATOR . 'resources'
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->tempDir) && is_dir($this->tempDir)) {
            $this->deleteDirectory($this->tempDir);
        }

        parent::tearDown();
    }

    private function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;

            if (is_link($path) || is_file($path)) {
                unlink($path);
            } elseif (is_dir($path)) {
                $this->deleteDirectory($path);
            }
        }

        rmdir($directory);
    }

    public function test_builtin_template_can_be_loaded(): void
    {
        $template = PromptTemplates::get('welcome');

        $this->assertIsString($template);
        $this->assertStringContainsString('Welcome', $template);
        $this->assertStringContainsString(
            '{{customer_name}}',
            $template
        );
    }

    public function test_all_builtin_templates_can_be_loaded(): void
    {
        foreach (['welcome', 'follow_up', 'invoice', 'support'] as $name) {
            $template = PromptTemplates::get($name);

            $this->assertIsString($template);
            $this->assertNotEmpty($template);
        }
    }

    public function test_path_traversal_template_name_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('../../.env');
    }

    public function test_invalid_template_name_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('welcome.php');
    }

    public function test_invalid_output_format_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('welcome', 'friendly', 'xml');
    }

    public function test_invalid_tone_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('welcome', '');
    }

    public function test_custom_plain_text_template_is_loaded(): void
    {
        $content = 'Hello {{customer_name}}, welcome to our service.';

        file_put_contents(
            $this->templatesDir . DIRECTORY_SEPARATOR . 'custom.txt',
            $content
        );

        $template = PromptTemplates::get('custom');

        $this->assertSame($content, $template);
    }

    public function test_custom_html_template_is_loaded_for_html_output(): void
    {
        $content = '<p>Hello {{customer_name}}</p>';

        file_put_contents(
            $this->templatesDir . DIRECTORY_SEPARATOR . 'custom.html',
            $content
        );

        $template = PromptTemplates::get('custom', 'friendly', 'html');

        $this->assertSame($content, $template);
    }

    public function test_plain_text_template_is_used_when_html_template_is_missing(): void
    {
        $content = 'Plain text email template';

        file_put_contents(
            $this->templatesDir . DIRECTORY_SEPARATOR . 'custom.txt',
            $content
        );

        $template = PromptTemplates::get('custom', 'friendly', 'html');

        $this->assertSame($content, $template);
    }

    public function test_oversized_custom_template_is_rejected(): void
    {
        $content = str_repeat('A', 100001);

        file_put_contents(
            $this->templatesDir . DIRECTORY_SEPARATOR . 'large.txt',
            $content
        );

        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('large');
    }

    public function test_symlink_outside_template_directory_is_rejected(): void
    {
        if (!function_exists('symlink')) {
            $this->markTestSkipped(
                'Symbolic links are not supported in this environment.'
            );
        }

        $outsideFile = $this->tempDir
            . DIRECTORY_SEPARATOR
            . 'outside.txt';

        file_put_contents($outsideFile, 'Outside template content');

        $link = $this->templatesDir
            . DIRECTORY_SEPARATOR
            . 'outside.txt';

        if (!@symlink($outsideFile, $link)) {
            $this->markTestSkipped(
                'Unable to create symbolic links in this environment.'
            );
        }

        $this->expectException(RuntimeException::class);

        PromptTemplates::get('outside');
    }

    public function test_unknown_builtin_template_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('unknown_template');
    }
}
