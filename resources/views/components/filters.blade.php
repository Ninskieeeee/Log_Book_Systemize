<div x-data class="filters">
    <x-button variant="secondary" class="w-full sm:hidden" @click="$refs.filters.showModal()" aria-haspopup="dialog">Filters</x-button>
    <dialog x-ref="filters" aria-label="Filters" class="filter-panel" x-init="
        const media = matchMedia('(min-width: 640px)');
        const sync = () => { $el.close(); if (media.matches) $el.show() };
        sync(); media.addEventListener('change',sync)
    ">
        <div class="mb-3 flex items-center justify-between sm:hidden">
            <h2>Filters</h2>
            <button class="grid w-11 place-items-center" @click="$refs.filters.close()" aria-label="Close filters"><x-icon name="close"/></button>
        </div>
        {{ $slot }}
    </dialog>
</div>
