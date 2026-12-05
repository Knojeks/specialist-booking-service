@props([
    'name',
    'label',
    'type' => 'text',
    'value' => '',
])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password')
            value="{{ old($name, $value) }}"
        @endif
        @error($name)
        aria-invalid="true"
        aria-describedby="{{ $name }}-error"
        @enderror
        {{ $attributes }}
    >

    @error($name)
    <p id="{{ $name }}-error" class="error">
        {{ $message }}
    </p>
    @enderror
</div>
