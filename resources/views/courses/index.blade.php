@extends('layouts.app', ['title' => 'Courses and fee plans'])
@php($F = \App\Support\Fmt::class)
@php($KINDS = \App\Http\Controllers\CourseController::KINDS)
@section('content')
<x-page-header title="Courses and fee plans" subtitle="Students are billed in their country's currency (UK → GBP, USA → USD, Pakistan → PKR, UAE → AED…), so add one plan per currency for each course. Sibling discount and scholarships are applied automatically." />
<div class="space-y-5">
  @foreach ($courses as $c)
    <div class="card rounded-2xl">
      <div class="flex items-start justify-between gap-3 border-b border-sand-100 px-5 py-4"><div><h2 class="font-semibold text-ink-900">{{ $c->name }} @unless ($c->active)<x-badge>Inactive</x-badge>@endunless</h2><p class="mt-0.5 text-sm text-ink-500">{{ $F::label($c->kind) }} · {{ $c->enrollments_count }} active students</p></div></div>
      <div class="grid gap-6 p-5 lg:grid-cols-2">
        <x-form action="/courses" :id="'course-' . $c->id" class="space-y-3">
          <input type="hidden" name="id" value="{{ $c->id }}">
          <div class="grid grid-cols-2 gap-3">
            <x-field label="Name"><input name="name" class="field" value="{{ $c->name }}" required></x-field>
            <x-field label="Name (Urdu)"><input name="nameUr" class="field" value="{{ $c->name_ur }}" dir="rtl"></x-field>
          </div>
          <x-field label="Type"><select name="kind" class="field">@foreach ($KINDS as $k)<option value="{{ $k }}" @selected($c->kind === $k)>{{ $F::label($k) }}</option>@endforeach</select></x-field>
          <x-field label="Description"><textarea name="description" rows="2" class="field">{{ $c->description }}</textarea></x-field>
          <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked($c->active) class="accent-brand-700"> Active (shown on enrollment form)</label>
          <x-submit variant="secondary" size="sm">Save course</x-submit>
        </x-form>
        <div class="space-y-3">
          <p class="text-sm font-medium">Fee plans</p>
          @foreach ($c->feePlans->concat([null]) as $i => $p)
            <x-form action="/fee-plans" :id="'plan-' . ($p?->id ?? 'new-' . $c->id)" class="grid grid-cols-2 gap-2 rounded-xl border border-sand-200 p-3 sm:grid-cols-6">
              <input type="hidden" name="id" value="{{ $p?->id }}"><input type="hidden" name="courseId" value="{{ $c->id }}">
              <input name="name" class="field col-span-2" value="{{ $p?->name }}" placeholder="New plan name" aria-label="Plan name" required>
              <select name="billingType" class="field" aria-label="Billing"><option value="MONTHLY" @selected(($p?->billing_type ?? 'MONTHLY') === 'MONTHLY')>Monthly</option><option value="PER_CLASS" @selected($p?->billing_type === 'PER_CLASS')>Per class</option></select>
              <input name="amount" type="number" step="0.01" min="0" class="field" value="{{ $p ? $p->amount_cents / 100 : '' }}" placeholder="Amount" aria-label="Amount" required>
              <select name="currency" class="field" aria-label="Currency">@foreach ($currencies as $cc)<option @selected(($p?->currency ?? $cur) === $cc)>{{ $cc }}</option>@endforeach</select>
              <input name="classesPerMonth" type="number" min="0" class="field" value="{{ $p?->classes_per_month ?? 12 }}" title="Classes per month" aria-label="Classes per month">
              <label class="col-span-2 flex items-center gap-2 text-xs sm:col-span-4"><input type="checkbox" name="active" value="1" @checked($p?->active ?? true) class="accent-brand-700"> Active @if ($p)<span class="text-ink-500">· {{ $F::money($p->amount_cents, $p->currency) }} {{ $p->billing_type === 'MONTHLY' ? 'per month' : 'per class' }}</span>@endif</label>
              <x-submit size="sm" :variant="$p ? 'outline' : 'secondary'" class="col-span-2">{{ $p ? 'Save' : 'Add plan' }}</x-submit>
            </x-form>
          @endforeach
        </div>
      </div>
    </div>
  @endforeach
  <div class="card rounded-2xl">
    <x-card-header title="Add a course" />
    <x-form action="/courses" id="course-new" class="grid gap-3 p-5 sm:grid-cols-4">
      <input name="name" class="field" placeholder="Course name" aria-label="Course name" required>
      <input name="nameUr" class="field" placeholder="Urdu name" aria-label="Urdu name" dir="rtl">
      <select name="kind" class="field" aria-label="Course type">@foreach ($KINDS as $k)<option value="{{ $k }}">{{ $F::label($k) }}</option>@endforeach</select>
      <input type="hidden" name="active" value="1">
      <x-submit>Add course</x-submit>
      <textarea name="description" class="field sm:col-span-4" placeholder="Description" aria-label="Description" rows="2"></textarea>
    </x-form>
  </div>
</div>
@endsection
