<x-customer.auth-split title="Create account" headline="Book your first pro in minutes.">
    <x-slot:points>
        <ol class="flex flex-col gap-3.5 text-base">
            @foreach (['Create your free account', 'Verify your email with a code', 'Describe the job and pick a time'] as $i => $point)
                <li class="flex items-center gap-3"><span class="grid size-7 place-items-center rounded-full bg-white/20 text-[13px] font-extrabold">{{ $i + 1 }}</span>{{ $point }}</li>
            @endforeach
        </ol>
    </x-slot:points>

    <form method="POST" action="{{ route('customer.register.store') }}" class="flex w-full max-w-[460px] flex-col gap-[18px]">
        @csrf
        <div class="flex flex-col gap-2">
            <h1 class="text-[32px] font-extrabold tracking-[-0.03em]">Create your account</h1>
            <p class="text-[15px] text-body">It's free. You only pay when you book a service.</p>
        </div>
        <x-customer.field label="Full name" name="name" autocomplete="name" placeholder="Jordan Lee" class="min-h-[52px]" required autofocus />
        <div class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-3.5">
            <x-customer.field label="Email" name="email" type="email" autocomplete="email" placeholder="you@example.com" class="min-h-[52px]" required />
            <x-customer.field label="Phone" name="phone" type="tel" autocomplete="tel" placeholder="(555) 010-2030" class="min-h-[52px]" required />
        </div>
        <div class="flex flex-col gap-2" x-data="passwordStrength">
            <label for="password" class="text-sm font-semibold">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" x-model="password" required minlength="8" @class(['field min-h-[52px]', 'field-invalid' => $errors->has('password')]) aria-describedby="password-hint">
            <span class="grid grid-cols-4 gap-1.5" aria-hidden="true">
                @foreach (range(1, 4) as $bar)
                    <span class="h-1 rounded-sm bg-line" x-bind:class="score >= {{ $bar }} ? (score >= 3 ? '!bg-green-700' : '!bg-amber-500') : ''"></span>
                @endforeach
            </span>
            <span id="password-hint" class="text-[13px] font-medium text-body" x-text="label">Use 8+ characters with a number and a symbol.</span>
            @error('password')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
        </div>
        <x-customer.field label="Confirm password" name="password_confirmation" type="password" autocomplete="new-password" class="min-h-[52px]" required />
        <label class="flex items-start gap-2.5 text-sm leading-normal text-slate-700">
            <input type="checkbox" name="terms" value="1" required class="size-5 flex-none accent-brand" @checked(old('terms'))>
            <span>I agree to the <a href="#" class="link font-semibold">Terms of service</a> and <a href="{{ route('privacy-policy') }}" class="link font-semibold">Privacy policy</a>.</span>
        </label>
        @error('terms')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
        <button type="submit" class="btn-cta min-h-[54px] rounded-[14px] text-base">Create account</button>
        <p class="text-center text-[15px] text-body">Already have an account? <a href="{{ route('customer.login') }}" class="link font-bold">Log in</a></p>
    </form>
</x-customer.auth-split>
