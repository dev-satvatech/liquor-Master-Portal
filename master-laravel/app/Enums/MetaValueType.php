<?php

namespace App\Enums;

/**
 * How the value of an extra detail is entered in the portal. The database
 * always holds JSON, so the type is read back from the stored value.
 */
enum MetaValueType: string
{
    case Text = 'text';
    case List = 'list';
    case Json = 'json';

    /**
     * Choices for a select.
     *
     * @return array<string, string> value => name
     */
    public static function options(): array
    {
        return [
            self::Text->value => 'Text',
            self::List->value => 'List, one per line',
            self::Json->value => 'JSON (advanced)',
        ];
    }

    /**
     * The form fields for a stored value. Whatever the text and list types cannot
     * hold exactly, such as a number, is shown as JSON so that saving does not change it.
     *
     * @return array{type: string, value: string}
     */
    public static function toForm(?string $json): array
    {
        $value = json_decode($json ?? 'null');

        if (is_string($value) && trim($value) !== '') {
            return ['type' => self::Text->value, 'value' => $value];
        }

        $isLines = is_array($value) && $value !== []
            && array_all($value, fn (mixed $line): bool => is_string($line) && $line !== '' && trim($line) === $line && ! preg_match('/\R/', $line));

        return $isLines
            ? ['type' => self::List->value, 'value' => implode("\n", $value)]
            : ['type' => self::Json->value, 'value' => $json ?? 'null'];
    }

    /**
     * The value to store for what was entered.
     */
    public function parse(string $input): mixed
    {
        $input = str_replace("\r\n", "\n", $input);

        return match ($this) {
            self::Text => $input,
            self::List => array_values(array_filter(array_map(trim(...), explode("\n", $input)), fn (string $line): bool => $line !== '')),
            self::Json => json_decode($input),
        };
    }
}
