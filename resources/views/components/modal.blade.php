@props(['name'=>null,'show'=>false,'focusable'=>true,'maxWidth'=>'2xl'])
<dialog {{ $attributes->class('w-full max-w-lg p-5') }}
    @if($name)
    x-data x-init="if (@js($show)) $el.showModal()"
    @open-modal.window="if ($event.detail === @js($name)) $el.showModal()"
    @close-modal.window="if ($event.detail === @js($name)) $el.close()"
    @close.stop="$el.close()"
    @endif>
    {{ $slot }}
</dialog>
