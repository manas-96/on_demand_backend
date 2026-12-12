@extends('layouts.provider')

@section('title', 'Job Offers')

@php
    $statusClass = [
        'sent' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
        'accepted' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
    ];
@endphp

@section('content')
<div class="space-y-6">
    <div class="bg-slate-900/60 p-6 rounded-2xl border border-slate-800/80 backdrop-blur-xl">
        <h2 class="text-xl font-bold text-white tracking-tight">Job Offers</h2>
        <p class="text-xs text-slate-400 mt-1">
            Companies offer you jobs for a fixed fee. The first pro to accept gets the job and it appears in your jobs in the technician app.
            The fee is added to your balance when the customer pays. If you are taken off a job after you arrive, you get the call-out fee.
        </p>
    </div>

    @unless ($canWorkJobs)
        <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-300">
            Turn on "I also do jobs" in your <a href="{{ route('provider.profile.show') }}" class="underline font-semibold">profile</a> to accept job offers.
        </div>
    @endunless

    <div class="space-y-4">
        @forelse ($offers as $offer)
            @php
                $job = $offer->serviceRequest;
                $status = $offer->displayStatus();
            @endphp
            <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-sm font-bold text-white">{{ $job?->service?->name ?? $job?->subCategory?->name ?? $job?->category?->name ?? 'Service job' }}</div>
                        <div class="text-xs text-slate-400">
                            {{ $offer->company->providerProfile?->company_name ?? $offer->company->name }} · {{ $offer->roleLabel() }} · {{ $job?->request_number }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-extrabold text-emerald-400">${{ number_format((float) $offer->fee, 2) }}</div>
                        @if ((float) $offer->callout_fee > 0)
                            <div class="text-[11px] text-slate-400">Call-out fee ${{ number_format((float) $offer->callout_fee, 2) }}</div>
                        @endif
                    </div>
                </div>
                <div class="text-xs text-slate-300">
                    {{ $job?->preferred_date?->format('D, M j, Y') }}
                    @if ($job?->preferred_start_time) · {{ \Illuminate\Support\Carbon::parse($job->preferred_start_time)->format('g:i A') }} @endif
                    @if ($offer->status === \App\Enums\PartnerOfferStatus::Accepted) · {{ $job?->address_line }} @endif
                </div>
                @if ($job?->description)
                    <p class="text-xs text-slate-400">{{ \Illuminate\Support\Str::limit($job->description, 240) }}</p>
                @endif
                @if ($offer->message)
                    <p class="text-xs text-slate-300 italic">“{{ $offer->message }}”</p>
                @endif
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-800">
                    <span class="px-2.5 py-1 rounded-lg border text-[11px] font-bold uppercase {{ $statusClass[$status] ?? 'bg-slate-800 text-slate-400 border-slate-700' }}">
                        {{ $offer->displayStatusLabel() }}
                        @if ($offer->isOpen()) · expires {{ $offer->expires_at->inDisplayTimezone()->format('M j, g:i A') }} @endif
                    </span>
                    @if ($offer->isOpen())
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('provider.job-offers.decline', $offer->id) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 text-slate-300 border border-slate-700 hover:border-rose-400">Decline</button>
                            </form>
                            <form method="POST" action="{{ route('provider.job-offers.accept', $offer->id) }}" onsubmit="return confirm('Accept this job? You will be assigned right away.')">
                                @csrf
                                <button type="submit" @disabled(! $canWorkJobs) class="px-4 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 disabled:opacity-40">Accept job</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-10 text-center text-sm text-slate-400">
                No job offers yet. Companies on Grab A Hand can offer you jobs that match your services.
            </div>
        @endforelse
    </div>

    {{ $offers->links() }}
</div>
@endsection
