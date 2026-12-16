<?php

namespace App\Http\Requests;

use App\Models\CalendarAdjustment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalendarRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = ['confirmation' => ['nullable', 'string'], 'decision' => ['nullable', Rule::in(['count', 'exclude'])]];
        if ($this->isMethod('DELETE')) {
            return $rules;
        }
        if ($this->routeIs('calendar.weekdays')) {
            return $rules + ['weekdays' => ['sometimes', 'array'], 'weekdays.*' => ['integer', 'between:1,7', 'distinct']];
        }

        return $rules + [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(CalendarAdjustment::TYPES))],
            'description' => ['nullable', 'string', 'max:10000'],
            'applies_to' => ['required', Rule::in(array_keys(CalendarAdjustment::PARTS))],
            'allow_voluntary_work' => ['sometimes', 'boolean'],
        ];
    }
}
