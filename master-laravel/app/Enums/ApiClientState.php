<?php

namespace App\Enums;

/**
 * Whether a client website has access today. Never stored: it follows from the
 * status and the dates of the account. Only Active gives access to the API.
 */
enum ApiClientState: string
{
    case Active = 'active';
    case Scheduled = 'scheduled';
    case Expired = 'expired';
    case Suspended = 'suspended';

    public function label(): string
    {
        return $this === self::Scheduled ? 'Not started' : $this->name;
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Scheduled => 'info',
            self::Expired => 'danger',
            self::Suspended => 'neutral',
        };
    }

    /**
     * Choices for a select.
     *
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $state): string => $state->label(), self::cases()),
        );
    }
}
