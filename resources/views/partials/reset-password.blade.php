{{--
  Super admin: change a student's, parent's or teacher's password.
  $person: the account · $label: button text (optional) · $size: 'sm' for a small button (optional)
--}}
@php($fid = 'reset-' . $person->id)
@php($reopen = session('form') === $fid && session('error'))
@php($who = \App\Support\Fmt::label($person->role))
<div x-data="{ open: {{ $reopen ? 'true' : 'false' }}, mode: '{{ $reopen ? 'set' : 'generate' }}' }" class="inline-block" @keydown.escape.window="open = false">
  <button type="button" @click="open = true" class="btn btn-outline {{ ($size ?? null) === 'sm' ? 'btn-sm' : '' }}"><x-icon name="key-round" /> {{ $label ?? 'Change password' }}</button>

  {{-- Moved to <body> so no parent element can clip or offset the overlay. --}}
  <template x-teleport="body">
  <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-ink-900/40 p-4 sm:items-center" @click.self="open = false">
    <div class="card w-full max-w-md rounded-2xl p-6 text-start shadow-xl" role="dialog" aria-modal="true" aria-labelledby="{{ $fid }}-title">
      <div class="flex items-start gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-icon name="key-round" class="h-5 w-5" /></span>
        <div class="min-w-0">
          <h2 id="{{ $fid }}-title" class="font-display text-lg font-semibold text-ink-900">Change password</h2>
          <p class="truncate text-sm text-ink-500">{{ $person->name }} · {{ $who }} · {{ $person->email }}</p>
        </div>
      </div>

      <x-form :action="'/people/' . $person->id . '/reset-password'" :id="$fid" class="mt-5 space-y-4">
        <div class="space-y-2">
          <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-sand-300 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
            <input type="radio" name="mode" value="generate" x-model="mode" class="mt-1 accent-brand-700">
            <span><span class="block text-sm font-medium text-ink-900">Create a temporary password <span class="font-normal text-ink-500">· recommended</span></span>
              <span class="text-xs text-ink-500">Easy to read out on WhatsApp. They choose their own when they sign in.</span></span>
          </label>
          <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-sand-300 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
            <input type="radio" name="mode" value="set" x-model="mode" class="mt-1 accent-brand-700">
            <span><span class="block text-sm font-medium text-ink-900">Type a new password</span>
              <span class="text-xs text-ink-500">When you've agreed a password with them.</span></span>
          </label>
        </div>

        <div x-show="mode === 'set'" x-cloak class="space-y-3">
          <label class="block space-y-1.5"><span class="label">New password</span>
            <input name="password" type="password" class="field" minlength="8" autocomplete="new-password" :required="mode === 'set'" :disabled="mode !== 'set'">
            <span class="block text-xs text-ink-500">At least 8 characters.</span>
          </label>
          <label class="block space-y-1.5"><span class="label">Type it again</span>
            <input name="password_confirmation" type="password" class="field" minlength="8" autocomplete="new-password" :required="mode === 'set'" :disabled="mode !== 'set'">
          </label>
          <label class="flex items-start gap-2 text-sm text-ink-700">
            <input type="checkbox" name="mustChange" value="1" checked class="mt-0.5 accent-brand-700" :disabled="mode !== 'set'">
            <span>Ask them to choose their own password when they next sign in</span>
          </label>
        </div>

        <p class="flex items-start gap-2 rounded-lg bg-sand-50 p-3 text-xs text-ink-700"><x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0" /> The old password stops working now and {{ $person->firstName() ?: $person->name }} is signed out on every device. You'll see the new details once, ready to send.</p>

        <div class="flex justify-end gap-2 pt-1">
          <button type="button" @click="open = false" class="btn btn-ghost">Cancel</button>
          <button type="submit" class="btn btn-primary">Change password</button>
        </div>
      </x-form>
    </div>
  </div>
  </template>
</div>
