<?php

namespace OmDiaries\AIEmailAssistant\Tests;

use OmDiaries\AIEmailAssistant\AIEmailServiceProvider;
use OmDiaries\AIEmailAssistant\Facades\AIEmail;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AIEmailServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'AIEmail' => AIEmail::class,
        ];
    }
}
