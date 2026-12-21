<!doctype html>
<html><head><meta charset="utf-8"><title>{{ $docTitle }}</title>
<style>
  @page { margin: 0 0 60px 0; }
  * { font-family: 'DejaVu Sans', sans-serif; }
  body { margin: 0; font-size: 10px; color: #1d2233; }
  .header { background: #252c41; padding: 20px 36px; }
  .header table { width: 100%; border-collapse: collapse; }
  .brand { color: #fff; font-size: 15px; font-weight: bold; }
  .brandsub { color: #cfa83f; font-size: 7px; letter-spacing: 2px; margin-top: 2px; }
  .doctitle { color: #fff; font-size: 19px; font-weight: bold; text-align: right; }
  .docmeta { color: #c6cbdc; font-size: 9px; text-align: right; margin-top: 2px; }
  .gold { height: 3px; background: #cfa83f; }
  .body { padding: 22px 36px 10px; }
  .label { font-size: 7.5px; color: #6b7083; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; }
  h2 { font-size: 12px; color: #252c41; margin: 16px 0 8px; }
  table.t { width: 100%; border-collapse: collapse; }
  table.t th { font-size: 7.5px; color: #6b7083; text-transform: uppercase; text-align: left; padding: 6px; background: #fbf9f3; border-bottom: 1px solid #ece5d3; }
  table.t td { padding: 6px; border-bottom: 1px solid #ece5d3; vertical-align: top; }
  .r { text-align: right !important; }
  .box { background: #eef0f5; border-radius: 6px; padding: 12px; }
  .muted { color: #6b7083; }
  .footer { position: fixed; bottom: -40px; left: 36px; right: 36px; border-top: 1px solid #ece5d3; padding-top: 8px; font-size: 7.5px; color: #6b7083; }
</style></head>
<body>
  <div class="footer">{{ $a['name'] }} · {{ $a['email'] }} · {{ $a['phone'] }} · {{ $a['website'] }}</div>
  <div class="header"><table><tr>
    <td style="width:60%"><table><tr>
      <td style="width:62px"><img src="{{ $logo }}" style="height:50px"></td>
      <td><div class="brand">{{ $a['name'] }}</div><div class="brandsub">ONLINE QURAN AND ISLAMIC STUDIES</div></td>
    </tr></table></td>
    <td><div class="doctitle">{{ $docTitle }}</div>@foreach ($meta as $m)<div class="docmeta">{{ $m }}</div>@endforeach</td>
  </tr></table></div>
  <div class="gold"></div>
  <div class="body">@yield('content')</div>
</body></html>
