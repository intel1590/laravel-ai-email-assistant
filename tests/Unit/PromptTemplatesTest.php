<?php

namespace Tests\Unit;

use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use OmDiaries\AIEmailAssistant\Support\PromptTemplates;
use RuntimeException;

class PromptTemplatesTest extends TestCase
{
    private string $resourceDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resourceDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'ai-email-templates-'
            . bin2hex(random_bytes(6));

        mkdir($this->resourceDirectory, 0777, true);
        $this->app->useResourcePath($this->resourceDirectory);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->resourceDirectory);
        parent::tearDown();
    }

    public function test_builtin_template_can_be_loaded(): void
    {
        $template = PromptTemplates::get('welcome');

        $this->assertStringContainsString('{{customer_name}}', $template);
        $this->assertStringContainsString('{{product}}', $template);
    }

    public function test_path_traversal_template_name_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('../.env');
    }

    public function test_custom_template_is_loaded_from_allowed_directory(): void
    {
        mkdir($this->resourceDirectory . DIRECTORY_SEPARATOR . 'ai-templates');
        file_put_contents(
            $this->resourceDirectory . DIRECTORY_SEPARATOR . 'ai-templates'
                . DIRECTORY_SEPARATOR . 'custom.txt',
            'Custom template for {{name}}'
        );

        $this->assertSame(
            'Custom template for {{name}}',
            PromptTemplates::get('custom', 'friendly', 'plain')
        );
    }

    public function test_oversized_custom_template_is_rejected(): void
    {
        mkdir($this->resourceDirectory . DIRECTORY_SEPARATOR . 'ai-templates');
        file_put_contents(
            $this->resourceDirectory . DIRECTORY_SEPARATOR . 'ai-templates'
                . DIRECTORY_SEPARATOR . 'large.txt',
            str_repeat('x', 100001)
        );

        $this->expectException(InvalidArgumentException::class);

        PromptTemplates::get('large', 'friendly', 'plain');
    }

    public function test_symlink_outside_template_directory_is_rejected(): void
    {
        $templates = $this->resourceDirectory . DIRECTORY_SEPARATOR . 'ai-templates';
        mkdir($templates);

        $outside = $this->resourceDirectory . DIRECTORY_SEPARATOR . 'outside.txt';
        file_put_contents($outside, 'outside content');

        $link = $templates . DIRECTORY_SEPARATOR . 'escape.txt';
        if (!@symlink($outside, $link)) {
            $this->markTestSkipped('Symlinks are not available in this environment.');
        }

        $this->expectException(RuntimeException::class);

        PromptTemplates::get('escape', 'friendly', 'plain');
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
