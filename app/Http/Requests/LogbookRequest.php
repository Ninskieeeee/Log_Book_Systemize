<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LogbookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', $this->filled('from') ? 'after_or_equal:from' : 'sometimes'],
            'name' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
        ];
    }
}
