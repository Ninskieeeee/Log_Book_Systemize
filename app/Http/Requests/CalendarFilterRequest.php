<?php

namespace App\Http\Requests;

use App\Models\CalendarAdjustment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalendarFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return ['month' => ['nullable', 'date_format:Y-m'], 'type' => ['nullable', Rule::in(array_keys(CalendarAdjustment::TYPES))], 'search' => ['nullable', 'string', 'max:255']];
    }
}
