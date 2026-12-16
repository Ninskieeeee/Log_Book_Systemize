<?php

namespace App\Http\Requests;

use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\WorkCalendar;
use App\Services\WorkPeriodService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class AttendanceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['date' => $this->route('day')]);
    }

    public function authorize(): bool
    {
        return $this->user()->can('manageRow', [AttendanceRecord::class, $this->route('owner')]);
    }

    public function guardPeriod(User $owner, WorkPeriodService $periods): void
    {
        $day = $this->route('day');
        if (! $this->user()->can('writeDate', [AttendanceRecord::class, $owner, Carbon::parse($day), $periods])) {
            throw ValidationException::withMessages(['date' => $periods->error($owner, $day) ?? 'You cannot edit this row.']);
        }
    }

    public function guardCalendar(array $blocked): void
    {
        foreach ($blocked as $half => $event) {
            if (count($blocked) === 2 || $this->anyFilled([$half.'_in', $half.'_out', $half.'_reason']) || $this->input($half.'_status', 'present') !== 'present') {
                if (! $this->user()->can('manageHalf', [AttendanceRecord::class, $this->route('owner'), $half, $blocked])) {
                    throw ValidationException::withMessages(['date' => strtoupper($half).' is closed for '.$event->title.'. Attendance cannot be changed.']);
                }
            }
        }
    }

    public function rules(): array
    {
        $rules = ['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'], 'user_id' => 'prohibited'];
        if (validator(['date' => $this->route('day')], ['date' => $rules['date']])->passes()) {
            $this->guardPeriod($this->route('owner'), new WorkPeriodService);
        }
        if ($this->isMethod('DELETE')) {
            return $rules;
        }

        foreach (['am', 'pm'] as $half) {
            $rules[$half.'_status'] = ['sometimes', 'required', Rule::in(['present', ...AttendanceRecord::ABSENCES])];
            if ($this->away($half)) {
                $rules[$half.'_in'] = $rules[$half.'_out'] = ['exclude'];
                $rules[$half.'_reason'] = ['bail', 'required', 'string', function ($attribute, $value, $fail) {
                    $count = preg_match_all("/[\p{L}\p{N}][\p{L}\p{M}\p{N}]*(?:['’-][\p{L}\p{N}][\p{L}\p{M}\p{N}]*)*/u", $value);
                    if ($count < 15 || $count > 500) {
                        $fail('The :attribute must contain 15 to 500 words.');
                    }
                }];

                continue;
            }
            $rules[$half.'_reason'] = ['exclude'];
            $rules[$half.'_in'] = ['nullable', 'date_format:H:i', 'required_with:'.$half.'_out'];
            $rules[$half.'_out'] = ['nullable', 'date_format:H:i', 'required_with:'.$half.'_in', 'after:'.$half.'_in'];
        }
        if (! $this->away('am') && ! $this->away('pm') && $this->filled('am_out')) {
            $rules['pm_in'][] = 'after:am_out';
        }

        return $rules;
    }

    private function away(string $half): bool
    {
        return in_array($this->input($half.'_status'), AttendanceRecord::ABSENCES, true);
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $validator->errors()->has('date')) {
                $this->guardCalendar((new WorkCalendar)->blocked($this->route('day')));
            }
            if (! $this->isMethod('DELETE') && ! $this->away('am') && ! $this->away('pm') && ! $this->anyFilled(AttendanceRecord::TIMES)) {
                $validator->errors()->add('am_in', 'Enter a complete time pair or select a reason for absence.');
            }
        }];
    }
}
