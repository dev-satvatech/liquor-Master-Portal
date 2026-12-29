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
    /** The full key was shown or copied. */
    case Viewed = 'viewed';

    public function tone(): string
    {
        return match ($this) {
            self::Paused => 'warning',
            self::Resumed => 'success',
            self::Deleted => 'danger',
            self::Viewed => 'info',
        };
    }
}
