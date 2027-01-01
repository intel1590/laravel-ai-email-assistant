
<?php

namespace OmDiaries\AIEmailAssistant;

use Illuminate\Support\ServiceProvider;
use OmDiaries\AIEmailAssistant\Console\TestAIEmailCommand;
use OmDiaries\AIEmailAssistant\Services\AIEmailService;

class AIEmailServiceProvider extends ServiceProvider
{
    /**
     * Register package services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/aiemail.php',
            'aiemail'
        );

        $this->app->singleton('aiemail', function ($app): AIEmailService {
            return $app->make(AIEmailService::class);
        });
    }

    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/aiemail.php' => config_path('aiemail.php'),
        ], 'ai-email-assistant-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                TestAIEmailCommand::class,
            ]);
        }
    }
}
