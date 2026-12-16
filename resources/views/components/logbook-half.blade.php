@props(['half','record','day','person','own'])
@php
    $status = $record?->{$half.'_status'} ?? 'present';
    $id = 'reason-'.$day.'-'.$person->id.'-'.$half;
@endphp
@foreach(['in','out'] as $part)
    <td class="w-28" x-data>
        @if($part==='in' && $record && ($status!=='present' || $record->{$half.'_in'}))
            <x-badge class="cell-badge" :tone="match($status){'present'=>'success','absent'=>'danger',default=>'warning'}">{{ ucfirst($status) }}</x-badge>
        @endif
        @if($status === 'present')
            @php($time = $record?->{$half.'_'.$part})
            {{ $time ? date($half === 'pm' && (int) $time < 12 ? 'g:i A' : 'g:i', strtotime($time)) : '' }}
        @else
            <button type="button" class="w-full py-2 font-bold text-rose-700 hover:bg-rose-50"
                aria-label="Read {{ $person->name }} {{ strtoupper($half) }} reason for {{ $day }}"
                aria-haspopup="dialog" aria-controls="{{ $id }}" @click="document.getElementById('{{ $id }}').showModal()">–</button>
            @if($loop->first)
                <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
                    class="w-[94%] max-w-lg rounded-2xl p-6 text-left font-sans text-sm text-slate-800 shadow-xl backdrop:bg-blue-950/50">
                    <h2 id="{{ $id }}-title" class="text-xl font-bold text-blue-950">{{ $person->name }}</h2>
                    <p class="mt-1 font-semibold text-rose-700">{{ $day }} · {{ strtoupper($half) }} · {{ ucfirst($status) }}</p>
                    <p class="my-5 max-h-[50vh] overflow-auto whitespace-pre-wrap break-words leading-relaxed">{{ $record->{$half.'_reason'} }}</p>
                    <div class="flex justify-end gap-4">
                        <button type="button" autofocus @click="$el.closest('dialog').close()">Close</button>
                        @if($own)
                            <button type="button" class="rounded-lg bg-blue-950 px-4 py-2 text-white"
                                @click="$el.closest('dialog').close(); document.getElementById('editor-{{ $day }}').showModal()">Edit</button>
                        @endif
                    </div>
                </dialog>
            @endif
        @endif
    </td>
@endforeach
