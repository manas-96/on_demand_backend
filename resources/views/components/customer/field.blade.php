@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null, 'optional' => false])
<label class="flex flex-col gap-2 text-sm font-semibold">
    <span>{{ $label }}@if ($optional) <span class="font-medium text-muted">(optional)</span>@endif</span>
    @if ($type === 'textarea')
        <textarea name="{{ $name }}" {{ $attributes->class(['field', 'field-invalid' => $errors->has($name)])->merge(['rows' => 4]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" @unless ($type === 'password') value="{{ old($name, $value) }}" @endunless
               {{ $attributes->class(['field', 'field-invalid' => $errors->has($name)]) }}
               @error($name) aria-invalid="true" @enderror>
    @endif
    @if ($hint)
        <span class="text-[13px] font-medium text-muted">{{ $hint }}</span>
    @endif
    @error($name)
        <span class="text-[13px] font-semibold text-red-700">{{ $message }}</span>
    @enderror
</label>
