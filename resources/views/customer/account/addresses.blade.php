<x-customer.account-shell title="Saved addresses" active="none" section="addresses" :customer="$customer">
    <div class="flex flex-col gap-1.5">
        <h1 class="text-[clamp(28px,3vw,34px)] font-extrabold tracking-[-0.03em]">Saved addresses</h1>
        <p class="text-[15px] text-body">Pick from these when you book. Your default is selected automatically.</p>
    </div>

    @if ($addresses)
        <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,260px),1fr))] gap-4">
            @foreach ($addresses as $address)
                <article @class(['flex flex-col gap-3 rounded-[20px] bg-white p-[22px]', 'border-[1.5px] border-brand' => $address['is_default'], 'border border-line' => ! $address['is_default']])>
                    <div class="flex items-center gap-2.5">
                        <span @class(['grid size-10 place-items-center rounded-xl', 'bg-brand-tint text-brand' => $address['is_default'], 'bg-hairline text-slate-700' => ! $address['is_default']])><x-customer.icon :name="$address['icon']" /></span>
                        <span class="flex-1 text-base font-bold">{{ $address['label'] }}</span>
                        @if ($address['is_default'])<span class="rounded-full bg-brand px-2.5 py-1 text-xs font-bold text-white">Default</span>@endif
                    </div>
                    <p class="text-sm leading-relaxed text-body">{{ $address['line1'] }}@if ($address['line2'])<br>{{ $address['line2'] }}@endif</p>
                    <div class="mt-auto flex flex-wrap gap-4 border-t border-hairline pt-3">
                        @unless ($address['is_default'])
                            <form method="POST" action="{{ route('customer.addresses.default', $address['id']) }}">@csrf<button type="submit" class="min-h-10 cursor-pointer text-sm font-bold text-slate-700 hover:text-ink">Set as default</button></form>
                        @endunless
                        <form method="POST" action="{{ route('customer.addresses.destroy', $address['id']) }}" x-data x-on:submit="if (! confirm('Delete this address?')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button type="submit" class="min-h-10 cursor-pointer text-sm font-bold text-red-700 hover:underline">Delete</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="card flex flex-col items-center gap-2 px-6 py-10 text-center">
            <span class="grid size-14 place-items-center rounded-full bg-brand-tint text-brand"><x-customer.icon name="pin" :size="26" /></span>
            <h2 class="text-lg font-bold">No saved addresses yet</h2>
            <p class="max-w-[380px] text-sm text-body">Add where you'd like pros to come. Your first address becomes your default.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.addresses.store') }}" class="card flex flex-col gap-[18px] p-7">
        @csrf
        <h2 class="text-lg font-bold">Add a new address</h2>
        <x-customer.address-fields id-prefix="new-address" />
        <button type="submit" class="btn-cta min-h-12 self-end px-6">Save address</button>
    </form>
</x-customer.account-shell>
