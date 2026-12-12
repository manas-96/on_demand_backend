@props(['value' => '', 'compact' => false])
{{-- Home page search: filters categories and services in place (GET /?q=), like the app's search bar. --}}
<form method="GET" action="{{ route('customer.home') }}" role="search"
      @class([
          'flex flex-wrap gap-2 sm:flex-nowrap rounded-[18px] border border-line bg-white p-2',
          'shadow-[0_1px_2px_rgba(15,23,42,.04),0_12px_32px_rgba(15,23,42,.08)]' => ! $compact,
      ])>
    <label class="flex min-h-[54px] min-w-0 flex-[1_1_240px] items-center gap-2.5 rounded-xl bg-canvas px-3.5 text-muted focus-within:outline-2 focus-within:outline-brand">
        <x-customer.icon name="search" />
        <input type="search" name="q" value="{{ $value }}" maxlength="100" aria-label="Search services" placeholder="Search for a service, e.g. plumbing or cleaning"
               class="w-full min-w-0 bg-transparent text-[15px] text-ink outline-none">
    </label>
    <button type="submit" class="btn-cta min-h-[54px] flex-[1_0_auto] px-[26px] text-base sm:flex-none">Search</button>
</form>
