<details data-export-dates data-start="{{ $min }}" data-end="{{ $max }}" data-today="{{ today()->toDateString() }}" class="mb-5 rounded-xl border border-slate-200 bg-white p-4 text-sm text-blue-950 shadow-sm" @if(old('format')) open @endif>
    <summary class="cursor-pointer font-semibold"><x-icon name="book" /><span>Download logbook<small class="block font-normal text-slate-600">Export records as Word, PDF or Excel</small></span><x-icon name="next" class="ml-auto"/></summary>
    <form method="post" action="{{ route('logbook.export') }}" class="mt-4 space-y-4"
        x-data="{scope: @js(is_string(old('scope')) ? old('scope') : 'all')}">
        @csrf
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach(['from'=>$min,'to'=>min(today()->toDateString(),$max??'9999-12-31')] as $field=>$limit)
                <label class="min-w-0">{{ ucfirst($field) }}
                    <input type="date" name="{{ $field }}" required min="{{ $min }}" max="{{ $max }}" value="{{ old($field,$limit) }}"
                        class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
                </label>
            @endforeach
            @isset($selectedAccount)
                <input type="hidden" name="scope" value="selected">
                <input type="hidden" name="user_id" value="{{ $selectedAccount->id }}">
                <p class="col-span-2 self-end">Records for {{ $selectedAccount->name }}</p>
            @else
            <label class="col-span-2 lg:col-span-1">Scope
                <select name="scope" x-model="scope" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    <option value="all">Whole logbook (all users)</option>
                    @if($exportUsers)
                        <option value="selected">Selected user</option>
                    @else
                        <option value="mine">My records only</option>
                    @endif
                </select>
            </label>
            @if($exportUsers)
                <label x-show="scope === 'selected'" class="col-span-2 lg:col-span-1">User
                    <select name="user_id" required :disabled="scope !== 'selected'" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Choose a user</option>
                        @foreach($exportUsers as $account)
                            <option data-start="{{ $periods->effectiveStart($account) }}" data-end="{{ $periods->effectiveEnd($account) }}" value="{{ $account->id }}" @selected(old('user_id') == $account->id)>{{ $account->name }} ({{ $account->email }})</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @endisset
        </div>
        <label class="flex items-center gap-2">
            <input type="hidden" name="reasons" value="0">
            <input type="checkbox" name="reasons" value="1" @checked(old('reasons',true)) class="rounded border-slate-300">
            Include Leave / Excuse Reasons
        </label>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="history" value="1" @checked(old('history')) class="rounded border-slate-300">
            Also include all records marked Outside work period
        </label>
        <p class="text-black">Preview your selected records in a new tab or download a file directly.</p>
        <div class="grid gap-4 text-black md:grid-cols-3">
            @foreach(['docx'=>['Word (.docx)','Editable A4 document'], 'pdf'=>['PDF','Print-ready A4 pages'], 'xlsx'=>['Excel (.xlsx)','Workbook with separate sheets']] as $format=>[$label,$hint])
                <div class="border-t border-black pt-3">
                    <strong>{{ $label }}</strong>
                    <p class="mb-3 mt-1">{{ $hint }}</p>
                    <div class="flex flex-wrap gap-2">
                        <button name="preview" value="{{ $format }}" formtarget="_blank" aria-label="Preview {{ $label }} in a new tab" class="border border-black px-3 py-2 hover:underline">Preview</button>
                        <button name="format" value="{{ $format }}" class="border border-black bg-black px-3 py-2 font-semibold text-white hover:underline">Download {{ $label }}</button>
                    </div>
                </div>
            @endforeach
        </div>
    </form>
</details>
