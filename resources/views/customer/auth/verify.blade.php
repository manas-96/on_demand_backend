<x-customer.auth-card title="Check your email" class="items-center text-center">
    <span class="grid size-16 place-items-center rounded-[18px] bg-brand-tint text-brand"><x-customer.icon name="mail" :size="30" /></span>
    <div class="flex flex-col gap-2">
        <h1 class="text-[28px] font-extrabold tracking-[-0.025em]">Check your email</h1>
        <p class="text-[15px] leading-relaxed text-body">We sent a 6-digit code to <strong class="text-ink">{{ $maskedEmail }}</strong>. Enter it below to continue.</p>
    </div>

    <form method="POST" action="{{ route('customer.verify.store') }}" class="flex w-full flex-col gap-6" x-data="otpInput(6)">
        @csrf
        <input type="hidden" name="code" x-bind:value="code">
        <fieldset class="grid w-full grid-cols-6 gap-2.5">
            <legend class="sr-only">Verification code</legend>
            @foreach (range(0, 5) as $i)
                <input x-ref="digit{{ $i }}" aria-label="Digit {{ $i + 1 }}" inputmode="numeric" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" maxlength="{{ $i === 0 ? 6 : 1 }}"
                       x-bind:value="digits[{{ $i }}]" x-on:input="onInput({{ $i }}, $event)" x-on:keydown.backspace="onBackspace({{ $i }}, $event)" x-on:paste="onPaste($event)"
                       @if ($i === 0) autofocus @endif
                       class="h-[60px] w-full rounded-[14px] border-[1.5px] border-line-strong bg-white text-center text-2xl font-extrabold text-ink outline-none focus:border-brand"
                       x-bind:class="digits[{{ $i }}] ? '!border-brand !bg-brand-tint' : ''">
            @endforeach
        </fieldset>
        @error('code')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
        <button type="submit" class="btn-cta min-h-[54px] w-full rounded-[14px] text-base" x-bind:disabled="code.length < 6" x-bind:class="code.length < 6 ? 'opacity-60' : ''">Verify and continue</button>
    </form>

    <form method="POST" action="{{ route('customer.verify.resend') }}" class="text-sm text-body" x-data="countdown({{ $resendIn }})">
        @csrf
        Didn't get it?
        <span x-show="left > 0" class="text-muted">Resend in <span x-text="label"></span></span>
        <button type="submit" x-show="left === 0" x-cloak class="link cursor-pointer font-bold">Resend code</button>
    </form>
    <a href="{{ route('customer.login') }}" class="link inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold"><x-customer.icon name="arrow-left" :size="16" />Use a different email</a>
</x-customer.auth-card>
