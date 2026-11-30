@props(['field', 'bag' => 'default'])

@error($field, $bag)
    <p class="small text-danger">{{ $message }}</p>
@enderror
