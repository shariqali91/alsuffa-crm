@extends('layouts.app', ['title' => 'Settings'])
@php($F = \App\Support\Fmt::class)
@php($a = $s['academy'])
@php($b = $s['billing'])
@section('content')
<x-page-header title="Settings" />
<div class="grid gap-6 lg:grid-cols-2">
  <div class="card rounded-2xl">
    <x-card-header title="Academy profile" />
    <x-form action="/settings/academy" id="academy" files class="space-y-3 p-5">
      <div class="flex items-center gap-4">
        @if ($a['logoUploadId'])<img src="/files/{{ $a['logoUploadId'] }}" alt="Academy logo" class="h-16 w-20 rounded-xl bg-brand-800 object-contain p-1">
        @else<span class="rounded-xl bg-brand-800 p-2"><x-logo variant="gold" class="h-12 w-auto" /></span>@endif
        <x-field label="Replace logo (optional)" hint="Use a light (white or gold) PNG: invoices and reports have a navy header." class="flex-1"><input name="logo" type="file" accept="image/png,image/jpeg" class="field"></x-field>
      </div>
      <div class="grid gap-3 sm:grid-cols-2">
        <x-field label="Name"><input name="name" class="field" value="{{ $a['name'] }}" required></x-field>
        <x-field label="Public email" hint="Shown on the website, invoices and emails"><input name="email" type="email" class="field" value="{{ $a['email'] }}" required></x-field>
        <x-field label="Academy inbox" hint="Where family replies and admin alerts are delivered"><input name="inboxEmail" type="email" class="field" value="{{ $a['inboxEmail'] }}" required></x-field>
        <x-field label="Phone"><input name="phone" class="field" value="{{ $a['phone'] }}"></x-field>
        <x-field label="Website"><input name="website" class="field" value="{{ $a['website'] }}"></x-field>
      </div>
      <x-field label="Tagline"><input name="tagline" class="field" value="{{ $a['tagline'] }}"></x-field>
      <x-field label="Address"><input name="address" class="field" value="{{ $a['address'] }}"></x-field>
      <div class="grid gap-3 sm:grid-cols-3">
        <x-field label="Billing currency"><input name="currency" class="field" value="{{ $a['currency'] }}" maxlength="3"></x-field>
        <x-field label="Payroll currency"><input name="payrollCurrency" class="field" value="{{ $a['payrollCurrency'] }}" maxlength="3"></x-field>
        <x-field label="Default time zone"><select name="defaultTimezone" class="field">@foreach ($F::TIMEZONES as $t)<option @selected($a['defaultTimezone'] === $t)>{{ $t }}</option>@endforeach</select></x-field>
      </div>
      <x-field label="Currencies offered" hint="Comma separated, e.g. USD, GBP, PKR"><input name="currencies" class="field" value="{{ implode(', ', $a['currencies']) }}"></x-field>
      <x-submit>Save</x-submit>
    </x-form>
  </div>

  <div class="space-y-6">
    <div class="card rounded-2xl">
      <x-card-header title="Integrations" subtitle="Keys are set in the .env file on the server, never in the database." />
      <div class="divide-y divide-sand-100 px-5 py-2">
        @foreach ([
          [(bool) $gst['mode'], 'Google Meet links', $gst['mode'] === 'workspace' ? "Google Workspace service account ({$gst['organizer']})" : ($gst['mode'] === 'gmail' ? "Connected as {$gst['organizer']}" : "Connect the academy's Google account below")],
          [$oauth, 'Sign in with Google', 'GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET'],
          [$jazzcash, 'JazzCash online checkout', 'JAZZCASH_MERCHANT_ID, JAZZCASH_PASSWORD, JAZZCASH_INTEGRITY_SALT'],
          [$mailOn, 'Email (your cPanel mailbox)', 'MAIL_MAILER=smtp, MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD'],
          [(bool) env('WHATSAPP_TOKEN'), 'WhatsApp reminders (optional)', 'WHATSAPP_TOKEN, WHATSAPP_PHONE_NUMBER_ID'],
        ] as [$ok, $label, $hint])
          <div class="flex items-start gap-3 py-2">
            @if ($ok)<x-icon name="circle-check" class="mt-0.5 h-5 w-5 text-emerald-600" />@else<x-icon name="circle-x" class="mt-0.5 h-5 w-5 text-ink-400" />@endif
            <div><p class="text-sm font-medium">{{ $label }}</p><p class="text-xs text-ink-500">{{ $hint }}</p></div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="card rounded-2xl" id="google">
      <x-card-header title="Google (Meet links and calendar invites)" subtitle="Every class is created on this account's calendar with its own Meet link, and invites go to the teacher, student and guardian." />
      <div class="space-y-4 p-5">
        @if ($gResult)<x-notice :tone="$gResult[0]">{{ $gResult[1] }}{{ $gAs ? " (signed in as $gAs)" : '' }}{{ $gLinks !== null ? " $gLinks upcoming class" . ($gLinks === '1' ? '' : 'es') . ' got a Meet link straight away.' : '' }}</x-notice>@endif
        @if ($sa)
          <p class="text-sm text-ink-700">Using the <strong>Google Workspace</strong> service account for <strong>{{ $gst['organizer'] }}</strong>, so recordings, transcripts and Gemini notes are available.</p>
        @else
          <x-form action="/settings/google-account" id="google-account" class="flex flex-wrap items-end gap-2">
            <x-field label="Academy Google account" class="min-w-64 flex-1"><input name="organizerEmail" type="email" class="field" value="{{ $s['google']['organizerEmail'] }}" required></x-field>
            <x-submit variant="outline">Save</x-submit>
          </x-form>
          @if ($gst['mode'] === 'gmail')
            <div class="flex flex-wrap items-center gap-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">
              <x-icon name="circle-check" class="h-5 w-5" />
              <span class="flex-1">Connected as <strong>{{ $gst['organizer'] }}</strong>{{ !empty($gst['connectedAt']) ? ' since ' . $F::date($gst['connectedAt'], 'UTC') : '' }}.</span>
              <x-form action="/settings/google-disconnect" id="google-disconnect" confirm="Disconnect the Google account? New classes won't get Meet links until it's connected again."><x-submit size="sm" variant="ghost">Disconnect</x-submit></x-form>
            </div>
          @else
            <div class="space-y-2">
              <a href="/settings/google/connect" class="btn {{ $oauth ? 'btn-primary' : 'pointer-events-none bg-sand-200 text-ink-400' }}">Connect {{ $s['google']['organizerEmail'] }}</a>
              @unless ($oauth)<p class="text-xs text-red-700">First set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in the .env file (see the setup guide).</p>@endunless
            </div>
          @endif
          <p class="text-xs text-ink-500">In Google Cloud, add <span class="font-mono">{{ url('/settings/google/callback') }}</span> and <span class="font-mono">{{ url('/auth/google/callback') }}</span> as authorised redirect URIs, and enable the Google Calendar API and Google Meet API. With a free Gmail account, Google doesn't provide automatic recording, transcripts or Gemini notes (they need a Google Workspace plan); classes still get Meet links and invites.</p>
        @endif
        @if ($missingLinks > 0)
          <div class="flex flex-wrap items-center gap-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
            <span class="flex-1"><strong>{{ $missingLinks }}</strong> upcoming class{{ $missingLinks === 1 ? ' has' : 'es have' }} no Meet link yet. {{ $gst['mode'] ? 'They are filled in automatically each day, or now:' : 'Connect the Google account above, or set each teacher’s Meet room on their page, and they get links automatically.' }}</span>
            @if ($gst['mode'])<x-form action="/settings/meet-links" id="meet-links"><x-submit size="sm">Create missing Meet links</x-submit></x-form>@endif
          </div>
        @endif
        <x-form action="/settings/google-test" id="google-test"><x-submit variant="outline" size="sm">Test Google connection</x-submit></x-form>
      </div>
    </div>

    <div class="card rounded-2xl">
      <x-card-header title="Billing" />
      <x-form action="/settings/billing" id="billing" class="grid gap-3 p-5 sm:grid-cols-2">
        <x-field label="Invoice due after (days)"><input name="invoiceDueDays" type="number" min="0" class="field" value="{{ $b['invoiceDueDays'] }}"></x-field>
        <x-field label="Sibling discount %"><input name="siblingDiscountPercent" type="number" min="0" max="100" class="field" value="{{ $b['siblingDiscountPercent'] }}"></x-field>
        <x-field label="Bank name"><input name="bankName" class="field" value="{{ $b['bankName'] }}"></x-field>
        <x-field label="Account title"><input name="accountTitle" class="field" value="{{ $b['accountTitle'] }}"></x-field>
        <x-field label="IBAN" class="sm:col-span-2"><input name="iban" class="field" value="{{ $b['iban'] }}"></x-field>
        <x-field label="JazzCash number"><input name="jazzcashNumber" class="field" value="{{ $b['jazzcashNumber'] }}"></x-field>
        <x-field label="Easypaisa number"><input name="easypaisaNumber" class="field" value="{{ $b['easypaisaNumber'] }}"></x-field>
        <x-field :label="'Exchange rates for the Finance page (value of 1 unit in ' . $a['currency'] . ')'" hint="Used only for reporting, e.g. PKR=0.0036. Update them when rates move." class="sm:col-span-2">
          <input name="exchangeRates" class="field" value="{{ collect($b['exchangeRates'])->map(fn ($v, $k) => "$k=$v")->join(', ') }}">
        </x-field>
        <x-submit class="sm:col-span-2 sm:w-fit">Save</x-submit>
      </x-form>
    </div>
  </div>

  <div class="card rounded-2xl">
    <x-card-header title="Recording consent and audit access" :subtitle="'Current version ' . $s['consent']['version'] . '. Editing the text creates a new version and asks everyone to accept again.'" />
    <x-form action="/settings/consent" id="consent" class="space-y-3 p-5">
      <textarea name="text" rows="7" class="field" aria-label="Recording consent text">{{ $s['consent']['text'] }}</textarea>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="teacherCanView" value="1" @checked($s['audit']['teacherCanView']) class="accent-brand-700"> Teachers can see recordings and audits of their own classes</label>
      <x-submit>Save</x-submit>
    </x-form>
  </div>
  <div class="card rounded-2xl">
    @php($ph = 'Placeholders: ' . implode(', ', array_map(fn ($x) => '{' . '{' . $x . '}' . '}', ['name', 'academy', 'url', 'title', 'time', 'reason', 'number', 'amount', 'due', 'note'])))
    <x-card-header title="Email templates" :subtitle="$ph" />
    <x-form action="/settings/templates" id="templates" class="max-h-[640px] space-y-5 overflow-y-auto p-5">
      @foreach ($s['emailTemplates'] as $k => $t)
        <div class="space-y-2">
          <p class="text-sm font-semibold">{{ $F::label(strtoupper(preg_replace('/([A-Z])/', '_$1', $k))) }}</p>
          <input name="{{ $k }}_subject" class="field" value="{{ $t['subject'] }}" aria-label="Subject">
          <textarea name="{{ $k }}_body" rows="3" class="field" aria-label="Body">{{ $t['body'] }}</textarea>
        </div>
      @endforeach
      <x-submit>Save templates</x-submit>
    </x-form>
  </div>
</div>
@endsection
