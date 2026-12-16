<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WorkPeriodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'start_date' => ['present', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'end_date' => ['present', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'confirmation' => ['nullable', 'string'],
            'decision' => ['nullable', 'in:exclude,count'],
        ];
    }
}
