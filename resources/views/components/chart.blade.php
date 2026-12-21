@props(['type' => 'bar', 'labels' => [], 'series' => [], 'height' => 240, 'max' => null, 'label' => 'Chart', 'axis' => 'x', 'stacked' => false, 'unit' => ''])
<div style="height: {{ $height }}px" class="relative">
  <canvas data-chart="{{ $type }}" data-labels='@json($labels)' data-series='@json($series)' @if($max) data-max="{{ $max }}" @endif @if($axis === 'y') data-axis="y" @endif @if($stacked) data-stacked="1" @endif @if($unit !== '') data-unit="{{ $unit }}" @endif role="img" aria-label="{{ $label }}"></canvas>
</div>
