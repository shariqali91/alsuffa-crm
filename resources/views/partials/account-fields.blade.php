<div class="grid gap-4 sm:grid-cols-2">
  <x-field label="Full name"><input name="name" class="field" value="{{ old('name', $user?->name) }}" required autocomplete="name"></x-field>
  @if ($user)<x-field label="Email" hint="Signed in with Google"><input class="field" value="{{ $user->email }}" disabled></x-field>
  @else<x-field label="Email"><input name="email" type="email" class="field" value="{{ old('email') }}" autocomplete="email" required></x-field>@endif
  @unless ($user)<x-field label="Password" hint="At least 8 characters"><input name="password" type="password" class="field" autocomplete="new-password" minlength="8" required></x-field>@endunless
  <x-field label="Phone / WhatsApp" :hint="!empty($phoneRequired) ? 'We arrange interviews on WhatsApp' : null"><input name="phone" type="tel" class="field" value="{{ old('phone', $user?->phone) }}" autocomplete="tel" @if (!empty($phoneRequired)) required @endif></x-field>
  <x-field label="Country" hint="Fees are charged in your country's currency">
    <input name="country" list="country-list" class="field" value="{{ old('country', $user?->country) }}" autocomplete="country-name" required>
    <datalist id="country-list">@foreach (\App\Support\Currency::COUNTRY_SUGGESTIONS as $c)<option value="{{ $c }}"></option>@endforeach</datalist>
  </x-field>
  <x-field label="State / province" hint="Optional"><input name="region" class="field" value="{{ old('region', $user?->region) }}" autocomplete="address-level1"></x-field>
  <x-field label="Time zone">@include('partials.timezone-select', ['value' => old('timezone')])</x-field>
</div>
