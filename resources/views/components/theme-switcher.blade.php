<div x-data="{theme:localStorage.getItem('logbook-theme') || 'system'}" class="theme-switcher" role="group" aria-label="Color theme">
    @foreach(['light'=>'Light','dark'=>'Dark','system'=>'System'] as $value=>$label)
        <button type="button" @click="theme='{{ $value }}'; setLogbookTheme(theme)" :aria-pressed="theme==='{{ $value }}'">{{ $label }}</button>
    @endforeach
</div>
