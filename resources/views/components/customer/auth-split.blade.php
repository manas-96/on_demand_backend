@props(['title', 'headline'])
{{-- Split sign-in layout: blue brand panel + form column. Slot "points" fills the panel list. --}}
<x-customer.layout :title="$title" :header="false" body-class="bg-white">
    <div class="flex min-h-screen flex-wrap">
        <aside class="dot-grid flex flex-[1_1_440px] flex-col justify-between gap-12 p-[clamp(28px,5vw,56px)] text-white">
            <x-customer.logo inverse class="self-start" />
            <div class="flex max-w-[460px] flex-col gap-6">
                <h2 class="text-[clamp(32px,4vw,48px)] font-extrabold leading-[1.08] tracking-[-0.03em]">{{ $headline }}</h2>
                {{ $points }}
            </div>
            <p class="text-sm text-indigo-100">Are you a service provider? <a href="{{ route('login') }}" class="font-bold text-white underline">Go to the provider panel</a></p>
        </aside>
        <main class="flex flex-[1_1_480px] items-center justify-center px-[clamp(16px,4vw,32px)] py-[clamp(32px,6vw,72px)]">
            {{ $slot }}
        </main>
    </div>
</x-customer.layout>
