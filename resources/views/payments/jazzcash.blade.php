<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Redirecting to JazzCash…</title></head>
<body onload="document.forms[0].submit()">
  <p style="font-family:sans-serif">Redirecting to JazzCash…</p>
  <form method="POST" action="{{ $url }}">
    @foreach ($fields as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <noscript><button>Continue</button></noscript>
  </form>
</body></html>
