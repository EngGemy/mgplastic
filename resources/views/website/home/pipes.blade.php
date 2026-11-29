@php $slides = $c['pipes']['slides']; @endphp
<section class="pipes" data-sec="products" data-t="{{ $c['pipes']['title_short'] }}" data-light data-pin="pipes">
  <div class="sticky"><div class="wrap">
    <div class="pp-txt">
      @foreach ($slides as $i => $s)
      <div class="pp {{ $i === 0 ? 'on' : '' }}">
        <span class="tagc" style="background:{{ $s['tag_bg'] ?? '#E2B33C' }};color:{{ $s['tag_fg'] ?? '#FFFFFF' }}">{{ $s['tag'] ?? '' }}</span>
        <h3>{{ $s['title'] ?? '' }}</h3>
        <p>{{ $t($s['text'] ?? '') }}</p>
        <ul>@foreach (($s['chips'] ?? []) as $chip)<li>{{ $t($chip['text'] ?? '') }}</li>@endforeach</ul>
      </div>
      @endforeach
      <div class="pp-dots" id="ppDots">@foreach ($slides as $i => $s)<i class="{{ $i === 0 ? 'on' : '' }}"></i>@endforeach</div>
    </div>
    <div class="pp-stage">
      <div class="pp-ring"></div>
      @foreach ($slides as $i => $s)
      <div class="pp-img {{ $i === 0 ? 'on' : '' }}"><img src="{{ $img($s['image'] ?? null) }}" alt="{{ $s['alt'] ?? '' }}">@foreach (($s['callouts'] ?? []) as $co)<span class="callout" style="{{ $co['style'] ?? '' }}"><i style="background:{{ $co['dot'] ?? '#E2B33C' }}@if (! empty($co['border'])) ;border:2px solid #ccd @endif"></i>{{ $co['text'] ?? '' }}</span>@endforeach</div>
      @endforeach
    </div>
  </div></div>
</section>