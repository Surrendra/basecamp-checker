@props(['name'])
@error($name)
    <p id="{{ $name }}-error" class="mt-2 text-sm text-danger" role="status">{{ $message }}</p>
@enderror
