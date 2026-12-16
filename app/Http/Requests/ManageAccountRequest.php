<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ManageAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'admin' && $this->route('person')->role === 'user';
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['activate', 'deactivate', 'reset', 'email'])],
            'email' => $this->input('action') === 'email'
                ? ['required', 'string', 'email', 'lowercase', 'max:255', Rule::unique('users')->ignore($this->route('person'))]
                : ['prohibited'],
            'password' => $this->input('action') === 'reset'
                ? ['required', 'string', 'confirmed', Password::defaults()]
                : ['prohibited'],
        ];
    }
}
