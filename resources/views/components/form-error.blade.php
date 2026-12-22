@props(['field'])

@error($field)
    <p class="form-error">{{ $message }}</p>
@enderror
