@props(['day', 'record','blocked'])
@php
    $retry = old('date') === $day && $errors->any();
    $url = route('attendance.write', [auth()->id(), $day]);
    $values = $retry ? old() : ($record?->snapshot() ?? []);
@endphp
<div class="font-sans text-sm font-normal text-slate-800" x-data="{deleting:false, busy:false}"
    @if($retry) x-init="$nextTick(() => $refs.editor.showModal())" @endif>
    <button type="button" class="whitespace-nowrap rounded-md bg-blue-950 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800"
        @click="$refs.editor.showModal()">Add / Edit Time</button>
    <dialog id="editor-{{ $day }}" x-ref="editor" aria-label="Add or edit time" @close="$refs.entry.reset(); $refs.entry.querySelectorAll('fieldset').forEach(el => el.dispatchEvent(new Event('reset-half')))"
        class="w-[94%] max-w-lg rounded-2xl p-6 text-left shadow-xl backdrop:bg-blue-950/50">
        <h2 class="text-xl font-bold text-blue-950">Add / Edit Time</h2>
        <p class="mt-1 text-slate-600">{{ auth()->user()->name }} · {{ $day }}</p>
        @if($retry)
            <ul role="alert" class="mt-3 text-rose-700">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <form x-ref="entry" method="POST" action="{{ $url }}" @submit.prevent="deleting=false; $refs.confirmation.showModal()">
            @csrf
            @method('PUT')
            <input type="hidden" name="date" value="{{ $day }}">
            @foreach(['am'=>'Morning','pm'=>'Afternoon'] as $half=>$label)
                @if(isset($blocked[$half]))
                    <p class="mt-4 rounded-lg bg-amber-50 p-3">{{ $label }} closed · {{ $blocked[$half]->title }}</p>
                @else
                <x-half-day :half="$half" :label="$label" :values="$values" />
                @endif
            @endforeach
            <p class="my-4 text-slate-600">Complete both times for each half-day worked. Leave unused pairs blank. Everyone can read absence reasons.</p>
            <div class="flex flex-wrap items-center justify-end gap-4">
                @if($record)
                    <button type="button" class="mr-auto text-rose-700" @click="deleting=true; $refs.confirmation.showModal()">{{ $blocked ? 'Clear open half' : 'Delete' }}</button>
                @endif
                <button type="button" @click="$refs.editor.close()">Cancel</button>
                <button class="rounded-lg bg-blue-950 px-4 py-2 text-white">Save</button>
            </div>
        </form>
        @if($record)
            <form x-ref="remove" method="POST" action="{{ $url }}">@csrf @method('DELETE')</form>
        @endif
        <x-confirm-dialog summary="Save attendance for {{ $day }}." :removal="$blocked ? 'Only the open half will be cleared.' : 'This will delete the time entry.'" />
    </dialog>
</div>
