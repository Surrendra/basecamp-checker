@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])
<div class="min-w-0" @if ($type === 'password') x-data="{ visible: false }" @endif>
    <label class="block text-sm font-medium" for="{{ $name }}">
        {{ $label }}
        @if ($required)
            <span class="ml-0.5 text-sage" aria-hidden="true">*</span>
        @endif
    </label>
    <div class="relative">
        <input {{ $attributes->class(['field', 'pr-12' => $type === 'password']) }} id="{{ $name }}"
            name="{{ $name }}" type="{{ $type }}"
            @if ($type === 'password') :type="visible ? 'text' : 'password'" @endif
            value="{{ $type === 'password' ? '' : old($name, $value) }}" @required($required)
            aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            aria-describedby="{{ $name }}-help {{ $name }}-error">
        @if ($type === 'password')
            <button type="button" class="icon-button absolute right-1 top-0.5" @click="visible = !visible"
                :aria-pressed="visible"
                :aria-label="visible ? @js(__('auth.hide_password')) : @js(__('auth.show_password'))">
                <x-admin.icon name="eye" class="size-4" />
            </button>
        @endif
    </div>
    <p id="{{ $name }}-help" class="mt-1.5 text-xs text-sage">{{ $hint }}</p>
    <p id="{{ $name }}-error" class="mt-1 text-xs text-danger" role="status">
        @error($name)
            {{ $message }}
        @enderror
    </p>
</div>
