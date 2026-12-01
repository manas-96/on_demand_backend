<x-customer.account-shell title="Saved addresses" active="none" section="addresses" :customer="$customer">
    <div class="flex flex-col gap-1.5">
        <h1 class="text-[clamp(28px,3vw,34px)] font-extrabold tracking-[-0.03em]">Saved addresses</h1>
        <p class="text-[15px] text-body">Pick from these when you book. Your default is selected automatically.</p>
    </div>

    <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,260px),1fr))] gap-4">
        @foreach ($addresses as $address)
            <article @class(['flex flex-col gap-3 rounded-[20px] bg-white p-[22px]', 'border-[1.5px] border-brand' => $address['is_default'], 'border border-line' => ! $address['is_default']])>
                <div class="flex items-center gap-2.5">
                    <span @class(['grid size-10 place-items-center rounded-xl', 'bg-brand-tint text-brand' => $address['is_default'], 'bg-hairline text-slate-700' => ! $address['is_default']])><x-customer.icon :name="$address['icon']" /></span>
                    <span class="flex-1 text-base font-bold">{{ $address['label'] }}</span>
                    @if ($address['is_default'])<span class="rounded-full bg-brand px-2.5 py-1 text-xs font-bold text-white">Default</span>@endif
                </div>
                <p class="text-sm leading-relaxed text-body">{{ $address['line1'] }}<br>{{ $address['line2'] }}</p>
                <div class="mt-auto flex flex-wrap gap-4 border-t border-hairline pt-3">
                    <a href="{{ route('customer.addresses.edit', $address['id']) }}" class="link inline-flex min-h-10 items-center text-sm font-bold">Edit</a>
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

    <form method="POST" action="{{ route('customer.addresses.store') }}" class="card flex flex-col gap-[18px] p-7">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold">Add a new address</h2>
            <button type="button" class="btn-outline min-h-11 px-4 text-sm"><x-customer.icon name="locate" :size="18" />Use my current location</button>
        </div>
        <fieldset class="flex flex-col gap-2.5">
            <legend class="mb-2.5 text-sm font-semibold">Label</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['Home', 'Work', 'Other'] as $label)
                    <label class="press inline-flex min-h-[42px] items-center rounded-full border border-line-strong bg-white px-[18px] text-sm font-semibold text-slate-700 has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                        <input type="radio" name="label" value="{{ $label }}" class="sr-only" @checked(old('label', 'Other') === $label)>{{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-6">
            <div class="min-w-0 sm:col-span-4"><x-customer.field label="Street address" name="address_line1" autocomplete="address-line1" placeholder="Start typing your address" required /></div>
            <div class="min-w-0 sm:col-span-2"><x-customer.field label="Apt / suite" name="address_line2" autocomplete="address-line2" /></div>
            <div class="min-w-0 sm:col-span-2"><x-customer.field label="City" name="city" autocomplete="address-level2" required /></div>
            <div class="min-w-0 sm:col-span-2"><x-customer.field label="State" name="state" autocomplete="address-level1" required /></div>
            <div class="min-w-0 sm:col-span-2"><x-customer.field label="ZIP" name="postal_code" autocomplete="postal-code" inputmode="numeric" required /></div>
        </div>
        <label class="flex min-h-11 items-center gap-2.5 text-sm text-slate-700"><input type="checkbox" name="is_default" value="1" class="size-5 accent-brand" @checked(old('is_default'))>Make this my default address</label>
        <button type="submit" class="btn-cta min-h-12 self-end px-6">Save address</button>
    </form>
</x-customer.account-shell>
