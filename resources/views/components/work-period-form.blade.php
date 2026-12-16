@props(['person'=>null,'settings'=>null])
<div x-data="calendarChange">
    <form x-ref="change" data-period method="POST" action="{{ $person ? route('period.user',$person) : route('period.update') }}" @submit.prevent="submit($el)" class="space-y-4">
        @csrf
        @method('PUT')
        @if($person)
            <h2 class="text-lg font-bold">Work period · {{ $person->name }}</h2>
            <p>Clear either date to use the corresponding global date.</p>
        @else
            <p>Without a start date, users need a personal start date to log time. Leave the end blank for an open period.</p>
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach(['start_date'=>'Start Date','end_date'=>'End Date (optional)'] as $key=>$label)
                <label class="min-w-0 font-medium">{{ $person ? '' : 'Global ' }}{{ $label }}
                    <input type="date" name="{{ $key }}" value="{{ $person ? $person->$key : $settings->{'logbook_'.$key} }}" class="mt-1 block w-full min-w-0 rounded-lg border-slate-300">
                </label>
            @endforeach
        </div>
        <p role="alert" x-text="error" class="text-rose-700"></p>
        @if($person)<footer class="dialog-footer"><button type="button" class="mr-4" @click="$el.closest('dialog').close()">Cancel</button>@endif
        <button class="rounded-lg bg-blue-950 px-5 py-2 text-white" :disabled="busy">Save</button>@if($person)</footer>@endif
    </form>
    <dialog x-ref="confirm" class="w-[94%] max-w-md space-y-4 rounded-xl p-6 text-blue-950 backdrop:bg-blue-950/50">
        <h2 class="text-lg font-bold">Are you sure you want to save these changes?</h2>
        <p x-text="summary"></p>
        <p x-text="error" class="text-rose-700"></p>
        <div x-show="affected" class="space-y-3 rounded-lg bg-amber-50 p-4">
            <p><strong x-text="affected"></strong> records will be marked “Outside work period”.</p>
            <label class="block"><input type="radio" x-model="decision" value="exclude"> Keep and exclude from hours</label>
            <label class="block"><input type="radio" x-model="decision" value="count"> Keep and still count hours</label>
        </div>
        <div class="flex justify-end gap-4">
            <button @click="$refs.confirm.close()">Cancel</button>
            <button :disabled="busy" class="rounded-lg bg-blue-950 px-4 py-2 text-white" @click="submit($refs.change,true)">Yes, Save</button>
        </div>
    </dialog>
</div>
