<?php

namespace App\Services\Catalog;

/**
 * Turns the codes printed under a barcode into one form, the 14-digit GTIN, so
 * the same product is found from its UPC-A, UPC-E, EAN or GTIN-14.
 */
class GtinNormalizer
{
    /** Digits in a GTIN-8, UPC-A, EAN-13 and GTIN-14. */
    private const LENGTHS = [8, 12, 13, 14];

    /**
     * Removes the spaces and hyphens that are often printed between the digits.
     */
    public function clean(string $code): string
    {
        return preg_replace('/[\s-]+/', '', $code) ?? '';
    }

    /**
     * Returns null when the code is not a GTIN or its check digit is wrong.
     * A missing check digit or leading zero is not guessed.
     */
    public function normalize(string $code): ?string
    {
        $digits = $this->clean($code);

        if (! $this->hasGtinLength($digits)) {
            return null;
        }

        // GS1 does not issue GTIN-8s that start with 0, so such a code is a UPC-E.
        if (strlen($digits) === 8 && $digits[0] === '0') {
            $digits = $this->expandUpcE($digits);
        }

        if (trim($digits, '0') === '' || $this->checkDigit(substr($digits, 0, -1)) !== $digits[-1]) {
            return null;
        }

        return str_pad($digits, 14, '0', STR_PAD_LEFT);
    }

    public function hasGtinLength(string $code): bool
    {
        $digits = $this->clean($code);

        return preg_match('/\A[0-9]+\z/', $digits) === 1 && in_array(strlen($digits), self::LENGTHS, true);
    }

    /**
     * The GS1 check digit for a code without its last digit.
     */
    public function checkDigit(string $body): string
    {
        $sum = 0;

        // From the right, the digits count three times and once in turn.
        foreach (str_split(strrev($body)) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 3 : 1);
        }

        return (string) ((10 - $sum % 10) % 10);
    }

    /**
     * A UPC-E is a UPC-A with its zeros left out. Its sixth digit says where they were.
     */
    private function expandUpcE(string $code): string
    {
        [$system, $a, $b, $c, $d, $e, $last, $check] = str_split($code);

        $body = match ($last) {
            '0', '1', '2' => "{$a}{$b}{$last}0000{$c}{$d}{$e}",
            '3' => "{$a}{$b}{$c}00000{$d}{$e}",
            '4' => "{$a}{$b}{$c}{$d}00000{$e}",
            default => "{$a}{$b}{$c}{$d}{$e}0000{$last}",
        };

        return $system.$body.$check;
    }
}
