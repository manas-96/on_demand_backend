<x-customer.auth-card title="Forgot password">
    <span class="grid size-16 place-items-center rounded-[18px] bg-brand-tint text-brand"><x-customer.icon name="lock" :size="30" /></span>
    <div class="flex flex-col gap-2">
        <h1 class="text-[28px] font-extrabold tracking-[-0.025em]">Forgot your password?</h1>
        <p class="text-[15px] leading-relaxed text-body">Enter the email on your account and we'll send you a code to reset it.</p>
    </div>
    <form method="POST" action="{{ route('customer.password.email') }}" class="flex flex-col gap-[18px]">
        @csrf
        <x-customer.field label="Email" name="email" type="email" :value="$email ?? null" autocomplete="email" class="min-h-[52px]" required autofocus />
        <button type="submit" class="btn-cta min-h-[54px] rounded-[14px] text-base">Send reset code</button>
    </form>
    <a href="{{ route('customer.login') }}" class="link inline-flex min-h-11 items-center gap-1.5 self-center text-sm font-semibold"><x-customer.icon name="arrow-left" :size="16" />Back to log in</a>
</x-customer.auth-card>
