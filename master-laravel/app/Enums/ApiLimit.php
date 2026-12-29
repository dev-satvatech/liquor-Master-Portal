<?php

namespace App\Enums;

/**
 * A limit of an API key. The value is the name in config portal.api.limits, the column in
 * api_keys and the form field. The setting in the options table has "api_" in front of it.
 */
enum ApiLimit: string
{
    case PerMinute = 'requests_per_minute';
    case PerHour = 'requests_per_hour';
    case PerDay = 'requests_per_day';
    case Timeout = 'timeout_seconds';
    case Payload = 'max_payload_kb';

    /**
     * The limits on the number of requests, longest interval first.
     *
     * @return list<self>
     */
    public static function intervals(): array
    {
        return [self::PerDay, self::PerHour, self::PerMinute];
    }

    public function option(): string
    {
        return "api_{$this->value}";
    }

    /**
     * Length of the interval that is counted. Null for a limit that is not counted.
     */
    public function seconds(): ?int
    {
        return match ($this) {
            self::PerMinute => 60,
            self::PerHour => 3600,
            self::PerDay => 86400,
            self::Timeout, self::Payload => null,
        };
    }

    /**
     * The highest value an administrator can enter.
     */
    public function max(): int
    {
        return match ($this) {
            self::PerMinute => 100_000,
            self::PerHour => 1_000_000,
            self::PerDay => 10_000_000,
            self::Timeout => 300,
            self::Payload => 10_240,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PerMinute => 'Requests per minute',
            self::PerHour => 'Requests per hour',
            self::PerDay => 'Requests per day',
            self::Timeout => 'Request timeout (seconds)',
            self::Payload => 'Largest request payload (KB)',
        };
    }

    /**
     * Short text for a value, such as "120 / minute".
     */
    public function text(int $value): string
    {
        return number_format($value).match ($this) {
            self::PerMinute => ' / minute',
            self::PerHour => ' / hour',
            self::PerDay => ' / day',
            self::Timeout => ' s timeout',
            self::Payload => ' KB payload',
        };
    }

    /**
     * End of the names of the response headers. The minute has the usual names without an end.
     */
    public function headerSuffix(): string
    {
        return match ($this) {
            self::PerHour => '-Hour',
            self::PerDay => '-Day',
            default => '',
        };
    }

    /**
     * Validation rules for all limits.
     *
     * @param  'required'|'nullable'  $presence
     * @return array<string, list<string>>
     */
    public static function rules(string $presence): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $limit): array => ['bail', $presence, 'integer', "between:1,{$limit->max()}"], self::cases()),
        );
    }

    /**
     * Names for the validation messages.
     *
     * @return array<string, string>
     */
    public static function names(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $limit): string => lcfirst($limit->label()), self::cases()),
        );
    }
}
