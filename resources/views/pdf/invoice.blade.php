@php($F = \App\Support\Fmt::class)
@php($m = fn ($c) => $F::money($c, $inv->currency))
@php($sp = $inv->student->studentProfile)
@extends('pdf.frame', ['docTitle' => 'INVOICE', 'meta' => [$inv->number, 'Issued ' . $F::date($inv->issued_at, $tz), 'Due ' . $F::date($inv->due_date, $tz)]])
@section('content')
<table style="width:100%"><tr>
  <td style="vertical-align:top"><div class="label">Billed to</div>
    @foreach (array_filter([$inv->student->name, $sp?->parent?->name ? 'c/o ' . $sp->parent->name : ($sp?->guardian_name ? 'c/o ' . $sp->guardian_name : null), $sp?->parent?->email ?? $inv->student->email, $inv->student->country]) as $l)<div>{{ $l }}</div>@endforeach</td>
  <td style="text-align:right;vertical-align:top"><div class="label">Status</div>
    <div style="font-weight:bold;color:{{ $inv->status === 'PAID' ? '#1f7a4d' : ($inv->status === 'OVERDUE' ? '#b91c1c' : '#1d2233') }}">{{ str_replace('_', ' ', $inv->status) }}</div>
    @if ($inv->period)<div class="label" style="margin-top:8px">Period</div><div>{{ $inv->period }}</div>@endif</td>
</tr></table>
<h2>Details</h2>
<table class="t"><tr><th style="width:55%">Description</th><th class="r">Qty</th><th class="r">Unit</th><th class="r">Amount</th></tr>
  @foreach ($inv->items as $i)<tr><td>{{ $i->description }}</td><td class="r">{{ $i->quantity }}</td><td class="r">{{ $m($i->unit_cents) }}</td><td class="r">{{ $m($i->amount_cents) }}</td></tr>@endforeach
</table>
<table style="width:45%;margin-left:55%;margin-top:10px">
  <tr><td class="muted">Subtotal</td><td class="r">{{ $m($inv->subtotal_cents) }}</td></tr>
  @if ($inv->discount_cents)<tr><td class="muted">Discount</td><td class="r">-{{ $m($inv->discount_cents) }}</td></tr>@endif
  <tr><td class="muted">Total</td><td class="r">{{ $m($inv->total_cents) }}</td></tr>
  <tr><td class="muted">Paid</td><td class="r">{{ $m($inv->paid_cents) }}</td></tr>
  <tr><td style="border-top:2px solid #252c41;padding-top:6px;font-weight:bold;color:#252c41">Balance due</td><td class="r" style="border-top:2px solid #252c41;padding-top:6px;font-weight:bold;color:#252c41;font-size:13px">{{ $m(max(0, $inv->total_cents - $inv->paid_cents)) }}</td></tr>
</table>
@if ($inv->notes)<p class="muted" style="margin-top:10px">{{ $inv->notes }}</p>@endif
@if ($inv->payments->count())
  <h2>Payments received</h2>
  <table class="t"><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="r">Amount</th></tr>
    @foreach ($inv->payments as $p)<tr><td>{{ $p->receipt_number }}</td><td>{{ $F::date($p->paid_at ?? $p->created_at, $tz) }}</td><td>{{ $F::label($p->method) }}</td><td class="r">{{ $m($p->amount_cents) }}</td></tr>@endforeach
  </table>
@endif
@if ($inv->status !== 'PAID')
  <div class="box" style="margin-top:20px">
    <div style="font-weight:bold;color:#252c41;margin-bottom:4px">How to pay</div>
    <div>Online: sign in to your Al-Suffa dashboard, open this invoice and upload your payment receipt.</div>
    <div>Bank transfer: {{ $b['bankName'] }} · {{ $b['accountTitle'] }} · IBAN {{ $b['iban'] }}</div>
    <div>JazzCash {{ $b['jazzcashNumber'] }} · Easypaisa {{ $b['easypaisaNumber'] }}. Use {{ $inv->number }} as the reference.</div>
  </div>
@endif
<p class="muted" style="margin-top:24px;font-size:9px">JazakAllah khair for supporting Quran education.</p>
@endsection
