@php($F = \App\Support\Fmt::class)
@extends('pdf.frame', ['docTitle' => 'RECEIPT', 'meta' => [$p->receipt_number, $F::date($p->paid_at ?? $p->created_at, $tz)]])
@section('content')
<table style="width:100%"><tr>
  <td style="vertical-align:top">
    <div class="label">Received from</div><div style="font-size:12px">{{ $p->invoice->student->name }}</div>
    <div class="label" style="margin-top:12px">For invoice</div><div>{{ $p->invoice->number }}</div>
    <div class="label" style="margin-top:12px">Method</div><div>{{ $F::label($p->method) }}{{ $p->reference ? ' · ' . $p->reference : '' }}</div>
  </td>
  <td style="text-align:right;vertical-align:top"><span style="border:2px solid #1f7a4d;color:#1f7a4d;padding:4px 10px;font-size:14px;font-weight:bold">PAID</span></td>
</tr></table>
<div class="box" style="margin-top:24px"><table style="width:100%"><tr><td style="font-size:12px;color:#252c41">Amount received</td><td class="r" style="font-size:18px;font-weight:bold;color:#252c41">{{ $F::money($p->amount_cents, $p->currency) }}</td></tr></table></div>
<p class="muted" style="margin-top:10px">Remaining balance on invoice: {{ $F::money(max(0, $p->invoice->total_cents - $p->invoice->paid_cents), $p->currency) }}</p>
<p class="muted" style="margin-top:30px;font-size:9px">This receipt was generated electronically and is valid without a signature.</p>
@endsection
