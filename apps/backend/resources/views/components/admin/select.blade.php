@props(['name', 'label', 'required' => false, 'hint' => null, 'id' => null])
@php
    $fieldId = $id ?? $name;
@endphp
<div class="min-w-0">
    <label for="{{ $fieldId }}" class="text-sm font-medium">
        {{ $label }} @if($required)<span aria-hidden="true">*</span>@endif
    </label>
    <div class="relative">
        <select
            {{ $attributes->class(['field appearance-none']) }}
            id="{{ $fieldId }}" name="{{ $name }}" @required($required)
            aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            aria-describedby="{{ $fieldId }}-help {{ $fieldId }}-error"
        >
            {{ $slot }}
        </select>
        <x-admin.icon name="down" class="select-field-icon pointer-events-none absolute right-3 top-3.5 size-4 text-sage" />
    </div>
    <p id="{{ $fieldId }}-help" class="mt-1.5 text-xs text-sage">{{ $hint }}</p>
    <p id="{{ $fieldId }}-error" class="mt-1 text-xs text-danger" role="status">
        @error($name) {{ $message }} @enderror
    </p>
</div>
