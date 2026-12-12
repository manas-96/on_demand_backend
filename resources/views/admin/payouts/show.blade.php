@extends('layouts.admin')

@section('title', 'Payout #'.$payout->id)

@php
    $provider = $payout->payee;
    $input = 'w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400';
    $label = 'block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2';
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.payouts.index') }}" class="text-xs text-slate-400 hover:text-amber-400">&larr; Payouts</a>
            <h1 class="text-2xl font-bold text-white mt-1">Payout #{{ $payout->id }} · ${{ number_format((float) $payout->amount, 2) }}</h1>
            <p class="text-xs text-slate-400">
                {{ $payout->status->label() }} · requested {{ $payout->requested_at->inDisplayTimezone()->format('M d, Y g:i A') }}
                @if ($payout->processedBy) · handled by {{ $payout->processedBy->name }} on {{ $payout->processed_at->inDisplayTimezone()->format('M d, Y') }} @endif
            </p>
        </div>
        @if ($provider->providerProfile)
            <a href="{{ route('admin.providers.show', $provider->providerProfile->id) }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 text-slate-200 border border-slate-700 hover:border-amber-400">View provider</a>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">Send to</h2>
            <div class="text-sm text-white font-bold">{{ $provider->providerProfile?->company_name ?? $provider->name }}</div>
            <div class="text-xs text-slate-400">{{ $provider->name }} · {{ $provider->email }} @if ($provider->phone) · {{ $provider->phone }} @endif</div>
            <div class="p-4 rounded-xl bg-slate-950 border border-slate-800 text-sm space-y-1">
                <div class="font-bold text-white">{{ $payout->method->label() }}</div>
                @foreach ($payout->method->fields() as $field => $fieldLabel)
                    <div class="text-slate-400">{{ $fieldLabel }}: <span class="text-slate-100 font-mono select-all">{{ $payout->destination[$field] ?? '—' }}</span></div>
                @endforeach
            </div>
            <p class="text-[11px] text-slate-500">These are the details at the time of the request.</p>
        </div>

        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 space-y-4">
            @if ($payout->isOpen())
                <h2 class="text-sm font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">Mark as paid</h2>
                <form method="POST" action="{{ route('admin.payouts.paid', $payout) }}" class="space-y-3"
                      onsubmit="return confirm('Mark ${{ number_format((float) $payout->amount, 2) }} as sent?')">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="paid_on" class="{{ $label }}">Sent on *</label>
                            <input type="date" id="paid_on" name="paid_on" value="{{ old('paid_on', now()->inDisplayTimezone()->toDateString()) }}" max="{{ now()->inDisplayTimezone()->toDateString() }}" required class="{{ $input }}">
                        </div>
                        <div>
                            <label for="reference" class="{{ $label }}">Reference *</label>
                            <input type="text" id="reference" name="reference" value="{{ old('reference') }}" required maxlength="120" placeholder="Transfer / transaction ID" class="{{ $input }}">
                        </div>
                    </div>
                    <div>
                        <label for="note" class="{{ $label }}">Note</label>
                        <textarea id="note" name="note" rows="2" maxlength="1000" class="{{ $input }}">{{ old('note') }}</textarea>
                    </div>
                    @if ($errors->hasAny(['paid_on', 'reference', 'note']))
                        <div class="text-xs text-rose-400">{{ $errors->first() }}</div>
                    @endif
                    <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-bold bg-emerald-500 text-slate-950 hover:brightness-110">Mark as paid</button>
                </form>

                <details class="pt-2 border-t border-slate-800" @if ($errors->has('rejection_reason')) open @endif>
                    <summary class="cursor-pointer text-sm font-semibold text-rose-400">Can't send it? Reject</summary>
                    <form method="POST" action="{{ route('admin.payouts.reject', $payout) }}" class="space-y-3 mt-3">
                        @csrf
                        <textarea name="rejection_reason" rows="2" required maxlength="500" placeholder="e.g. The bank returned the transfer: account number is wrong." class="{{ $input }}">{{ old('rejection_reason') }}</textarea>
                        @error('rejection_reason') <div class="text-xs text-rose-400">{{ $message }}</div> @enderror
                        <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">Reject and return to balance</button>
                    </form>
                </details>
            @else
                <h2 class="text-sm font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">{{ $payout->status->label() }}</h2>
                @if ($payout->paid_on)
                    <div class="text-sm text-slate-300">Sent on {{ $payout->paid_on->format('M d, Y') }} · Ref <span class="font-mono">{{ $payout->reference }}</span></div>
                @endif
                @if ($payout->note) <div class="text-sm text-slate-400">{{ $payout->note }}</div> @endif
                @if ($payout->rejection_reason) <div class="text-sm text-rose-400">Rejected: {{ $payout->rejection_reason }}</div> @endif
            @endif
        </div>
    </div>

    <div class="rounded-2xl bg-slate-900 border border-slate-800 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-800 text-sm font-bold text-white">What this payout covers</div>
        <table class="w-full text-left text-sm text-slate-300">
            <tbody class="divide-y divide-slate-800">
                @forelse ($payout->entries as $entry)
                    <tr>
                        <td class="px-6 py-3 text-xs text-slate-400">{{ $entry->created_at->inDisplayTimezone()->format('M d, Y') }}</td>
                        <td class="px-6 py-3"><span class="text-[10px] font-bold uppercase text-slate-500 mr-1">{{ $entry->type->label() }}</span>{{ $entry->description }}</td>
                        <td class="px-6 py-3 text-right font-bold {{ $entry->amount < 0 ? 'text-rose-400' : 'text-white' }}">{{ $entry->amount < 0 ? '−' : '' }}${{ number_format(abs((float) $entry->amount), 2) }}</td>
                    </tr>
                @empty
                    <tr><td class="px-6 py-6 text-center text-slate-500">{{ $payout->status === \App\Enums\PayoutStatus::Rejected ? 'Rejected: the entries went back to the provider\'s balance.' : 'No entries.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
