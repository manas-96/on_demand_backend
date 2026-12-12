@props(['title'])
{{-- Centered single-card layout for code entry and password reset. --}}
<x-customer.layout :title="$title" :header="false">
    <div class="flex min-h-screen flex-col items-center gap-10 px-[clamp(16px,4vw,32px)] py-12">
        <x-customer.logo />
        <main {{ $attributes->class('flex w-full max-w-[480px] flex-col gap-6 rounded-3xl border border-line bg-white p-[clamp(24px,5vw,44px)] shadow-[0_20px_48px_rgba(15,23,42,.06)]') }}>
            @if (session('status'))
                <p role="status" class="rounded-xl bg-green-50 p-3.5 text-sm font-semibold text-green-800">{{ session('status') }}</p>
            @endif
            {{ $slot }}
        </main>
    </div>
</x-customer.layout>
