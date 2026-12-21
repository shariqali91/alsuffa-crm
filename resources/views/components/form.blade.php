{{--
  A form posting to an action. Errors appear right under the form (and what the user typed is kept);
  success messages appear as a toast, since the form itself may be gone after success. `id` identifies the form when a page has several.
--}}
@props(['action', 'id' => null, 'method' => 'POST', 'confirm' => null, 'files' => false, 'message' => true])
@php($fid = $id ?? md5($action))
<form method="POST" action="{{ $action }}" @if($files) enctype="multipart/form-data" @endif @if($confirm) data-confirm="{{ $confirm }}" @endif {{ $attributes }}>
  @csrf
  @if (strtoupper($method) !== 'POST') @method($method) @endif
  <input type="hidden" name="_form" value="{{ $fid }}">
  {{ $slot }}
  @if ($message && session('form') === $fid)
    @if (session('error'))<p class="mt-2 w-full text-sm text-red-700" role="alert">{{ session('error') }}</p>@endif
  @endif
</form>
