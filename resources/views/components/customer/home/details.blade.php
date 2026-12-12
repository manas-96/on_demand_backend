@use('App\Enums\ServiceRequestStatus')
@php
    // Sample booking for illustration; stage names are the backend's real status labels.
    $stages = [ServiceRequestStatus::Submitted, ServiceRequestStatus::Assigned, ServiceRequestStatus::InProgress, ServiceRequestStatus::Completed];
@endphp
{{-- Why Grab A Hand: clear next steps, with a sample booking tracker. --}}
<section id="why-grab-a-hand" class="scroll-mt-24 bg-mist py-20">
    <div class="wrap grid items-center gap-12 lg:grid-cols-2">
        <div class="flex flex-col gap-6">
            <span class="text-xs font-bold uppercase tracking-[.14em] text-cta">You're in the loop</span>
            <h2 class="text-[clamp(30px,3.6vw,44px)] font-extrabold leading-[1.1] tracking-[-0.03em]">The details matter. <span class="text-cta">We keep them clear.</span></h2>
            <p class="max-w-[520px] text-base leading-relaxed text-body">Home repairs can be stressful. The experience shouldn't be. From requesting help to reviewing costs, every step has a clear next action.</p>
            <ul class="flex flex-col gap-4">
                @foreach ([
                    ['clipboard', 'Know what happens next', 'Simple job stages and clear instructions.'],
                    ['shield-check', 'Review costs before the work', 'Approve an itemised quote after inspection.'],
                    ['chat', 'Keep everything together', 'Job details, updates and support in one place.'],
                ] as [$icon, $heading, $text])
                    <li class="flex items-start gap-3.5">
                        <span class="grid size-10 flex-none place-items-center rounded-xl border border-line bg-white text-cta"><x-customer.icon :name="$icon" :size="18" /></span>
                        <span class="flex flex-col gap-0.5"><span class="font-bold">{{ $heading }}</span><span class="text-sm text-muted">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>

        <figure aria-label="Example booking" class="flex flex-col gap-5 rounded-[24px] border border-line bg-white p-6 shadow-[0_24px_50px_rgba(15,23,42,.08)] sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-bold uppercase tracking-[.12em] text-muted">Booking tracking</span>
                    <span class="text-xl font-extrabold">Kitchen tap repair</span>
                    <span class="text-xs text-muted">Request #GAH-2048</span>
                </div>
                <x-customer.status-pill tone="blue" :label="ServiceRequestStatus::InProgress->label()" />
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-line p-3.5">
                <x-customer.avatar initials="JR" tone="blue" />
                <div class="flex flex-1 flex-col"><span class="font-bold">Jamie R.</span><span class="text-xs text-muted">Your technician</span></div>
            </div>
            <div class="flex flex-col gap-2">
                <div class="grid grid-cols-4 gap-1.5">
                    @foreach ($stages as $i => $stage)
                        <span @class(['h-1.5 rounded-full', 'bg-emerald-500' => $i < 3, 'bg-line' => $i >= 3])></span>
                    @endforeach
                </div>
                <div class="grid grid-cols-4 gap-1.5 text-[11px] text-muted">
                    @foreach ($stages as $stage)
                        <span>{{ $stage->label() }}</span>
                    @endforeach
                </div>
            </div>
            <div class="flex items-center justify-between gap-3 rounded-2xl bg-canvas p-4">
                <div class="flex flex-col"><span class="text-xs text-muted">Quotation</span><span class="font-bold">Approved before work began</span></div>
                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-white px-2.5 py-1 text-xs font-bold text-emerald-700"><x-customer.icon name="check" :size="13" class="[stroke-width:3]" />Itemised</span>
            </div>
            <figcaption class="text-center text-xs text-subtle">Example booking for illustration</figcaption>
        </figure>
    </div>
</section>
