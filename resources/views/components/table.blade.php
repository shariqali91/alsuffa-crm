@props(['tableClass' => ''])
{{-- "relative" keeps hidden screen-reader labels inside the scroll area, so a wide table can't push the page sideways. --}}
<div {{ $attributes->merge(['class' => 'relative overflow-x-auto']) }}><table class="w-full text-sm {{ $tableClass }}">{{ $slot }}</table></div>
