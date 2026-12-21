@props(['variant' => 'white', 'class' => 'h-12 w-auto', 'eager' => false])
<img src="/brand/logo-{{ $variant }}.png" alt="Al-Suffa Islamic Academy" class="{{ $class }}" width="480" height="412" @unless($eager) loading="lazy" @endunless decoding="async">
