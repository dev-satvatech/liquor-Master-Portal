<?php

namespace App\Http\Requests\Backend;

use App\Enums\BarcodeKind;
use App\Services\Catalog\GtinNormalizer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Used to add and to edit a barcode. The route checks ProductBarcodePolicy.
 * ProductBarcodeService checks that no other item has the same UPC/GTIN.
 */
class ProductBarcodeRequest extends FormRequest
{
    public const GTIN = 'gtin';

    public const STORE_CODE = 'store';

    public const CODE_TYPES = [self::GTIN => 'UPC, EAN or GTIN', self::STORE_CODE => 'Store code'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'code_type' => ['required', Rule::in(array_keys(self::CODE_TYPES))],
            'product_barcode_code_raw' => ['bail', 'required', 'string', 'max:32', $this->validCode(...)],
            'product_barcode_kind' => ['required', Rule::enum(BarcodeKind::class)],
            'is_main' => ['boolean'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $canBeMain = $this->input('code_type') === self::GTIN && $this->input('product_barcode_kind') === BarcodeKind::Unit->value;

            if ($validator->errors()->isEmpty() && $this->isMain() && ! $canBeMain) {
                $validator->errors()->add('is_main', 'Only a UPC, EAN or GTIN of the item itself can be the main barcode.');
            }
        }];
    }

    /**
     * @return array{product_barcode_code_raw: string, product_barcode_gtin14: ?string, product_barcode_kind: string}
     */
    public function barcodeAttributes(): array
    {
        return [
            'product_barcode_code_raw' => $this->validated('product_barcode_code_raw'),
            'product_barcode_gtin14' => $this->validated('code_type') === self::GTIN
                ? $this->gtin()->normalize($this->validated('product_barcode_code_raw'))
                : null,
            'product_barcode_kind' => $this->validated('product_barcode_kind'),
        ];
    }

    public function isMain(): bool
    {
        return $this->boolean('is_main');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code_type' => 'type of code',
            'product_barcode_code_raw' => 'code',
            'product_barcode_kind' => 'use',
            'is_main' => 'main barcode',
        ];
    }

    /**
     * A UPC typed as "0 80660 95608 9" is stored as its digits only.
     */
    protected function prepareForValidation(): void
    {
        $code = $this->input('product_barcode_code_raw');

        if ($this->input('code_type') === self::GTIN && is_string($code)) {
            $this->merge(['product_barcode_code_raw' => $this->gtin()->clean($code)]);
        }
    }

    private function validCode(string $attribute, string $value, Closure $fail): void
    {
        $gtin = $this->gtin();

        if ($this->input('code_type') === self::STORE_CODE) {
            if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9 ._\/-]*\z/', $value) !== 1) {
                $fail('Use only letters, numbers, spaces and . _ / -');
            } elseif (strlen($gtin->clean($value)) >= 12 && $gtin->normalize($value) !== null) {
                // Shorter store codes can look like a GTIN-8 by chance.
                $fail('This is a valid UPC, EAN or GTIN. Choose that type, so the item can be found by it.');
            }

            return;
        }

        if (! $gtin->hasGtinLength($value)) {
            $fail('Enter all 8, 12, 13 or 14 digits, including the first and last small ones. For any other code, choose Store code.');
        } elseif ($gtin->normalize($value) === null) {
            $fail('This is not a valid UPC, EAN or GTIN: the last digit does not match the others. Check the code and enter it again.');
        }
    }

    private function gtin(): GtinNormalizer
    {
        return app(GtinNormalizer::class);
    }
}
