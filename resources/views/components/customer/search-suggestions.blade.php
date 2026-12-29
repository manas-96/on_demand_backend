{{-- Live results under a search field; the form around it uses x-data="serviceSearch(...)". --}}
<div x-show="open" x-cloak class="absolute inset-x-0 top-full z-30 mt-2 max-h-80 overflow-y-auto rounded-xl border border-line bg-white py-1.5 text-left shadow-[0_18px_40px_rgba(15,23,42,.14)]">
    <ul id="service-suggestions" role="listbox" aria-label="Matching services" x-show="suggestions.length">
        <template x-for="(suggestion, index) in suggestions" :key="suggestion.href">
            <li role="option" :id="'service-suggestion-' + index" :aria-selected="active === index">
                <a :href="suggestion.href" tabindex="-1" @mouseenter="active = index" :class="active === index && 'bg-brand-tint'"
                   class="flex min-h-12 items-center justify-between gap-4 px-4 py-2 text-ink">
                    <span class="min-w-0 truncate text-[15px] font-semibold" x-text="suggestion.name"></span>
                    <span class="max-w-[45%] flex-none truncate text-[13px] text-muted" x-text="suggestion.detail"></span>
                </a>
            </li>
        </template>
    </ul>
    <p role="status" x-show="!suggestions.length" class="px-4 py-3 text-sm text-body">No services found for “<span x-text="searched"></span>”. Try another word.</p>
</div>
