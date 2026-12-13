@props([
    'name',
    'label',
    'type' => 'text',
    'bag' => 'default',
    'value' => null,
    'hint' => null,
])

@php
    $id = $bag.'-'.$name;
    $error = $errors->getBag($bag)->first($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
@endphp

<div class="field">
    <label for="{{ $id }}" class="field-label">{{ $label }}</label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $type === 'password' ? '' : $value }}"
            {{ $attributes->class(['field-input', 'field-input-error' => (bool) $error, 'pr-20' => $type === 'password']) }}
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        >

        @if ($type === 'password')
            <button
                type="button"
                data-toggle-password="{{ $id }}"
                class="absolute inset-y-0 right-3 my-auto h-8 rounded-full px-3 text-xs font-semibold text-sage-deep hover:bg-sage-soft"
                aria-label="Tampilkan kata sandi"
            >Lihat</button>
        @endif
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="field-error" role="alert">{{ $error }}</p>
    @endif
</div>
