@extends('layouts.app', ['title' => 'New invoice'])
@php($O = fn ($n, $d = null) => \App\Support\Ui::old('invoice', $n, $d))
@section('content')
<div class="mx-auto max-w-3xl">
  <x-page-header title="New invoice" subtitle="For one-off charges such as an assessment, books or a make-up package." />
  <div class="card rounded-2xl p-6">
    <x-form action="/invoices" id="invoice" class="space-y-5">
      <div class="grid gap-4 sm:grid-cols-3">
        <x-field label="Student" class="sm:col-span-2"><select name="studentId" class="field" required><option value="" disabled @selected(!$O('studentId'))>Choose…</option>@foreach ($students as $s)<option value="{{ $s->id }}" @selected($O('studentId') === $s->id)>{{ $s->name }} ({{ $s->email }})</option>@endforeach</select></x-field>
        <x-field label="Currency"><select name="currency" class="field"><option value="">Student's currency (automatic)</option>@foreach ($currencies as $c)<option @selected($O('currency') === $c)>{{ $c }}</option>@endforeach</select></x-field>
      </div>
      <div class="space-y-2">
        <p class="text-sm font-medium">Line items</p>
        @foreach (range(0, 3) as $i)
          <div class="grid grid-cols-[1fr_80px_120px] gap-2">
            <input name="desc_{{ $i }}" class="field" value="{{ $O("desc_$i") }}" placeholder="{{ $i === 0 ? 'Description' : 'Optional' }}" aria-label="Line {{ $i + 1 }} description" @if($i === 0) required @endif>
            <input name="qty_{{ $i }}" type="number" min="1" class="field" value="{{ $O("qty_$i", 1) }}" aria-label="Quantity">
            <input name="unit_{{ $i }}" type="number" min="0" step="0.01" class="field" value="{{ $O("unit_$i") }}" placeholder="Unit price" aria-label="Unit price">
          </div>
        @endforeach
      </div>
      <div class="grid gap-4 sm:grid-cols-3">
        <x-field label="Discount (amount)"><input name="discount" type="number" min="0" step="0.01" class="field" value="{{ $O('discount', 0) }}"></x-field>
        <x-field label="Due date"><input name="dueDate" type="date" class="field" value="{{ $O('dueDate', $due) }}" required></x-field>
        <label class="flex items-center gap-2 self-end pb-2 text-sm"><input type="checkbox" name="draft" value="1" class="accent-brand-700" @checked($O('draft'))> Save as draft</label>
      </div>
      <x-field label="Notes (shown on invoice)"><textarea name="notes" rows="2" class="field">{{ $O('notes') }}</textarea></x-field>
      <x-submit>Create invoice</x-submit>
    </x-form>
  </div>
</div>
@endsection
