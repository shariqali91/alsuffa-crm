@php($p = \App\Support\Widgets::progress($studentId, $courseId ?? null))
<div class="card rounded-2xl">
  <x-card-header :title="$title ?? 'Progress'" :subtitle="$p['empty'] ? null : ($p['hasPages'] ? 'Average lesson rating (1–5) and pages memorised' : 'Average lesson rating (1–5) per week')" />
  @if ($p['empty'])
    <x-empty>No lesson reports yet.</x-empty>
  @else
    <div class="space-y-6 p-5">
      <x-chart type="line" :labels="$p['labels']" :series="[['label' => 'Rating', 'data' => $p['rating']]]" :height="180" :max="5" label="Average lesson rating per week" />
      @if ($p['hasPages'])
        <x-chart type="line" :labels="$p['labels']" :series="[['label' => 'Pages memorised', 'data' => $p['pages'], 'color' => '#cfa83f']]" :height="160" label="Pages memorised" />
      @endif
    </div>
  @endif
</div>
