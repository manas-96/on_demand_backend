@props(['date' => null, 'time' => null, 'timezone' => null])
{{--
    Date and time picker with quick presets, like the app's availability selector. Sends preferred_date (Y-m-d) and
    preferred_start_time (H:i), wall-clock in `timezone` (default: the visitor's own). Without a date and time it
    starts on the next sensible one. Tells the page what is chosen through a "schedule-changed" event.
--}}
@php
    $box = 'flex min-w-0 cursor-pointer flex-col gap-1.5 rounded-[14px] border-[1.5px] border-brand bg-white p-4 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-brand';
    $chip = 'press inline-flex min-h-[42px] cursor-pointer items-center rounded-full border px-4 text-sm font-semibold disabled:cursor-not-allowed disabled:line-through disabled:opacity-45';
    $input = 'w-full min-w-0 cursor-pointer bg-transparent text-base font-bold text-brand-dark outline-none';
    $error = 'text-[13px] font-semibold text-red-700';
@endphp
<div x-data="schedulePicker(@js(['date' => $date, 'time' => $time, 'timezone' => $timezone, 'daysAhead' => \App\Services\BookingOptions::BOOKABLE_DAYS_AHEAD]))" {{ $attributes->class('flex flex-col gap-4') }}>
    <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-3">
        <label class="{{ $box }}">
            <span class="flex items-center gap-1.5 text-[13px] font-semibold text-body"><x-customer.icon name="calendar" :size="16" class="text-brand" />Date</span>
            <input type="date" name="preferred_date" x-ref="date" x-model="date" x-on:change="onDate()" x-on:click="openPicker($el)" x-bind:min="today" x-bind:max="lastDay" value="{{ $date }}" required class="{{ $input }}">
        </label>
        <label class="{{ $box }}">
            <span class="flex items-center gap-1.5 text-[13px] font-semibold text-body"><x-customer.icon name="clock" :size="16" class="text-brand" />Time</span>
            <input type="time" name="preferred_start_time" x-ref="time" x-model="time" x-on:change="touched = true" x-on:click="openPicker($el)" value="{{ $time }}" required class="{{ $input }}">
        </label>
    </div>
    <span x-show="touched && isPast(time)" x-cloak role="alert" class="{{ $error }}">That time has already passed today. Choose a later time or another day.</span>
    @error('preferred_date')<span class="{{ $error }}">{{ $message }}</span>@enderror
    @error('preferred_start_time')<span class="{{ $error }}">{{ $message }}</span>@enderror
    <div class="flex flex-col gap-2">
        <span class="text-[13px] font-semibold text-body">Quick picks</span>
        <div class="flex flex-wrap gap-2">
            <template x-for="preset in dayPresets" :key="preset.label">
                <button type="button" x-on:click="pickDate(preset.value)" x-text="preset.label" x-bind:aria-pressed="date === preset.value" class="{{ $chip }}"
                        x-bind:class="date === preset.value ? 'border-brand bg-brand-tint text-brand-dark' : 'border-line-strong bg-white text-slate-700'"></button>
            </template>
            <template x-for="preset in timePresets" :key="preset">
                <button type="button" x-on:click="pickTime(preset)" x-text="timeLabel(preset)" x-bind:disabled="isPast(preset)" x-bind:aria-pressed="time === preset" class="{{ $chip }}"
                        x-bind:class="time === preset ? 'border-brand bg-brand-tint text-brand-dark' : 'border-line-strong bg-white text-slate-700'"></button>
            </template>
        </div>
    </div>
</div>
