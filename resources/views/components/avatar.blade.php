@props(['name' => null, 'class' => 'h-8 w-8'])
<span class="inline-flex shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-semibold text-brand-800 {{ $class }}">{{ \App\Support\Fmt::initials($name) }}</span>
