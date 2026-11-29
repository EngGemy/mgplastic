@php $m = $c['map']; @endphp
<section class="map dark" id="map" data-sec="map" data-t="{{ $m['title_short'] }}">
  <div class="wrap map-grid">
    <div>
      <span class="kick" data-rv>{{ $m['kicker'] }}</span>
      <h2 data-rv style="--d:.08s;margin-top:12px">{{ $t($m['title']) }}</h2>
      <p class="lead" data-rv style="--d:.16s">{{ $m['lead'] }}</p>
      <div class="mcard" aria-live="polite">
        <small id="mK"></small>
        <h3 id="mN"></h3>
        <p id="mP"></p>
        <a class="btn b-main" id="mB" href="{{ $wa }}" target="_blank" rel="noopener">{{ $m['button'] }}</a>
      </div>
    </div>
    <div>
      <svg id="libya" viewBox="0 0 670 590" role="img" aria-label="{{ $m['map_label'] }}">
        <defs>
          <linearGradient id="lyg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#173E86"/><stop offset="1" stop-color="#0C2557"/></linearGradient>
          <linearGradient id="rg"><stop offset="0" stop-color="#6FE3A1"/><stop offset="1" stop-color="#5B8DFF"/></linearGradient>
          <pattern id="dg" width="14" height="14" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="rgba(255,255,255,.06)"/></pattern>
        </defs>
        <rect width="670" height="590" fill="url(#dg)"/>
        <text x="370" y="72" text-anchor="middle" style="font:600 15px var(--fd);fill:rgba(255,255,255,.3)">{{ $m['sea_label'] }}</text>
        <path class="ly" id="ly"/>
        <g id="routes"></g><g id="trucks"></g><g id="cities"></g>
      </svg>
      <div class="cchips" id="cchips"></div>
    </div>
  </div>
</section>