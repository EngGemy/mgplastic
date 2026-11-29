@php $h = $c['hero']; @endphp
<section class="hero dark" id="home" data-sec="home" data-t="{{ $h['title_short'] }}">
  <div class="wrap">
    <div class="h-copy">
      <span class="h-tag"><b class="ltr">{{ $h['badge'] }}</b> {{ $h['tag'] }}</span>
      <h1><span class="ln"><span>{{ $h['line1'] }}</span></span><span class="ln"><span>{{ $h['line2'] }}</span></span></h1>
      <p class="lead h-sub">{{ $t($h['sub']) }}</p>
      <div class="h-cta">
        <a class="btn b-main" href="{{ $h['cta1_url'] }}">{{ $h['cta1_text'] }} <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M15 6l-6 6 6 6"/></svg></a>
        <a class="btn b-glass" href="{{ $h['cta2_url'] }}">{{ $h['cta2_text'] }}</a>
      </div>
      <div class="h-stats">
        @foreach ($h['stats'] as $stat)
        <div><b class="ltr">{{ $stat['prefix'] ?? '' }}<span data-count="{{ (int) ($stat['value'] ?? 0) }}">0</span></b><span>{{ $stat['label'] ?? '' }}</span></div>
        @endforeach
      </div>
    </div>
    <div class="stage" id="stage" aria-label="{{ $h['stage_label'] }}">
      <div class="ghost"><span>{{ $h['ghost'] }}</span></div>
      <div class="floor"></div>
      <div class="orbit" id="orbit"></div>
      <div class="hint-drag"><i></i> {{ $h['drag_hint'] }}</div>
    </div>
  </div>
</section>