<?php

namespace App\Enums;

/**
 * What an administrator did with an API key, see App\Models\ApiKeyEvent.
 */
enum ApiKeyAction: string
{
    case Paused = 'paused';
    case Resumed = 'resumed';

    public function tone(): string
    {
        return $this === self::Paused ? 'warning' : 'success';
    }
}
