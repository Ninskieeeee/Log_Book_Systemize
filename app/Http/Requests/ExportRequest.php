<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('preview')) {
            $this->merge(['format' => $this->input('preview')]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->role === 'admin'
            ? $this->input('scope') !== 'mine'
            : in_array($this->input('scope'), ['all', 'mine'], true) && ! $this->has('user_id');
    }

    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['docx', 'pdf', 'xlsx'])],
            'history' => ['sometimes', 'boolean'],
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', $this->filled('from') ? 'after_or_equal:from' : 'sometimes'],
            'scope' => ['required', Rule::in(['all', 'mine', 'selected'])],
            'user_id' => ['required_if:scope,selected', 'prohibited_unless:scope,selected', 'integer', Rule::exists('users', 'id')->where('role', 'user')],
            'reasons' => ['sometimes', 'boolean'],
        ];
    }
}
