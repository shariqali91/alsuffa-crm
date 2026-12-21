{{-- Time zone picker; defaults to the browser's zone when nothing is set. --}}
@php($tzs = array_unique(array_merge(\App\Support\Fmt::TIMEZONES, $value ? [$value] : [])))
<select name="{{ $name ?? 'timezone' }}" class="field" x-data x-init="if (!{{ $value ? 'true' : 'false' }}) { const z = Intl.DateTimeFormat().resolvedOptions().timeZone; if ([...$el.options].some(o => o.value === z)) $el.value = z; else { $el.add(new Option(z.replace(/_/g, ' '), z)); $el.value = z; } }" aria-label="Time zone">
  @foreach ($tzs as $tz)<option value="{{ $tz }}" @selected(($value ?: 'Asia/Karachi') === $tz)>{{ str_replace('_', ' ', $tz) }}</option>@endforeach
</select>
