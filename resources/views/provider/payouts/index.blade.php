@extends('layouts.provider')

@section('title', 'Payouts')

@php
    $money = fn ($value) => ($value < 0 ? '−$' : '$').number_format(abs((float) $value), 2);
    $statusClass = [
        'requested' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
        'paid' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
        'rejected' => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
    ];
    $inputClass = 'w-full bg-slate-950 border border-slate-800 text-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-amber-400 transition';
    $labelClass = 'block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2';
    $selectedMethod = old('method', $payoutDetails['method'] ?? 'bank_account');
@endphp

@section('content')
<div class="space-y-6">
    <div class="bg-slate-900/60 p-6 rounded-2xl border border-slate-800/80 backdrop-blur-xl">
        <h2 class="text-xl font-bold text-white tracking-tight">Payouts</h2>
        <p class="text-xs text-slate-400 mt-1">
            Customers pay Grab A Hand. Each paid job is added to your balance and becomes available {{ $holdDays }} days later.
            Request your available balance and we send it to your payout account.
        </p>
    </div>

    <!-- Balance -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pending</div>
            <div class="text-2xl font-extrabold text-white mt-1">{{ $money($balance['pending']) }}</div>
            <div class="text-[10px] text-slate-500">
                @if ($balance['next_release_at'])
                    Next release {{ $balance['next_release_at']->inDisplayTimezone()->format('M j') }}
                @else
                    Held {{ $holdDays }} days after each job
                @endif
            </div>
        </div>
        <div class="bg-slate-900/60 border border-emerald-500/30 rounded-2xl p-5">
            <div class="text-[11px] font-bold text-emerald-400 uppercase tracking-wider">Available</div>
            <div class="text-2xl font-extrabold text-emerald-400 mt-1">{{ $money($balance['available']) }}</div>
            <div class="text-[10px] text-slate-500">Ready to request</div>
        </div>
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Requested</div>
            <div class="text-2xl font-extrabold text-amber-400 mt-1">{{ $money($balance['requested']) }}</div>
            <div class="text-[10px] text-slate-500">Waiting to be sent</div>
        </div>
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5">
            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Paid to date</div>
            <div class="text-2xl font-extrabold text-white mt-1">{{ $money($balance['paid']) }}</div>
            <div class="text-[10px] text-slate-500">Sent to you</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Request payout -->
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">Request a payout</h3>
            <p class="text-sm text-slate-300">
                We send your whole available balance (minimum {{ $money($balance['minimum']) }}) to your payout account, usually within a few business days.
            </p>
            @if ($balance['can_request'])
                <form method="POST" action="{{ route('provider.payouts.store') }}"
                      onsubmit="return confirm('Request a payout of {{ $money($balance['available']) }}?')">
                    @csrf
                    <button type="submit" class="w-full px-6 py-3 rounded-xl text-sm font-bold bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 shadow-lg shadow-amber-500/20 hover:brightness-110 transition">
                        Request {{ $money($balance['available']) }}
                    </button>
                </form>
            @else
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-400">{{ $balance['blocked_reason'] }}</div>
            @endif
        </div>

        <!-- Payout details -->
        <div class="lg:col-span-2 bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">Payout account</h3>

            @if ($payoutDetails)
                <div class="p-4 rounded-xl bg-slate-950 border border-slate-800 text-sm space-y-1">
                    <div class="font-bold text-white">{{ $payoutDetails['method_label'] }}</div>
                    @foreach ($payoutDetails['details'] as $label => $value)
                        <div class="text-slate-400">{{ $label }}: <span class="text-slate-200">{{ $value }}</span></div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500">Changing these pauses payout requests for {{ \App\Services\Provider\ProviderPayouts::DETAILS_HOLD_HOURS }} hours and we email you, to protect your money.</p>
            @else
                <p class="text-sm text-slate-300">Add where we should send your money.</p>
            @endif

            <details @if (! $payoutDetails || $errors->hasAny(['method', 'details.*'])) open @endif class="group">
                <summary class="cursor-pointer text-sm font-semibold text-amber-400">{{ $payoutDetails ? 'Change payout account' : 'Add payout account' }}</summary>
                <form method="POST" action="{{ route('provider.payouts.details') }}" class="mt-4 space-y-4" id="payout-details-form">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="method" class="{{ $labelClass }}">Method</label>
                        <select id="method" name="method" class="{{ $inputClass }}">
                            @foreach (\App\Enums\PayoutMethod::cases() as $method)
                                <option value="{{ $method->value }}" @selected($selectedMethod === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach (\App\Enums\PayoutMethod::cases() as $method)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4" data-payout-method="{{ $method->value }}">
                            @foreach ($method->fields() as $field => $label)
                                <div>
                                    <label for="{{ $method->value }}_{{ $field }}" class="{{ $labelClass }}">{{ $label }} *</label>
                                    <input type="text" id="{{ $method->value }}_{{ $field }}" name="details[{{ $field }}]"
                                           value="{{ $selectedMethod === $method->value ? old('details.'.$field) : '' }}"
                                           autocomplete="off" class="{{ $inputClass }}">
                                    @error('details.'.$field)
                                        @if ($selectedMethod === $method->value)
                                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                                        @endif
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-bold bg-slate-800 text-white border border-slate-700 hover:border-amber-400 transition">
                        Save payout account
                    </button>
                </form>
            </details>
        </div>
    </div>

    <!-- Payout requests -->
    <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 space-y-4">
        <h3 class="text-sm font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">Payout requests</h3>
        @forelse ($payoutRequests as $payout)
            <div class="flex flex-wrap items-center justify-between gap-3 py-3 border-b border-slate-800/60 last:border-0">
                <div>
                    <div class="text-sm font-bold text-white">Payout #{{ $payout->id }} · {{ $money($payout->amount) }}</div>
                    <div class="text-xs text-slate-400">
                        Requested {{ $payout->requested_at->inDisplayTimezone()->format('M j, Y') }} · {{ $payout->method->label() }}
                        @if ($payout->paid_on) · Sent {{ $payout->paid_on->format('M j, Y') }} @endif
                        @if ($payout->reference) · Ref {{ $payout->reference }} @endif
                    </div>
                    @if ($payout->rejection_reason)
                        <div class="text-xs text-rose-400 mt-1">Not sent: {{ $payout->rejection_reason }}</div>
                    @endif
                </div>
                <span class="px-2.5 py-1 rounded-lg border text-[11px] font-bold uppercase {{ $statusClass[$payout->status->value] }}">{{ $payout->status->label() }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">No payout requests yet.</p>
        @endforelse
        {{ $payoutRequests->links() }}
    </div>

    <!-- Money history -->
    <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6 space-y-4">
        <h3 class="text-sm font-bold uppercase tracking-wider text-amber-400 border-b border-slate-800 pb-2">Money history</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
                        <th class="py-2 pr-4">Date</th>
                        <th class="py-2 pr-4">Description</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr class="border-t border-slate-800/60">
                            <td class="py-3 pr-4 text-slate-400 whitespace-nowrap">{{ $entry->created_at->inDisplayTimezone()->format('M j, Y') }}</td>
                            <td class="py-3 pr-4 text-slate-200">
                                <span class="text-[10px] font-bold uppercase text-slate-500 mr-1">{{ $entry->type->label() }}</span>
                                {{ $entry->description }}
                            </td>
                            <td class="py-3 pr-4 text-xs whitespace-nowrap">
                                @if ($entry->payout)
                                    <span class="{{ $entry->payout->status->value === 'paid' ? 'text-emerald-400' : 'text-amber-400' }}">
                                        {{ $entry->payout->status === \App\Enums\PayoutStatus::Paid ? 'Paid out' : 'Requested' }} · #{{ $entry->payout_id }}
                                    </span>
                                @elseif ($entry->isPending())
                                    <span class="text-slate-400">Pending until {{ $entry->available_at->inDisplayTimezone()->format('M j') }}</span>
                                @else
                                    <span class="text-emerald-400">Available</span>
                                @endif
                            </td>
                            <td class="py-3 text-right font-bold whitespace-nowrap {{ $entry->amount < 0 ? 'text-rose-400' : 'text-white' }}">{{ $money($entry->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-500">No money movements yet. Paid jobs appear here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->links() }}
    </div>
</div>

<script>
    // Show only the chosen method's fields; hidden ones are disabled so they are not sent.
    (() => {
        const form = document.getElementById('payout-details-form');
        const select = form.querySelector('select[name="method"]');
        const apply = () => form.querySelectorAll('[data-payout-method]').forEach((group) => {
            const active = group.dataset.payoutMethod === select.value;
            group.hidden = !active;
            group.querySelectorAll('input').forEach((input) => { input.disabled = !active; });
        });
        select.addEventListener('change', apply);
        apply();
    })();
</script>
@endsection
