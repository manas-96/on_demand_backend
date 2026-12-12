<x-customer.auth-split title="Log in" headline="Your home, handled.">
    <x-slot:points>
        <ul class="flex flex-col gap-3.5 text-base">
            @foreach (['Vetted, rated professionals', 'Approve every quote before work starts', 'Track your booking from start to finish'] as $point)
                <li class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-white/20"><x-customer.icon name="check" :size="15" class="[stroke-width:2.6]" /></span>{{ $point }}</li>
            @endforeach
        </ul>
    </x-slot:points>

    <form method="POST" action="{{ route('customer.login.store') }}" class="flex w-full max-w-[420px] flex-col gap-[22px]">
        @csrf
        @if ($forBooking)
            <input type="hidden" name="intent" value="booking">
        @endif
        <div class="flex flex-col gap-2">
            <h1 class="text-[32px] font-extrabold tracking-[-0.03em]">{{ $forBooking ? 'Log in to send your request' : 'Welcome back' }}</h1>
            <p class="text-[15px] text-body">{{ $forBooking ? 'Use your customer account. You’ll come back to your booking right after.' : 'Log in to book services and manage your jobs.' }}</p>
        </div>
        @if (session('status'))
            <p role="status" class="rounded-xl bg-green-50 p-3.5 text-sm font-semibold text-green-800">{{ session('status') }}</p>
        @endif

        <x-customer.field label="Email" name="email" type="email" autocomplete="email" placeholder="you@example.com" class="min-h-[52px]" required autofocus />

        <div class="flex flex-col gap-2" x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <label for="password" class="text-sm font-semibold">Password</label>
                <a href="{{ route('customer.password.request') }}" class="link text-sm font-semibold">Forgot password?</a>
            </div>
            <span @class(['flex items-center rounded-xl border pr-1 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-brand', 'border-red-700' => $errors->has('password'), 'border-line-strong' => ! $errors->has('password')])>
                <input id="password" name="password" x-bind:type="show ? 'text' : 'password'" type="password" autocomplete="current-password" placeholder="Enter your password" required class="min-h-[50px] min-w-0 flex-1 rounded-xl px-3.5 text-[15px] outline-none">
                <button type="button" x-on:click="show = !show" x-bind:aria-label="show ? 'Hide password' : 'Show password'" aria-label="Show password" class="grid size-11 cursor-pointer place-items-center rounded-[10px] text-muted hover:text-ink">
                    <x-customer.icon name="eye" x-show="!show" /><x-customer.icon name="eye-off" x-show="show" x-cloak />
                </button>
            </span>
            @error('password')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
        </div>

        <label class="flex items-center gap-2.5 text-sm text-slate-700"><input type="checkbox" name="remember" value="1" class="size-5 accent-brand" @checked(old('remember'))>Remember this device</label>

        <button type="submit" class="btn-cta min-h-[54px] rounded-[14px] text-base">Log in</button>

        <p class="flex items-start gap-2.5 rounded-xl bg-canvas p-3.5 text-[13px] leading-normal text-body"><x-customer.icon name="mail" :size="18" class="text-brand" />For your security we'll email you a 6-digit code to finish logging in.</p>
        <p class="text-center text-[15px] text-body">New to Grab A Hand? <a href="{{ route('customer.register') }}" class="link font-bold">Create an account</a></p>
    </form>
</x-customer.auth-split>
