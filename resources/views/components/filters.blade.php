{{-- GET filter bar. defs: [['type'=>'text|select|date','name'=>..,'label'=>..,'options'=>[[value,label]...]]] --}}
@props(['defs', 'values' => [], 'keep' => []])
<form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
  @foreach ($defs as $d)
    @if ($d['type'] === 'select')
      <select name="{{ $d['name'] }}" class="field w-auto" aria-label="{{ $d['label'] }}">
        <option value="">{{ $d['label'] }}: all</option>
        @foreach ($d['options'] as [$v, $l])<option value="{{ $v }}" @selected(($values[$d['name']] ?? '') === (string) $v)>{{ $l }}</option>@endforeach
      </select>
    @elseif ($d['type'] === 'date')
      <label class="flex items-center gap-1.5 text-xs text-ink-500">{{ $d['label'] }} <input type="date" name="{{ $d['name'] }}" value="{{ $values[$d['name']] ?? '' }}" class="field w-auto" aria-label="{{ $d['label'] }}"></label>
    @else
      <input type="search" name="{{ $d['name'] }}" value="{{ $values[$d['name']] ?? '' }}" placeholder="{{ $d['label'] }}" aria-label="{{ $d['label'] }}" class="field w-56">
    @endif
  @endforeach
  @foreach ($keep as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
  <button class="btn btn-outline">Apply</button>
</form>
