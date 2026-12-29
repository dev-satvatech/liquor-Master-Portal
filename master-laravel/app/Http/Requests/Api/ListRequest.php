<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A list of records: all of them in pages, or the ones with the given ids.
 * The key was already checked by AuthenticateApiClient.
 */
class ListRequest extends FormRequest
{
    protected const ID = 'regex:/\A[1-9][0-9]{0,17}\z/';

    /**
     * Parameters that hold several values, separated by commas.
     *
     * @var array<int, string>
     */
    protected array $lists = ['ids'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // "filled": an empty list must not return the whole catalog.
            'ids' => ['filled', 'array', 'max:'.config('portal.api.max_batch')],
            'ids.*' => ['string', self::ID],
            'page' => ['filled', 'integer', 'between:1,1000000'],
            'per_page' => ['filled', 'integer', 'between:1,'.config('portal.api.max_per_page')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.*.string' => 'Every id must be a whole number above 0.',
            'ids.*.regex' => 'Every id must be a whole number above 0.',
            '*.max' => 'Use at most :max :attribute in one request.',
            '*.filled' => 'The :attribute parameter is empty.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['per_page' => 'per_page'];
    }

    /**
     * @return ?array<int, int> null when no ids were asked for
     */
    public function ids(): ?array
    {
        return $this->has('ids') ? array_map(intval(...), $this->validated('ids')) : null;
    }

    public function perPage(): int
    {
        return $this->integer('per_page', config('portal.api.per_page'));
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }

    /**
     * Every value that changes the response. The catalog cache depends on it, so a
     * new parameter must be added here too.
     *
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return ['ids' => $this->ids(), 'page' => $this->page(), 'per_page' => $this->perPage()];
    }

    protected function prepareForValidation(): void
    {
        foreach ($this->lists as $name) {
            if (is_string($this->query($name))) {
                $values = array_map(trim(...), explode(',', $this->query($name)));
                $this->merge([$name => array_values(array_unique(array_filter($values, fn (string $value): bool => $value !== '')))]);
            }
        }
    }
}
