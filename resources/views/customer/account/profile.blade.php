<x-customer.account-shell title="Profile & security" active="none" section="profile" :customer="$customer">
    <h1 class="text-[clamp(28px,3vw,34px)] font-extrabold tracking-[-0.03em]">Profile &amp; security</h1>

    <section class="card flex flex-wrap items-center gap-5 p-6">
        <x-customer.avatar :initials="$customer['initials']" :src="$customer['avatar_url']" tone="blue" :size="84" />
        <div class="flex flex-[1_1_220px] flex-col gap-1">
            <span class="text-xl font-extrabold">{{ $customer['name'] }}</span>
            <span class="text-sm text-body">Customer since {{ $customer['member_since'] }} · {{ $customer['bookings_count'] }} {{ Str::plural('booking', $customer['bookings_count']) }}</span>
            @error('avatar')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
        </div>
        <div class="flex flex-wrap gap-2.5">
            <form method="POST" action="{{ route('customer.profile.avatar') }}" enctype="multipart/form-data" x-data>
                @csrf
                <label class="btn-outline min-h-11 px-4 text-sm has-focus-visible:outline-2 has-focus-visible:outline-brand"><x-customer.icon name="upload" :size="18" />Upload photo
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="$el.form.submit()">
                </label>
            </form>
            @if ($customer['avatar_url'])
                <form method="POST" action="{{ route('customer.profile.avatar.destroy') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="min-h-11 cursor-pointer px-3 text-sm font-bold text-red-700 hover:underline">Remove</button>
                </form>
            @endif
        </div>
    </section>

    <form method="POST" action="{{ route('customer.profile.update') }}" class="card flex flex-col gap-[18px] p-7">
        @csrf @method('PUT')
        <div class="flex flex-col gap-1"><h2 class="text-lg font-bold">Personal details</h2><span class="text-sm text-body">Your pro sees your name and phone number for booked jobs.</span></div>
        <div class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-4">
            <x-customer.field label="Full name" name="name" :value="$customer['name']" autocomplete="name" required />
            <x-customer.field label="Phone" name="phone" type="tel" :value="$customer['phone']" autocomplete="tel" required />
            <label class="col-span-full flex flex-col gap-2 text-sm font-semibold">Email
                <span class="flex min-h-[50px] items-center gap-2.5 rounded-xl border border-line-strong bg-canvas pl-3.5 pr-1.5">
                    <input type="email" value="{{ $customer['email'] }}" readonly aria-describedby="email-verified" class="min-w-0 flex-1 bg-transparent text-[15px] font-medium outline-none">
                    <span id="email-verified" class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2.5 py-1 text-xs font-bold text-green-800"><x-customer.icon name="check" :size="13" class="[stroke-width:2.8]" />Verified</span>
                </span>
            </label>
        </div>
        <div class="flex flex-wrap justify-end gap-2.5">
            <button type="reset" class="btn-outline min-h-[46px] px-[18px]">Cancel</button>
            <button type="submit" class="btn-cta min-h-[46px] px-[22px]">Save changes</button>
        </div>
    </form>

    <form method="POST" action="{{ route('customer.profile.password') }}" class="card flex flex-col gap-[18px] p-7">
        @csrf @method('PUT')
        <h2 class="text-lg font-bold">Password</h2>
        <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
            <x-customer.field label="Current password" name="current_password" type="password" autocomplete="current-password" required />
            <x-customer.field label="New password" name="password" type="password" autocomplete="new-password" required minlength="8" />
            <x-customer.field label="Confirm new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        </div>
        <button type="submit" class="btn-brand-outline min-h-[46px] self-end px-5">Update password</button>
    </form>

    <form method="POST" action="{{ route('customer.profile.preferences') }}" class="card flex flex-col gap-1.5 p-7">
        @csrf @method('PUT')
        <h2 class="mb-2 text-lg font-bold">Notification preferences</h2>
        @foreach ($preferences as $preference)
            <label class="flex cursor-pointer items-center gap-4 border-t border-hairline py-3">
                <span class="flex flex-1 flex-col gap-0.5"><span class="font-semibold">{{ $preference['label'] }}</span><span class="text-[13px] text-body">{{ $preference['hint'] }}</span></span>
                <input type="hidden" name="preferences[{{ $preference['key'] }}]" value="0">
                <input type="checkbox" role="switch" name="preferences[{{ $preference['key'] }}]" value="1" class="peer sr-only" @checked($preference['enabled']) onchange="this.form.requestSubmit()">
                <span aria-hidden="true" class="flex h-[30px] w-[52px] flex-none items-center rounded-full bg-line-strong p-[3px] transition-colors peer-checked:justify-end peer-checked:bg-brand peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand">
                    <span class="size-6 rounded-full bg-white shadow-[0_1px_3px_rgba(15,23,42,.3)]"></span>
                </span>
            </label>
        @endforeach
        <noscript><button type="submit" class="btn-outline mt-3 min-h-11 self-end px-4 text-sm">Save preferences</button></noscript>
    </form>

    <section class="flex flex-wrap items-center gap-4 rounded-[20px] border border-red-200 bg-white px-7 py-6">
        <div class="flex flex-[1_1_260px] flex-col gap-1"><span class="font-bold">Log out everywhere</span><span class="text-sm text-body">Sign out of the web portal and the mobile app on all devices.</span></div>
        <form method="POST" action="{{ route('customer.profile.logout-everywhere') }}" x-data x-on:submit="if (! confirm('Log out of all devices?')) $event.preventDefault()">
            @csrf
            <button type="submit" class="press inline-flex min-h-[46px] items-center rounded-xl border border-red-300 bg-white px-[18px] font-bold text-red-700 hover:bg-red-50">Log out of all devices</button>
        </form>
    </section>
</x-customer.account-shell>
