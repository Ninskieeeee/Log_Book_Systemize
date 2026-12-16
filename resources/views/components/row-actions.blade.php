@props(['label'])
<div class="row-actions" x-data="{actions:false}" @keydown.escape="actions=false" @click.outside="actions=false">
    <button type="button" class="grid w-11 place-items-center rounded-control border sm:hidden" :aria-expanded="actions" aria-label="{{ $label }}" @click="actions=!actions"><x-icon name="more"/></button>
    <div class="action-list" :class="actions && 'shown'">{{ $slot }}</div>
</div>
