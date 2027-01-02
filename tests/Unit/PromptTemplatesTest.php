
<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use OmDiaries\AIEmailAssistant\Support\PromptTemplates;
use PHPUnit\Framework\TestCase;

class PromptTemplatesTest extends TestCase
{
    protected string $tempDir;

    protected string $templatesDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir()
            . '/ai-email-tests-' . uniqid('', true);

        $this->templatesDir = $this->tempDir
            . '/resources/ai-templates';

        mkdir($this->templatesDir, 0755, true);

        // PromptTemplates uses Laravel's resource_path() helper.
        // Set the application base path before resolving resources.
        $app = new \Illuminate\Foundation\Application($this->tempDir);

        $app->setBasePath($this->tempDir);

        $this->app = $app;
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_builtin_template_can_be_loaded(): void
    {
        $template = PromptTemplates::get('welcome');

        $this->assertIsString($template);
        $this->assertStringContainsString('Welcome', $template);
        $this->assertStringContainsString('{{customer_name}}', $template);
    }

    public function test_path_traversal_template_name_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PromptTemplates::get('../../.env');
    }

    public function test_custom_template_is_loaded_from_allowed_directory(): void
    {
        $content = 'Hello {{customer_name}}, welcome to our service.';

        file_put_contents(
            $this->templatesDir . '/custom.txt',
            $content
        );

        $template = PromptTemplates::get('custom');

        $this->assertSame($content, $template);
    }

    public function test_oversized_custom_template_is_rejected(): void
    {
        $content = str_repeat('A', 100001);

        file_put_contents(
            $this->templatesDir . '/large.txt',
            $content
        );

        $this->expectException(\InvalidArgumentException::class);

        PromptTemplates::get('large');
    }

    public function test_symlink_outside_template_directory_is_rejected(): void
    {
        $outsideFile = $this->tempDir . '/outside.txt';

        file_put_contents($outsideFile, 'Outside template content');

        $link = $this->templatesDir . '/outside.txt';

        if (! function_exists('symlink') || ! @symlink($outsideFile, $link)) {
            $this->markTestSkipped(
                'Symbolic links are not supported in this environment.'
            );
        }

        $this->expectException(\InvalidArgumentException::class);

        PromptTemplates::get('outside');
    }
}
