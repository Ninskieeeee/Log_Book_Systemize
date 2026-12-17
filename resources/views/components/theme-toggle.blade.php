<button
    type="button"
    x-data="{dark:document.documentElement.dataset.theme === 'dark'}"
    @click="dark=!dark; setLogbookTheme(dark ? 'dark' : 'light')"
    :aria-checked="dark"
    :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
    class="theme-toggle"
    :class="dark ? 'theme-toggle-dark' : 'theme-toggle-light'"
    role="switch"
>
    <span class="theme-toggle-label" x-text="dark ? 'Dark mode' : 'Light mode'"></span>
    <span class="theme-toggle-knob">
        <svg x-cloak x-show="!dark" aria-hidden="true" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
        </svg>
        <svg x-cloak x-show="dark" aria-hidden="true" viewBox="0 0 24 24">
            <path d="M20.2 15.1A8.5 8.5 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z"></path>
            <path d="m17 3 .5 1.5L19 5l-1.5.5L17 7l-.5-1.5L15 5l1.5-.5L17 3Z"></path>
        </svg>
    </span>
</button>
