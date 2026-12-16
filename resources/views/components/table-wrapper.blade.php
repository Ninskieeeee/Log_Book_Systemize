@props(['label'])
<div {{ $attributes->class('table-shell overflow-auto rounded-card border border-gray-200 bg-white') }} tabindex="0" role="region" aria-label="{{ $label }}">{{ $slot }}</div>
