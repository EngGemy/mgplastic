@php $a = $c['app']; $ph = $a['home']; $mp = $a['map_phone']; $w = $a['wallet']; @endphp
<section class="app" id="app" data-sec="app" data-t="{{ $a['title_short'] }}" data-pin="app">
  <div class="sticky">
    <div class="wrap app-head">
      <span class="kick" style="justify-content:center">{{ $a['kicker'] }}</span>
      <h2 style="margin-top:12px">{{ $a['title'] }}</h2>
      <p class="lead">{{ $a['lead'] }}</p>
    </div>
    <div class="phones" id="phones">
      <div class="ph" data-ph="0"><div class="ph-body"><div class="scr">
        <div class="sb"><span>9:41</span><span>●●● ▮</span></div>
        <div class="a-top"><small>{{ $ph['greeting'] }}</small><h5>{{ $ph['heading'] }}</h5></div>
        <div class="a-cta"><b>{{ $ph['cta_title'] }}</b><span>{{ $ph['cta_sub'] }}</span><br><span class="go">{{ $ph['cta_btn'] }}</span></div>
        <div class="a-sec">{{ $ph['services_title'] }}</div>
        <div class="svc">@foreach (array_slice($ph['services'], 0, 4) as $svc)<div><i></i>{{ $svc }}</div>@endforeach</div>
        <div class="a-sec">{{ $ph['stores_title'] }}</div>
        @foreach ($ph['stores'] as $store)
        <div class="store-row"><img src="{{ $img($store['image'] ?? null) }}" alt=""><div><b>{{ $store['title'] ?? '' }}</b><span>{{ $store['sub'] ?? '' }}</span></div><em>{{ $store['distance'] ?? '' }}</em></div>
        @endforeach
        <div class="tabs-a"><i class="on"></i><i></i><i></i><i></i></div>
      </div></div></div>
      <div class="ph" data-ph="1"><div class="ph-body"><div class="scr">
        <div class="sb"><span>9:41</span><span>●●● ▮</span></div>
        <div class="amap">
          <svg viewBox="0 0 200 400" preserveAspectRatio="xMidYMid slice"><path d="M-10 120 L210 90 M-10 260 L210 300 M60 -10 L90 410 M150 -10 L130 410" stroke="#fff" stroke-width="10"/><path d="M-10 190 L210 210 M20 -10 L10 410" stroke="#fff" stroke-width="5"/><rect x="100" y="140" width="40" height="50" rx="6" fill="#D4F0DE"/><rect x="20" y="300" width="30" height="40" rx="6" fill="#D4F0DE"/></svg>
          <span class="me"></span>
          <span class="pin-p" style="left:66%;top:28%"></span>
          <span class="pin-p" style="left:18%;top:56%;background:var(--blue)"></span>
          <div class="pcard2"><div class="r"><span class="av">{{ $mp['avatar'] }}</span><div><b>{{ $mp['name'] }}</b><span>{{ $mp['sub'] }}</span></div><div class="eta">{{ $mp['eta'] }}<small>{{ $mp['eta_unit'] }}</small></div></div><div class="bt">{{ $mp['btn'] }}</div></div>
        </div>
      </div></div></div>
      <div class="ph" data-ph="2"><div class="ph-body"><div class="scr">
        <div class="sb" style="background:var(--night);color:#fff"><span>9:41</span><span>●●● ▮</span></div>
        <div class="wal"><small>{{ $w['label'] }}</small><div class="bal"><span id="balN">0</span> <span>{{ $w['unit'] }}</span></div><div class="lyd">≈ <span class="ltr" id="balL">0.00</span> {{ $w['currency'] }}</div></div>
        <div class="scan"><i><svg viewBox="0 0 24 24"><path d="M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M4 12h16"/></svg></i><div><b>{{ $w['scan_title'] }}</b><br><span style="font-size:10px;color:var(--mute)">{{ $w['scan_sub'] }}</span></div></div>
        @foreach ($w['txs'] as $tx)
        <div class="tx"><img src="{{ $img($tx['image'] ?? null) }}" alt=""><div><b>{{ $tx['title'] ?? '' }}</b><span>{{ $tx['sub'] ?? '' }}</span></div><em class="ltr">{{ $tx['value'] ?? '' }}</em></div>
        @endforeach
        <div class="tabs-a"><i></i><i></i><i class="on"></i><i></i></div>
      </div></div></div>
    </div>
    <p class="demo">{{ $a['demo'] }}</p>
    <div class="app-feat">@foreach ($a['features'] as $f)<span>{{ $t($f['text'] ?? '') }}</span>@endforeach</div>
  </div>
</section>