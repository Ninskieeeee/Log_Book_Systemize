@php
    [$method,$endpoint,$button] = match($mode) {
        'weekdays'=>['PUT','weekdays','Save weekdays'],
        'delete'=>['DELETE','destroy','Delete'],
        'edit'=>['PATCH','update','Edit'],
        default=>['POST','store','Add adjustment']
    };
    $editing = in_array($mode,['edit','create']);
@endphp
<div @if($mode==="create") data-adjustment @endif x-data="calendarChange" class="text-sm">
    @if($editing)
        <button class="rounded-lg bg-blue-950 px-4 py-2 text-white" @click="$refs.editor.showModal()">{{ $button }}</button>
        <dialog x-ref="editor" aria-label="{{ $button }}" class="w-[94%] max-w-lg rounded-xl p-5 text-blue-950 backdrop:bg-blue-950/50">
    @endif
    <form x-ref="change" class="calendar-form {{ $mode==='weekdays' ? 'rounded-xl bg-white p-5 shadow-sm' : '' }}"
        action="{{ route('calendar.'.$endpoint,$item ? [$item] : []) }}" method="post" @submit.prevent="submit($el)">
        @csrf
        @method($method)
        @if($mode==='weekdays')
            <h2 class="font-bold">Default non-working weekdays</h2>
            <div class="weekday-options my-4 flex flex-wrap gap-2">
                @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                    <label><input type="checkbox" name="weekdays[]" value="{{ $loop->iteration }}" @checked(in_array($loop->iteration,$settings->weekdays))> {{ $day }}</label>
                @endforeach
            </div>
        @elseif($editing)
            <h2 class="text-xl font-bold">{{ $button }}</h2>
            <div class="my-4 grid gap-3">
                <label>Date<input type="date" name="date" value="{{ $item?->date }}" required></label>
                <label>Through (optional, inclusive)<input type="date" name="end_date"></label>
                <p class="text-xs text-slate-600">Red marks closed dates. Amber marks half-days. A range creates separate daily entries.</p>
                <label>Title<input name="title" required maxlength="255" value="{{ $item?->title }}"></label>
                @foreach(['type'=>['Type',$types],'applies_to'=>['Applies to',$parts]] as $field=>[$label,$choices])
                    <label>{{ $label }}<select name="{{ $field }}">
                        @foreach($choices as $key=>$title)<option value="{{ $key }}" @selected($item?->$field===$key)>{{ $title }}</option>@endforeach
                    </select></label>
                @endforeach
                <label>Description<textarea name="description" maxlength="10000">{{ $item?->description }}</textarea></label>
                <label><input type="checkbox" name="allow_voluntary_work" value="1" @checked($item?->allow_voluntary_work)> Allow voluntary work</label>
                <p>To open a default non-working day, select Special event and allow voluntary work.</p>
            </div>
            <footer class="dialog-footer"><button type="button" @click="$refs.editor.close()" class="mr-4">Cancel</button>
        @endif
        <button :disabled="busy" class="rounded-lg border px-4 py-2 font-semibold {{ $mode==='delete' ? 'text-rose-700' : '' }}">{{ $editing?'Save':$button }}</button>
        @if($editing)</footer>@endif
        <p role="alert" x-text="error" class="text-rose-700"></p>
    </form>
    <dialog x-ref="confirm" class="w-[94%] max-w-md space-y-4 rounded-xl p-6 text-blue-950 backdrop:bg-blue-950/50">
        <h2 class="text-xl font-bold">Are you sure?</h2>
        <p>{{ $button }} {{ $item?->title }} {{ $item?->date }}</p>
        <p x-text="summary"></p>
        <p x-text="error" class="text-rose-700"></p>
        <div x-show="affected" class="space-y-3 rounded-lg bg-amber-50 p-4">
            <p><strong x-text="affected"></strong> affected records will be flagged “Logged on non-working day”. No entries will be deleted.</p>
            <label class="block"><input type="radio" x-model="decision" value="exclude"> Keep and exclude from hours</label>
            <label class="block"><input type="radio" x-model="decision" value="count"> Keep and still count hours</label>
        </div>
        <div class="flex justify-end gap-4">
            <button @click="$refs.confirm.close()">Cancel</button>
            <button :disabled="busy || (affected > 0 && !decision)" @click="submit($refs.change,true)" class="rounded-lg bg-blue-950 px-4 py-2 text-white disabled:opacity-50">Confirm</button>
        </div>
    </dialog>
    @if($editing)</dialog>@endif
</div>
