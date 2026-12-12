@extends('layouts.admin')

@section('title', 'Provider Payouts')

@php
    $statusClass = [
        'requested' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
        'paid' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
        'rejected' => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
    ];
@endphp

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Provider Payouts</h1>
        <p class="text-xs text-slate-400">Send the money outside the app (bank transfer, PayPal or Zelle), then mark the request paid with its reference.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="rounded-2xl bg-slate-900 border border-amber-500/30 p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Waiting to be sent</div>
            <div class="text-2xl font-extrabold text-white mt-1">${{ number_format($totals['requested'], 2) }}</div>
        </div>
        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Paid out this month</div>
            <div class="text-2xl font-extrabold text-white mt-1">${{ number_format($totals['paid_this_month'], 2) }}</div>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach (['requested' => 'Requested', 'paid' => 'Paid', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
            <a href="{{ route('admin.payouts.index', ['status' => $key]) }}"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $status === $key ? 'bg-amber-400 text-slate-950 border-amber-400' : 'bg-slate-950 text-slate-400 border-slate-800 hover:text-slate-200' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="rounded-2xl bg-slate-900 border border-slate-800 overflow-hidden">
        <table class="w-full text-left text-sm text-slate-300">
            <thead class="bg-slate-950 text-xs uppercase font-semibold text-slate-400 border-b border-slate-800">
                <tr>
                    <th class="px-6 py-4">Payout</th>
                    <th class="px-6 py-4">Provider</th>
                    <th class="px-6 py-4">Method</th>
                    <th class="px-6 py-4">Requested</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($payouts as $payout)
                    <tr class="hover:bg-slate-800/40">
                        <td class="px-6 py-4 font-bold text-white"><a href="{{ route('admin.payouts.show', $payout) }}" class="hover:text-amber-400">#{{ $payout->id }}</a></td>
                        <td class="px-6 py-4 text-xs">
                            <div class="text-slate-200">{{ $payout->payee->providerProfile?->company_name ?? $payout->payee->name }}</div>
                            <div class="text-slate-500">{{ $payout->payee->email }}</div>
                        </td>
                        <td class="px-6 py-4 text-xs">{{ $payout->method->label() }}</td>
                        <td class="px-6 py-4 text-xs text-slate-400">{{ $payout->requested_at->inDisplayTimezone()->format('M d, Y g:i A') }}</td>
                        <td class="px-6 py-4"><span class="px-2.5 py-1 rounded-md text-[11px] font-bold border {{ $statusClass[$payout->status->value] }}">{{ $payout->status->label() }}</span></td>
                        <td class="px-6 py-4 text-right font-bold text-white">${{ number_format((float) $payout->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">No payouts here.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-800">{{ $payouts->links() }}</div>
    </div>
</div>
@endsection
