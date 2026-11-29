@php $s = $c['story']; $panels = $s['panels']; $sr = $s['showroom']; @endphp
<section class="story" id="story" data-sec="story" data-t="{{ $s['title_short'] }}" data-pin="story">
  <div class="sticky">
    <div class="s-track" id="sTrack">
      @foreach ($panels as $panel)
      @php $year = (string) ($panel['year'] ?? ''); @endphp
      <div class="panel">
        <div class="wrap">
          <div class="yr" data-yr>@if (preg_match('/^\d+$/', $year)){{ $year }}@else<span class="ltr">{{ $year }}</span>@endif<em>{{ $year }}</em></div>
          <div class="p-txt">
            <span class="kick">{{ $panel['kicker'] ?? '' }}</span>
            <h3>{{ $t($panel['title'] ?? '') }}</h3>
            <p>{{ $panel['text'] ?? '' }}</p>
            <div class="chipz">@foreach (($panel['chips'] ?? []) as $chip)<span @if (! empty($chip['border'])) style="border-color:{{ $chip['border'] }}" @endif>{{ $chip['text'] ?? '' }}</span>@endforeach</div>
          </div>
        </div>
        @foreach (($panel['images'] ?? []) as $pi)
        @if ($u = $img($pi['image'] ?? null))
        <img class="p-prod" src="{{ $u }}" alt="" style="{{ $pi['style'] ?? '' }}" data-par="{{ $pi['par'] ?? 1 }}">
        @endif
        @endforeach
      </div>
      @endforeach
      <div class="panel p-final">
        <div class="showroom" id="showroom"><img src="{{ $img($sr['image']) }}" alt="{{ $sr['alt'] }}"></div>
        <div class="sr-cap"><div class="wrap">
          <span class="kick" style="color:#8FE3B0">{{ $sr['kicker'] }}</span>
          <h3>{{ $sr['title'] }}</h3>
          <p>{{ $t($sr['text']) }}</p>
        </div></div>
      </div>
    </div>
    <div class="s-prog" id="sProg">@for ($i = 0; $i <= count($panels); $i++)<i><b></b></i>@endfor</div>
  </div>
</section>