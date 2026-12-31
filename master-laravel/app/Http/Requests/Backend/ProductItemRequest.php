<?php

namespace App\Http\Requests\Backend;

use App\Enums\ProductStatus;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Used to add and to edit a product item. The route checks ProductItemPolicy.
 */
class ProductItemRequest extends FormRequest
{
    /** Units a volume can be entered in. */
    public const UNITS = ['ml' => 'ml', 'l' => 'l', 'oz' => 'oz'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $unit = ['nullable', Rule::in(array_keys(self::UNITS))];
        $volume = ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'];

        return [
            'product_item_status' => ['required', Rule::enum(ProductStatus::class)],
            'product_item_sort_order' => ['required', 'integer', 'between:0,65535'],
            'product_item_pack_count' => ['required', 'integer', 'between:1,65535'],
            'product_item_single_volume' => ['present', 'required_with:product_item_single_volume_unit', ...$volume],
            'product_item_single_volume_unit' => ['present', 'required_with:product_item_single_volume', ...$unit],
            'product_item_volume' => ['present', 'required_with:product_item_volume_unit', ...$volume],
            'product_item_volume_unit' => ['present', 'required_with:product_item_volume', ...$unit],
            'product_item_pack_note' => ['present', 'nullable', 'string', 'max:100'],
            'product_item_container' => ['present', 'nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $total = $this->packTotal();

            if ($validator->errors()->isNotEmpty() || $total === null || $this->product_item_volume_unit !== $this->product_item_single_volume_unit) {
                return;
            }

            if (abs($total - (float) $this->product_item_volume) >= 0.005) {
                $validator->errors()->add('product_item_volume', sprintf(
                    '%d × %s %s is %s. Enter that total, or leave it empty to calculate it.',
                    $this->product_item_pack_count, (float) $this->product_item_single_volume, $this->product_item_single_volume_unit, round($total, 2),
                ));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required_with' => 'Enter both the volume and its unit, or leave both empty.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = array_map(fn (string $field): string => Str::replace('_', ' ', Str::after($field, 'product_item_')), array_combine(
            $fields = array_filter(array_keys($this->rules()), fn (string $field): bool => str_starts_with($field, 'product_item_')),
            $fields,
        ));

        return [
            ...$names,
            'product_item_single_volume' => 'volume of one unit',
            'product_item_single_volume_unit' => 'unit',
            'product_item_volume' => 'total volume',
            'product_item_volume_unit' => 'unit',
        ];
    }

    /**
     * An empty total volume is calculated from the pack.
     */
    protected function prepareForValidation(): void
    {
        $total = $this->packTotal();

        if ($total !== null && ! $this->filled('product_item_volume')
            && in_array($this->product_item_volume_unit, [null, $this->product_item_single_volume_unit], true)) {
            $this->merge([
                'product_item_volume' => number_format($total, 2, '.', ''),
                'product_item_volume_unit' => $this->product_item_single_volume_unit,
            ]);
        }
    }

    private function packTotal(): ?float
    {
        $count = $this->input('product_item_pack_count');
        $volume = $this->input('product_item_single_volume');

        return is_numeric($count) && is_numeric($volume) ? (int) $count * (float) $volume : null;
    }
}
