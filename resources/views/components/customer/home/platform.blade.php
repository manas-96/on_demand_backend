{{-- One platform for customers, providers and technicians. --}}
<section id="for-professionals" class="scroll-mt-24 bg-white py-20">
    <div class="wrap flex flex-col gap-10">
        <x-customer.home.heading eyebrow="A connected platform" title="One platform. A simpler experience for everyone." text="Clear views for customers, service providers, and technicians." center />
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ([
                ['user', 'bg-blue-50 text-blue-600', 'Customers', 'Book services, review quotes, track work and manage payments.', 'View your bookings', route('customer.bookings.index')],
                ['building', 'bg-emerald-50 text-emerald-600', 'Service providers', 'Manage requests, send quotes, assign technicians and run your operations.', 'Become a provider', route('register.provider')],
                ['handyman', 'bg-rose-50 text-rose-500', 'Technicians', "See today's jobs, follow checklists and report progress from the field with the technician app.", null, null],
            ] as [$icon, $tone, $heading, $text, $cta, $href])
                <div class="flex flex-col gap-4 rounded-[20px] border border-line p-7">
                    <span class="grid size-12 place-items-center rounded-[14px] {{ $tone }}"><x-customer.icon :name="$icon" :size="22" /></span>
                    <h3 class="text-xl font-bold">{{ $heading }}</h3>
                    <p class="text-sm leading-relaxed text-body">{{ $text }}</p>
                    @if ($href)
                        <a href="{{ $href }}" class="link mt-auto inline-flex min-h-11 items-center gap-1.5 text-sm font-bold">{{ $cta }}<x-customer.icon name="arrow-right" :size="16" /></a>
                    @else
                        <span class="mt-auto inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-muted"><x-customer.icon name="phone" :size="16" />Mobile app for technicians</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
