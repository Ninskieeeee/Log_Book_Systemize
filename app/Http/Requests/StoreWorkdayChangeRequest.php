<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreWorkdayChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'user';
    }

    public function rules(): array
    {
        return [
            'close_date' => ['required', 'date_format:Y-m-d'],
            'open_date' => ['required', 'date_format:Y-m-d', 'different:close_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('close_date') || $validator->errors()->has('open_date')) {
                return;
            }

            $closeWeek = CarbonImmutable::parse($this->input('close_date'))->startOfWeek(Carbon::MONDAY);
            $openWeek = CarbonImmutable::parse($this->input('open_date'))->startOfWeek(Carbon::MONDAY);
            if (! $closeWeek->equalTo($openWeek)) {
                $validator->errors()->add('open_date', 'The dates must be in the same Monday–Sunday week.');
            }
        }];
    }
}
