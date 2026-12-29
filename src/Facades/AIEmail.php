<?php

namespace OmDiaries\AIEmailAssistant\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string generate(string $templateName, array $data = [])
 *
 * @see \OmDiaries\AIEmailAssistant\Services\AIEmailService
 */
class AIEmail extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'aiemail';
    }
}
