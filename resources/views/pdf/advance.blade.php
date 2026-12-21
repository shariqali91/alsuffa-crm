@php($F = \App\Support\Fmt::class)
@php($m = fn ($c) => $F::money($c, $a->currency))
@extends('pdf.frame', ['docTitle' => 'RECEIPT', 'meta' => [$a->receipt_number, $F::date($a->paid_at, $tz), 'Advance fee']])
@section('content')
<table style="width:100%"><tr>
  <td style="vertical-align:top">
    <div class="label">Received from</div><div style="font-size:12px">{{ $a->student->name }}</div>
    <div class="label" style="margin-top:12px">For</div><div>Advance fee{{ $a->months ? " ({$a->months} month" . ($a->months > 1 ? 's' : '') . ')' : '' }}{{ $a->note ? ' · ' . $a->note : '' }}</div>
    <div class="label" style="margin-top:12px">Method</div><div>{{ $F::label($a->method) }}{{ $a->reference ? ' · ' . $a->reference : '' }}</div>
  </td>
  <td style="text-align:right;vertical-align:top"><span style="border:2px solid #1f7a4d;color:#1f7a4d;padding:4px 10px;font-size:14px;font-weight:bold">PAID IN ADVANCE</span></td>
</tr></table>
<div class="box" style="margin-top:24px"><table style="width:100%"><tr><td style="font-size:12px;color:#252c41">Amount received</td><td class="r" style="font-size:18px;font-weight:bold;color:#252c41">{{ $m($a->amount_cents) }}</td></tr></table></div>
@if ($a->uses->where('status', 'SUCCEEDED')->count())
  <h2>Used for</h2>
  <table class="t"><tr><th>Invoice</th><th>Date</th><th class="r">Amount</th></tr>
    @foreach ($a->uses->where('status', 'SUCCEEDED') as $p)<tr><td>{{ $p->invoice->number }}{{ $p->invoice->period ? ' (' . $p->invoice->period . ')' : '' }}</td><td>{{ $F::date($p->paid_at, $tz) }}</td><td class="r">{{ $m($p->amount_cents) }}</td></tr>@endforeach
  </table>
@endif
<p class="muted" style="margin-top:12px">{{ $a->status === 'REFUNDED' ? 'The unused balance was refunded.' : 'Credit remaining for future invoices: ' . $m($a->remaining_cents) }}</p>
<p class="muted" style="margin-top:30px;font-size:9px">This receipt was generated electronically and is valid without a signature. Advance fees are used automatically to pay your next invoices.</p>
@endsection
