@props(['title', 'active', 'section', 'customer'])
{{-- Signed-in account pages: header + account sidebar + main column. --}}
<x-customer.layout :title="$title" :active="$active" :customer="$customer">
    <div class="wrap flex flex-wrap items-start gap-7 pb-24 pt-9">
        <div class="min-w-0 max-w-full flex-[1_1_260px] max-md:order-last">
            <x-customer.account-nav :active="$section" :customer="$customer" />
        </div>
        <main {{ $attributes->class('flex min-w-0 flex-[999_1_600px] flex-col gap-5') }}>
            {{ $slot }}
        </main>
    </div>
</x-customer.layout>
