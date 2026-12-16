@props(['summary'=>'Update this account.','removal'=>'This will delete the time entry.'])
<dialog x-ref="confirmation" aria-label="Confirm change" class="w-[92%] max-w-sm rounded-2xl p-6 shadow-xl backdrop:bg-slate-950/50">
    <p class="text-lg font-semibold text-blue-950">Are you sure you want to save these changes?</p>
    <p class="mt-2" x-show="!deleting">{{ $summary }}</p>
    <p x-show="deleting" class="mt-2 text-sm font-semibold text-rose-700">{{ $removal }}</p>
    <div class="mt-6 flex justify-end gap-3">
        <button type="button" autofocus class="px-3" @click="$refs.confirmation.close()">Cancel</button>
        <button type="button" class="rounded-lg px-4 py-2 font-semibold text-white disabled:opacity-50"
            :class="deleting ? 'bg-rose-700' : 'bg-blue-950'" :disabled="busy"
            @click="busy = true; (deleting ? $refs.remove : $refs.entry).submit()">Yes, Save</button>
    </div>
</dialog>
