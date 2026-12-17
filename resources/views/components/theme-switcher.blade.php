<div x-data class="theme-switcher" role="group" aria-label="Color theme">
    @foreach(['light'=>'Light','dark'=>'Dark','system'=>'System'] as $value=>$label)
        <button type="button" @click="setLogbookTheme('{{ $value }}')" :aria-pressed="$store.appearance.mode==='{{ $value }}'">{{ $label }}</button>
    @endforeach
</div>
