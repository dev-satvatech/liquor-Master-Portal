<?php

namespace App\Http\Requests\Backend;

use App\Support\PortalTimezone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TimezoneRequest extends FormRequest
{
    /** The choice in the timezone list that uses the offset fields. */
    public const MANUAL = 'manual';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $manual = $this->isManual();

        return [
            'timezone' => ['bail', 'required', 'string', ...($manual ? [] : ['timezone:all'])],
            'offset_sign' => [Rule::excludeIf(! $manual), 'bail', 'required', 'string', Rule::in(['+', '-'])],
            'offset_hours' => [Rule::excludeIf(! $manual), 'bail', 'required', 'numeric', 'digits_between:1,2', 'between:0,14'],
            'offset_minutes' => [Rule::excludeIf(! $manual), 'bail', 'required', 'numeric', 'digits_between:1,2', 'between:0,59'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->isManual() && $validator->errors()->isEmpty() && $this->offset() === null) {
                $validator->errors()->add('offset_hours', 'Choose an offset from UTC-12:00 to UTC+14:00.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['offset_sign' => 'direction', 'offset_hours' => 'hours', 'offset_minutes' => 'minutes'];
    }

    /**
     * The value to save: a timezone name or an offset such as +05:30.
     */
    public function timezone(): string
    {
        return $this->isManual() ? $this->offset() : $this->validated('timezone');
    }

    private function isManual(): bool
    {
        return $this->input('timezone') === self::MANUAL;
    }

    private function offset(): ?string
    {
        return PortalTimezone::offset($this->input('offset_sign'), (int) $this->input('offset_hours'), (int) $this->input('offset_minutes'));
    }
}
