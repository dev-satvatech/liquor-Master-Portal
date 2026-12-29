<?php

namespace App\Enums;

/**
 * Never stored: it follows from paused_at and cancelled_at of the key. Only an active key works.
 */
enum ApiKeyStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Cancelled = 'cancelled';

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Paused => 'warning',
            self::Cancelled => 'neutral',
        };
    }

    /**
     * Choices for a select.
     *
     * @return array<string, string> value => name
     */
    public static function options(): array
    {
        return array_column(self::cases(), 'name', 'value');
    }
}
