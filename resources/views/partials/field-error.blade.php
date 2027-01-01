{{-- Error below a field; the field refers to it with aria-describedby="<name>-error" --}}
@error($name)
    <p id="{{ $name }}-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>
@enderror
