<header class="top" id="top">
  <div class="wrap">
    <a class="brand" href="#home" aria-label="{{ $c['brand']['name'] }} — {{ $c['tabbar']['home'] }}"><i><img src="{{ $logoUrl }}" alt=""></i><span><b>{{ $c['brand']['name'] }}</b><small>{{ $c['brand']['sub'] }}</small></span></a>
    <span class="m-title" id="mTitle">{{ $c['hero']['title_short'] }}</span>
    <nav class="nav" aria-label="القائمة">
      @foreach ($c['nav'] as $id => $label)
      <a href="#{{ $id }}" data-n="{{ $id }}">{{ $label }}</a>
      @endforeach
    </nav>
    <a class="btn b-main" href="{{ $c['brand']['cta_url'] }}">{{ $c['brand']['cta_text'] }}</a>
    <div class="m-act">
      <a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="واتساب"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12z"/></svg></a>
    </div>
  </div>
</header>