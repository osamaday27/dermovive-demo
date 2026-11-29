@props(['label' => null, 'for' => null, 'error' => null, 'hint' => null])
{{-- Label + control + validation message beside the field. --}}
<div {{ $attributes->merge(['class' => '']) }}>
    @if ($label)
        <label class="label" @if ($for) for="{{ $for }}" @endif>{{ $label }}</label>
    @endif
    {{ $slot }}
    @if ($hint)
        <p class="text-xs text-muted mt-1">{{ $hint }}</p>
    @endif
    @if ($error)
        @error($error) <p class="error">{{ $message }}</p> @enderror
    @endif
</div>
