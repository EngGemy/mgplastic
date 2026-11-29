@php $q = $c['quality']; @endphp
<section class="qual dark" id="quality" data-sec="quality" data-t="{{ $q['title_short'] }}">
  <div class="wrap" style="text-align:center">
    <span class="kick" data-rv>{{ $q['kicker'] }}</span>
    <h2 data-rv style="--d:.08s;margin:14px auto 12px;max-width:18ch">{{ $q['title'] }}</h2>
    <p class="lead" data-rv style="--d:.16s;margin-inline:auto">{{ $q['lead'] }}</p>
  </div>
  <div class="certs" id="certs">
    @foreach ($q['certs'] as $i => $cert)
    <div class="cert" data-i="{{ $i }}"><div class="cert-in">
      <div class="cf front" style="--sd:{{ $i * 1.2 }}s"><svg class="seal" viewBox="0 0 100 100">@if ($i === 0)<defs><linearGradient id="sg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFE9A8"/><stop offset=".5" stop-color="#E2B33C"/><stop offset="1" stop-color="#B07F12"/></linearGradient></defs>@endif<path fill="url(#sg)" d="M50 4l8 9 12-3 3 12 12 3-3 12 9 8-9 8 3 12-12 3-3 12-12-3-8 9-8-9-12 3-3-12-12-3 3-12-9-8 9-8-3-12 12-3 3-12 12 3z"/><circle cx="50" cy="50" r="24" fill="none" stroke="#fff" stroke-width="2.5"/><x-home.icon set="seal" :name="$cert['icon'] ?? 'check'" /></svg><small>{{ $cert['small_top'] ?? '' }}</small><h4>{{ $cert['code'] ?? '' }}</h4><span class="sc">{{ $cert['scope'] ?? '' }}</span><div class="lines"><i></i><i></i><i></i></div><small>{{ $cert['small_bottom'] ?? '' }}</small></div>
      <div class="cf back"><h4>{{ $cert['back_title'] ?? '' }}</h4><p>{{ $cert['back_text'] ?? '' }}</p></div>
    </div></div>
    @endforeach
  </div>
  <p class="cert-hint">{{ $q['hint'] }}</p>
  <div class="wrap labs">
    @foreach ($q['labs'] as $i => $lab)
    <div class="lab" data-rv @if ($i > 0) style="--d:{{ $i * .08 }}s" @endif><svg viewBox="0 0 200 110"><x-home.icon set="lab" :name="$lab['anim'] ?? 'gauge'" /></svg><h3>{{ $lab['title'] ?? '' }}</h3><p>{{ $lab['text'] ?? '' }}</p></div>
    @endforeach
  </div>
</section>