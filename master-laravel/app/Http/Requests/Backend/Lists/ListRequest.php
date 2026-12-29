<?php

namespace App\Http\Requests\Backend\Lists;

use App\Support\PerPage;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Search, filters and page of a portal list. The route checks the policy.
 *
 * Requests from public/js/live-list.js get an error for a value that is not valid.
 * A normal page visit, such as an old bookmark, ignores that value instead.
 */
abstract class ListRequest extends FormRequest
{
    /** Longest search text. An address in the request log can be this long. */
    public const MAX_SEARCH = 500;

    protected const ACTIVE = 'in:active,inactive';

    protected const YES_NO = 'in:yes,no';

    protected const ID = 'regex:/\A[1-9][0-9]{0,17}\z/';

    /** An ID, or the word for records without one. */
    protected const ID_OR_NONE = 'regex:/\A(none|[1-9][0-9]{0,17})\z/';

    /**
     * Rules of the filters, by field name. An empty filter is always allowed.
     *
     * @return array<string, list<mixed>>
     */
    abstract protected function filters(): array;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rows = ['integer', 'between:1,'.PerPage::MAX];

        return [
            'q' => ['nullable', 'string', 'max:'.self::MAX_SEARCH],
            ...array_map(fn (array $rules): array => ['nullable', 'string', ...$rules], $this->filters()),
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => $this->query('per_page') === 'custom' ? [] : ['nullable', ...$rows],
            'per_page_custom' => $this->query('per_page') === 'custom' ? ['required', ...$rows] : [],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $rows = 'Rows per page must be a whole number from 1 to '.PerPage::MAX.'.';

        return [
            'q.max' => 'The search text can have up to :max characters.',
            'per_page.*' => $rows,
            'per_page_custom.*' => $rows,
            'in' => 'The chosen :attribute is not available. Choose another one.',
            'regex' => 'The chosen :attribute is not available. Choose another one.',
        ];
    }

    public function search(): string
    {
        return $this->string('q')->trim()->toString();
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        // PerPage handles its own values. The views and the paginator read the original request.
        foreach (array_diff($validator->errors()->keys(), ['per_page', 'per_page_custom']) as $name) {
            $this->query->remove($name);
            request()->query->remove($name);
        }
    }
}
