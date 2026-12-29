@props(['value' => '', 'compact' => false])
{{-- Home page search: filters categories and services in place (GET /?q=), like the app's search bar, and suggests matches while typing. --}}
<form method="GET" action="{{ route('customer.home') }}" role="search"
      x-data="serviceSearch({{ Js::from(route('customer.search.suggestions')) }}, {{ Js::from($value) }})" @click.outside="open = false" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) open = false"
      @class([
          'flex flex-wrap gap-2 sm:flex-nowrap rounded-[18px] border border-line bg-white p-2',
          'shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_32px_rgba(15,23,42,.08)]' => ! $compact,
      ])>
    <div class="relative min-w-0 flex-[1_1_240px]">
    <label class="flex min-h-[54px] items-center gap-2.5 rounded-xl bg-canvas px-3.5 text-muted focus-within:outline-2 focus-within:outline-brand">
        <x-customer.icon name="search" />
        <input type="search" name="q" value="{{ $value }}" maxlength="100" aria-label="Search services" placeholder="Search for a service, e.g. plumbing or cleaning"
               x-model="query" @input="onInput()" @focus="reopen()" @keydown="onKeydown($event)"
               autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="service-suggestions" aria-expanded="false"
               x-bind:aria-expanded="open" x-bind:aria-activedescendant="active >= 0 ? 'service-suggestion-' + active : null"
               class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
    </label>
    <x-customer.search-suggestions />
    </div>
    <button type="submit" class="btn-cta min-h-[54px] flex-[1_0_auto] px-[26px] text-base sm:flex-none">Search</button>
</form>
