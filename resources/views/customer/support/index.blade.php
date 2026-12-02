<x-customer.account-shell title="Help & support" active="support" section="support" :customer="$customer">
    <div class="flex flex-col gap-1.5">
        <h1 class="text-[clamp(28px,3vw,34px)] font-extrabold tracking-[-0.03em]">Help &amp; support</h1>
        <p class="text-[15px] text-body">Chat with our team about any of your bookings. Your tickets are also in the Grab A Hand app.</p>
    </div>

    @foreach (array_filter([$loadError, $errors->first('support')]) as $message)
        <p role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $message }}</p>
    @endforeach

    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-line px-[22px] py-[18px]">
            <h2 class="text-lg font-bold">Your tickets</h2>
            <span class="text-sm text-muted">{{ count($tickets) }} {{ Str::plural('ticket', count($tickets)) }}</span>
        </div>
        @forelse ($tickets as $ticket)
            <a href="{{ route('customer.support.show', $ticket['id']) }}" class="row-hover flex flex-wrap items-center gap-x-5 gap-y-3 border-b border-hairline px-[22px] py-[18px] text-ink last:border-b-0">
                <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-1">
                    <span class="flex items-center gap-2 font-bold">
                        {{ $ticket['subject'] }}
                        @if ($ticket['unread_by_customer'])
                            <span class="rounded-full bg-cta px-2 py-0.5 text-[11px] font-bold text-white">{{ $ticket['unread_by_customer'] }} new</span>
                        @endif
                    </span>
                    <span class="text-[13px] text-muted">#{{ $ticket['number'] }} · Booking #{{ $ticket['booking_id'] }}@if ($ticket['booking_title']) · {{ $ticket['booking_title'] }}@endif</span>
                    @if ($ticket['last_message'])
                        <span class="truncate text-sm text-body">{{ $ticket['last_message_by'] === 'customer' ? 'You' : 'Support' }}: “{{ $ticket['last_message'] }}”</span>
                    @endif
                </div>
                <x-customer.status-pill :tone="$ticket['tone']" :label="$ticket['status']" />
                @if ($ticket['updated_at'])
                    <time datetime="{{ $ticket['updated_at']->toIso8601String() }}" class="min-w-[80px] text-right text-[13px] text-muted">{{ $ticket['updated_at']->gt(now()->subDay()) ? $ticket['updated_at']->diffForHumans() : $ticket['updated_at']->inDisplayTimezone()->format('M j') }}</time>
                @endif
            </a>
        @empty
            <p class="px-6 py-10 text-center text-sm text-body">{{ $loadError ? 'Your tickets couldn’t be loaded.' : 'You haven’t opened any tickets yet.' }}</p>
        @endforelse
    </section>

    @if ($bookingOptions)
        <form method="POST" action="{{ route('customer.support.store') }}" class="card flex flex-col gap-[18px] p-7"
              x-data="{ subject: @js(old('subject', '')), topics: @js($topics) }">
            @csrf
            <div class="flex flex-col gap-1"><h2 class="text-lg font-bold">Open a new ticket</h2><span class="text-sm text-body">Pick the booking it's about so we can see the details straight away.</span></div>

            <label class="flex flex-col gap-2 text-sm font-semibold">Booking
                <select name="booking" required class="field @error('booking') field-invalid @enderror">
                    <option value="" disabled @selected($selectedBooking === '')>Choose a booking</option>
                    @foreach ($bookingOptions as $option)
                        <option value="{{ $option['value'] }}" @selected($selectedBooking === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </select>
                @error('booking')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
            </label>

            <fieldset class="flex flex-col gap-2.5">
                <legend class="mb-2.5 text-sm font-semibold">What's it about?</legend>
                <div class="flex flex-wrap gap-2">
                    <template x-for="topic in topics" :key="topic">
                        <button type="button" x-on:click="subject = topic" x-text="topic" x-bind:aria-pressed="subject === topic"
                                class="press inline-flex min-h-10 cursor-pointer items-center rounded-full border px-3.5 text-sm font-semibold"
                                x-bind:class="subject === topic ? 'border-brand bg-brand-tint text-brand-dark' : 'border-line-strong bg-white text-slate-700 hover:border-brand'"></button>
                    </template>
                </div>
            </fieldset>

            <label class="flex flex-col gap-2 text-sm font-semibold">Subject
                <input type="text" name="subject" x-model="subject" required maxlength="500" placeholder="e.g. Quotation dispute for plumbing repair" class="field @error('subject') field-invalid @enderror">
                @error('subject')<span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>@enderror
            </label>

            <x-customer.field label="How can we help?" name="message" type="textarea" maxlength="5000" placeholder="Tell us what happened. An agent will reply in this ticket." required />

            <fieldset class="flex flex-wrap items-center gap-2">
                <legend class="sr-only">Priority</legend>
                <span class="mr-1 text-sm font-semibold">Priority</span>
                @foreach ($priorities as $priority)
                    <label class="press inline-flex min-h-10 cursor-pointer items-center rounded-full border border-line-strong bg-white px-4 text-sm font-semibold text-slate-700 has-checked:border-brand has-checked:bg-brand-tint has-checked:text-brand-dark has-focus-visible:outline-2 has-focus-visible:outline-brand">
                        <input type="radio" name="priority" value="{{ $priority }}" class="sr-only" @checked(old('priority', 'medium') === $priority)>{{ Str::ucfirst($priority) }}
                    </label>
                @endforeach
            </fieldset>

            <button type="submit" class="btn-cta min-h-12 self-end px-6">Submit ticket &amp; start chat</button>
        </form>
    @else
        <section class="card flex flex-col gap-2 p-7">
            <h2 class="text-lg font-bold">Open a new ticket</h2>
            <p class="text-sm text-body">Tickets are about a booking. Once you've booked a service, you can open one here.</p>
        </section>
    @endif

    <p class="flex items-start gap-3 rounded-2xl bg-brand-tint p-[18px] text-sm leading-[1.55] text-brand-deep">
        <x-customer.icon name="help" class="flex-none text-brand-dark" />
        <span>Question that isn't about a booking? <a href="{{ route('support') }}" class="font-bold underline">Use our contact form</a>.</span>
    </p>
</x-customer.account-shell>
