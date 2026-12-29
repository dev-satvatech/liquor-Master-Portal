<?php

namespace App\Http\Requests\Api;

class ProductListRequest extends ListRequest
{
    private const FILTERS = ['department', 'category', 'brand'];

    protected array $lists = ['ids', 'codes'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['ids'][] = 'prohibits:codes,'.implode(',', self::FILTERS);

        return $rules + [
            'codes' => ['filled', 'array', 'max:'.config('portal.api.max_batch'), 'prohibits:'.implode(',', self::FILTERS)],
            'codes.*' => ['string', 'max:32'],
        ] + array_fill_keys(self::FILTERS, ['filled', 'string', self::ID]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codes.*.max' => 'A code can have at most 32 characters.',
            '*.prohibits' => 'Use only one of ids, codes or the filters department, category and brand.',
            '*.regex' => 'The :attribute must be a whole number above 0.',
        ] + parent::messages();
    }

    /**
     * @return ?array<int, string> null when no codes were asked for
     */
    public function codes(): ?array
    {
        return $this->has('codes') ? $this->validated('codes') : null;
    }

    /**
     * @return array<string, int>
     */
    public function filters(): array
    {
        return array_map(intval(...), $this->safe(self::FILTERS));
    }

    /**
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return parent::parameters() + ['codes' => $this->codes(), 'filters' => $this->filters()];
    }
}
