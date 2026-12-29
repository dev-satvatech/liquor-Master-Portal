<?php

namespace App\Enums;

/**
 * What an administrator did with an API key, see App\Models\ApiKeyEvent.
 */
enum ApiKeyAction: string
{
    case Paused = 'paused';
    case Resumed = 'resumed';
    case Deleted = 'deleted';

    public function tone(): string
    {
        return match ($this) {
            self::Paused => 'warning',
            self::Resumed => 'success',
            self::Deleted => 'danger',
        };
    }
}
