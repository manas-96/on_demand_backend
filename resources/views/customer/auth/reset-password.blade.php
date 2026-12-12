<x-customer.auth-card title="Set a new password">
    <div class="flex flex-col gap-2">
        <h1 class="text-[28px] font-extrabold tracking-[-0.025em]">Set a new password</h1>
        <p class="text-[15px] leading-relaxed text-body">Enter the code we emailed to <strong class="text-ink">{{ $maskedEmail }}</strong> and choose a new password.</p>
    </div>
    <form method="POST" action="{{ route('customer.password.update') }}" class="flex flex-col gap-[18px]" x-data="{ password: '', confirmation: '' }">
        @csrf
        <x-customer.field label="Reset code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="min-h-[52px] !text-lg !font-bold tracking-[.2em]" required autofocus />
        <label class="flex flex-col gap-2 text-sm font-semibold">New password
            <input type="password" name="password" x-model="password" autocomplete="new-password" required minlength="8" @class(['field min-h-[52px]', 'field-invalid' => $errors->has('password')])>
            @error('password')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
        </label>
        <label class="flex flex-col gap-2 text-sm font-semibold">Confirm new password
            <input type="password" name="password_confirmation" x-model="confirmation" autocomplete="new-password" required class="field min-h-[52px]">
            <span x-show="confirmation.length" x-cloak class="flex items-center gap-1.5 text-[13px] font-semibold" x-bind:class="password === confirmation ? 'text-green-700' : 'text-red-700'">
                <span x-text="password === confirmation ? '✓ Passwords match' : 'Passwords don’t match yet'"></span>
            </span>
        </label>
        <button type="submit" class="btn-cta min-h-[54px] rounded-[14px] text-base">Reset password</button>
    </form>
    <p class="text-center text-sm text-body">Code expired? <a href="{{ route('customer.password.request') }}" class="link font-bold">Send a new one</a></p>
</x-customer.auth-card>
