<?php

namespace App\Enums;

/**
 * What a barcode is printed on. Stored in product_barcode_kind.
 */
enum BarcodeKind: string
{
    case Unit = 'unit';
    case Carton = 'case';

    public function label(): string
    {
        return match ($this) {
            self::Unit => 'The item itself',
            self::Carton => 'A case of this item',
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
            array_map(fn (self $kind): string => $kind->label(), self::cases()),
        );
    }
}
