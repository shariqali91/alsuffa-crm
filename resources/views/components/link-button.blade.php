@props(['href', 'variant' => 'primary', 'size' => null])
<a href="{{ $href }}" {{ $attributes->merge(['class' => "btn btn-$variant" . ($size === 'sm' ? ' btn-sm' : '')]) }}>{{ $slot }}</a>
