@props(['variant' => 'primary', 'size' => null])
<button type="submit" {{ $attributes->merge(['class' => "btn btn-$variant" . ($size === 'sm' ? ' btn-sm' : '')]) }}>{{ $slot }}</button>
