@props(['half', 'label', 'values'])
@php
    $types = \App\Models\AttendanceRecord::ABSENCES;
    $status = $values[$half.'_status'] ?? 'present';
    $status = in_array($status, $types, true) ? $status : 'present';
    $reason = $values[$half.'_reason'] ?? '';
    $reason = is_string($reason) ? $reason : '';
@endphp
<fieldset class="mt-5 border-t pt-3" x-data="halfDay(@js($status), @js($reason))" @reset-half="resetHalf()">
    <legend class="pr-3 font-bold text-blue-950">{{ $label }}</legend>
    <div class="mb-3 flex rounded-lg bg-slate-100 p-1 text-xs font-semibold">
        <button type="button" class="flex-1 rounded-md py-2" :class="!away && 'bg-white shadow text-blue-900'"
            :aria-pressed="!away" @click="away=false">Present</button>
        <button type="button" class="flex-[2] rounded-md py-2" :class="away && 'bg-white shadow text-rose-700'"
            :aria-pressed="away" @click="away=true">Leave / Excuse / Absent</button>
    </div>
    <div x-show="!away" class="grid grid-cols-2 gap-3">
        <input type="hidden" name="{{ $half }}_status" value="present" :disabled="away">
        @foreach(['in'=>'Check-In','out'=>'Check-Out'] as $part=>$text)
            @php
                $key = $half.'_'.$part;
                $time = is_string($values[$key] ?? null) ? $values[$key] : '';
            @endphp
            <label class="min-w-0 font-medium"><span class="sr-only">{{ $label }}</span> {{ $text }}
                <input type="time" name="{{ $key }}" :disabled="away" value="{{ $time }}"
                    class="mt-1 block w-full min-w-0 rounded-lg border-slate-300">
            </label>
        @endforeach
    </div>
    <div x-show="away">
        <label>Type
            <select name="{{ $half }}_status" :disabled="!away" class="mt-1 block w-full rounded-lg border-slate-300">
                @foreach($types as $type)
                    <option value="{{ $type }}" @selected($status === $type)>{{ ucfirst($type) }}</option>
                @endforeach
            </select>
        </label>
        <label class="mt-3 block">Reason (15–500 words)
            <textarea name="{{ $half }}_reason" rows="4" required :disabled="!away" x-model="reason"
                x-effect="$el.setCustomValidity(away && !validReason ? 'Enter 15 to 500 words.' : '')"
                class="mt-1 block w-full rounded-lg border-slate-300">{{ $reason }}</textarea>
        </label>
        <div class="mt-1 text-right text-xs" :class="!validReason ? 'text-rose-700' : 'text-emerald-700'"
            x-text="words + ' / 500 words'"></div>
    </div>
</fieldset>
