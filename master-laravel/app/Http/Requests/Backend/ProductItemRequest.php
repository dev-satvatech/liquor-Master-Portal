<?php

namespace App\Http\Requests\Backend;

use App\Enums\MetaValueType;
use App\Enums\ProductStatus;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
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

    public const MAX_META = 50;

    private const TEXT_FIELDS = ['country', 'state', 'region', 'varietal', 'style', 'origin', 'brewery', 'subtype'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $unit = ['nullable', Rule::in(array_keys(self::UNITS))];
        $volume = ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'];

        return [
            'product_item_web_title' => ['present', 'nullable', 'string', 'max:255'],
            'product_item_status' => ['required', Rule::enum(ProductStatus::class)],
            'product_item_sort_order' => ['required', 'integer', 'between:0,65535'],
            'product_item_pack_count' => ['required', 'integer', 'between:1,65535'],
            'product_item_single_volume' => ['present', 'required_with:product_item_single_volume_unit', ...$volume],
            'product_item_single_volume_unit' => ['present', 'required_with:product_item_single_volume', ...$unit],
            'product_item_volume' => ['present', 'required_with:product_item_volume_unit', ...$volume],
            'product_item_volume_unit' => ['present', 'required_with:product_item_volume', ...$unit],
            'product_item_pack_note' => ['present', 'nullable', 'string', 'max:100'],
            'product_item_container' => ['present', 'nullable', 'string', 'max:30'],
            'product_item_abv' => ['present', 'nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'product_item_ibu' => ['present', 'nullable', 'numeric', 'decimal:0,1', 'between:0,9999.9'],
            'product_item_thc_mg' => ['present', 'nullable', 'numeric', 'decimal:0,2', 'between:0,99999.99'],
            'product_item_age_years' => ['present', 'nullable', 'integer', 'between:0,65535'],
            ...array_fill_keys(array_map(fn (string $field): string => "product_item_{$field}", self::TEXT_FIELDS), ['present', 'nullable', 'string', 'max:100']),
            // Sent by the product page, which does not show the extra details.
            'keep_meta' => ['boolean'],
            'meta' => ['array', 'max:'.self::MAX_META],
            'meta.*' => ['array'],
            'meta.*.key' => ['required', 'string', 'max:100', 'regex:/\A[a-z0-9]+(_[a-z0-9]+)*\z/'],
            'meta.*.type' => ['required', Rule::enum(MetaValueType::class)],
            'meta.*.value' => ['bail', 'required', 'string', 'max:10000', $this->validJson(...)],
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
     * @return array<string, mixed>
     */
    public function itemAttributes(): array
    {
        return Arr::except($this->validated(), ['meta', 'keep_meta']);
    }

    /**
     * @return array<int, array{key: string, type: string, value: string}>|null null keeps the stored extra details
     */
    public function meta(): ?array
    {
        return $this->boolean('keep_meta') ? null : $this->validated('meta', []);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required_with' => 'Enter both the volume and its unit, or leave both empty.',
            'meta.max' => 'An item can have up to '.self::MAX_META.' extra details.',
            'meta.*.key.regex' => 'Use letters and numbers, such as serving_suggestion.',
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
            'product_item_abv' => 'ABV',
            'product_item_ibu' => 'IBU',
            'product_item_thc_mg' => 'THC',
            'product_item_age_years' => 'age',
            'product_item_subtype' => 'type',
            'meta.*.key' => 'name',
            'meta.*.type' => 'type',
            'meta.*.value' => 'value',
        ];
    }

    /**
     * An empty total volume is calculated from the pack, empty detail rows are
     * dropped, and a detail name such as "Serving suggestion" becomes serving_suggestion.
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

        $meta = $this->input('meta') ?? [];

        if (is_array($meta)) {
            // The row numbers are kept, so an error is shown at its own row.
            $meta = array_filter($meta, fn (mixed $row): bool => ! is_array($row) || filled($row['key'] ?? null) || filled($row['value'] ?? null));
            $meta = array_map(fn (mixed $row): mixed => is_array($row) && is_string($row['key'] ?? null)
                ? ['key' => Str::slug($row['key'], '_')] + $row
                : $row, $meta);
        }

        $this->merge(['meta' => $meta]);
    }

    private function packTotal(): ?float
    {
        $count = $this->input('product_item_pack_count');
        $volume = $this->input('product_item_single_volume');

        return is_numeric($count) && is_numeric($volume) ? (int) $count * (float) $volume : null;
    }

    private function validJson(string $attribute, mixed $value, Closure $fail): void
    {
        $type = $this->input(Str::replaceEnd('.value', '.type', $attribute));

        if ($type === MetaValueType::Json->value && ! json_validate($value)) {
            $fail('Enter valid JSON, such as 4.5 or ["Oak", "Vanilla"], or choose another type.');
        }
    }
}
