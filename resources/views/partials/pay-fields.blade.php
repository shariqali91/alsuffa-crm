{{-- Pay basis: per class hour, or a fixed monthly salary. One amount box whose meaning follows the choice. --}}
{{-- After an error, keep what was entered (for the form named $form). --}}
@php($O = fn ($n, $d) => isset($form) ? \App\Support\Ui::old($form, $n, $d) : $d)
@php($type = $O('payType', $payType ?? 'HOURLY'))
@php($r0 = $O('rate', ($rate ?? 0) ?: ''))
@php($s0 = $O('salary', ($salary ?? 0) ?: ''))
<div x-data="{ type: '{{ in_array($type, ['HOURLY', 'MONTHLY'], true) ? $type : 'HOURLY' }}', amounts: { HOURLY: @js((string) $r0), MONTHLY: @js((string) $s0) } }" class="{{ !empty($compact) ? 'flex flex-wrap items-end gap-2' : 'space-y-3' }}">
  <fieldset class="{{ !empty($compact) ? 'flex items-center gap-1 rounded-lg border border-sand-300 bg-white p-1' : 'grid grid-cols-2 gap-1 rounded-lg border border-sand-300 bg-white p-1' }}">
    <legend class="{{ !empty($compact) ? 'sr-only' : 'mb-1.5 text-sm font-medium text-ink-800' }}">Pay basis</legend>
    @foreach (['HOURLY' => 'Per hour', 'MONTHLY' => 'Fixed monthly salary'] as $v => $l)
      <label class="cursor-pointer rounded-md px-3 py-1.5 text-center text-sm text-ink-700 has-[:checked]:bg-brand-700 has-[:checked]:font-medium has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
        <input type="radio" name="payType" value="{{ $v }}" x-model="type" class="sr-only"> {{ $l }}
      </label>
    @endforeach
  </fieldset>
  <label class="{{ !empty($compact) ? 'block' : 'block space-y-1.5' }}">
    <span class="{{ !empty($compact) ? 'sr-only' : 'text-sm font-medium text-ink-800' }}" x-text="type === 'HOURLY' ? 'Rate per class hour ({{ $currency }})' : 'Monthly salary ({{ $currency }})'">Amount</span>
    <span class="relative block">
      <input :name="type === 'HOURLY' ? 'rate' : 'salary'" type="number" min="0" :step="type === 'HOURLY' ? '0.01' : '1'" required x-model="amounts[type]"
        :placeholder="type === 'HOURLY' ? 'e.g. 800' : 'e.g. 60000'" :aria-label="type === 'HOURLY' ? 'Rate per class hour ({{ $currency }})' : 'Monthly salary ({{ $currency }})'"
        class="field {{ !empty($compact) ? 'w-44' : '' }} pe-20">
      <span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-xs text-ink-500">{{ $currency }} / <span x-text="type === 'HOURLY' ? 'hour' : 'month'"></span></span>
    </span>
  </label>
  @if (empty($compact))<p class="text-xs text-ink-500" x-text="type === 'HOURLY' ? 'Payroll pays hours taught × this rate each month.' : 'Payroll pays this fixed amount each month, whatever the hours.'"></p>@endif
</div>
