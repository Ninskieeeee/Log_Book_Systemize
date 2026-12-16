<div x-data="passwordInput" class="relative mt-1 w-full" @blur.window="hide()" @pagehide.window="hide()"
    @visibilitychange.document="if (document.hidden) hide()" @pointerup.window="hide()" @pointercancel.window="hide()">
    <input type="password" :type="visible ? 'text' : 'password'"
        {{ $attributes->except(['type','value'])->merge(['class'=>'block min-h-11 w-full rounded-md border-gray-300 pr-14 shadow-sm focus:border-indigo-500 focus:ring-indigo-500']) }}>
    <button type="button" aria-label="Hold to show password" title="Hold to show password"
        aria-pressed="false" :aria-pressed="visible ? 'true' : 'false'"
        class="absolute inset-y-0 right-0 flex min-h-[44px] w-[44px] touch-none select-none items-center justify-center rounded-md text-slate-500 hover:text-blue-950 focus-visible:ring-2 focus-visible:ring-indigo-500"
        style="-webkit-touch-callout:none;-webkit-user-select:none"
        @contextmenu.prevent @selectstart.prevent @dragstart.prevent
        @pointerdown.prevent="if ($event.isPrimary && $event.button === 0) hold()"
        @pointermove="move($event)" @pointerup="hide()" @pointerleave="hide()" @pointercancel="hide()" @lostpointercapture="hide()"
        @keydown.space.prevent="if (!$event.repeat) hold()" @keydown.enter.prevent="if (!$event.repeat) hold()"
        @keyup.space.prevent="hide()" @keyup.enter.prevent="hide()" @blur="hide()">
        <svg class="pointer-events-none h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
            <path x-show="visible" style="display:none" d="M3 3l18 18"/>
        </svg>
    </button>
</div>
