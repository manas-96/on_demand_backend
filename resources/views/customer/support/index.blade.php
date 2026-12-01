<x-customer.account-shell title="Help & support" active="support" section="support" :customer="$customer">
    <div class="flex flex-col gap-1.5">
        <h1 class="text-[clamp(28px,3vw,34px)] font-extrabold tracking-[-0.03em]">Help &amp; support</h1>
        <p class="text-[15px] text-body">Our team usually replies within a few hours.</p>
    </div>

    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-line px-[22px] py-[18px]">
            <h2 class="text-lg font-bold">Your tickets</h2>
            <span class="text-sm text-muted">{{ count($tickets) }} {{ Str::plural('ticket', count($tickets)) }}</span>
        </div>
        @forelse ($tickets as $ticket)
            <a href="{{ route('customer.support.show', $ticket['reference']) }}" class="row-hover flex flex-wrap items-center gap-x-5 gap-y-3 border-b border-hairline px-[22px] py-[18px] text-ink last:border-b-0">
                <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-1">
                    <span class="font-bold">{{ $ticket['subject'] }}</span>
                    <span class="text-[13px] text-muted">{{ $ticket['meta'] }}</span>
                    <span class="truncate text-sm text-body">{{ $ticket['preview'] }}</span>
                </div>
                <x-customer.status-pill :tone="$ticket['tone']" :label="$ticket['status']" />
                <span class="min-w-[70px] text-right text-[13px] text-muted">{{ $ticket['time'] }}</span>
            </a>
        @empty
            <p class="px-6 py-10 text-center text-sm text-body">You haven't opened any tickets yet.</p>
        @endforelse
    </section>

    <form method="POST" action="{{ route('customer.support.store') }}" enctype="multipart/form-data" class="card flex flex-col gap-[18px] p-7" x-data="{ files: [] }">
        @csrf
        <div class="flex flex-col gap-1"><h2 class="text-lg font-bold">Open a new ticket</h2><span class="text-sm text-body">Link a booking so we can see the details straight away.</span></div>
        <div class="grid grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-4">
            <label class="flex flex-col gap-2 text-sm font-semibold">Related booking
                <select name="booking" class="field">
                    @foreach ($bookingOptions as [$value, $label])
                        <option value="{{ $value }}" @selected(old('booking', request('booking')) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-2 text-sm font-semibold">Topic
                <select name="topic" class="field">
                    @foreach ($topics as $value => $label)
                        <option value="{{ $value }}" @selected(old('topic') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="col-span-full"><x-customer.field label="Subject" name="subject" placeholder="Briefly, what do you need help with?" required maxlength="150" /></div>
            <div class="col-span-full"><x-customer.field label="Message" name="message" type="textarea" placeholder="Tell us what happened" required /></div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="link inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-bold has-focus-visible:outline-2 has-focus-visible:outline-brand">
                <x-customer.icon name="paperclip" :size="18" /><span x-text="files.length ? files.length + ' photo' + (files.length > 1 ? 's' : '') + ' attached' : 'Attach a photo'">Attach a photo</span>
                <input type="file" name="attachments[]" accept="image/*" multiple class="sr-only" x-on:change="files = [...$event.target.files]">
            </label>
            <button type="submit" class="btn-cta min-h-12 px-6">Submit ticket</button>
        </div>
    </form>
</x-customer.account-shell>
