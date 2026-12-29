<?php

namespace App\Enums;

/**
 * The status set in the portal. ApiClientState also takes the dates into account.
 */
enum ApiClientStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';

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
