@php
    $v = $c['vision'];
    $pillars = collect($v['pillars']);
    // The featured card is the mission: it is typed beside the vision instead of sitting in the grid.
    $mission = $pillars->first(fn ($p) => ! empty($p['featured']) && filled($p['text'] ?? null));
    $cards = $mission ? $pillars->reject(fn ($p) => $p === $mission)->values() : $pillars;
@endphp
<section class="mani dark" id="vision" data-sec="vision" data-t="{{ $v['title_short'] }}" data-pin="mani">
  <div class="sticky">
    <div class="wrap mani-wrap{{ $mission ? '' : ' solo' }}">
      <div class="mani-col mani-vision">
        <span class="kick">{{ $v['kicker'] }}</span>
        <p class="mani-txt tw" id="maniTxt" data-tw>{{ $t($v['text']) }}</p>
      </div>
      @if ($mission)
      <div class="mani-col mani-mission">
        <span class="kick">{{ $mission['title'] ?? '' }}</span>
        <p class="mani-msg tw" data-tw>{{ $t($mission['text']) }}</p>
      </div>
      @endif
      {{-- Controls sit in the grid: in normal flow, and outside the dimmed text columns. --}}
      <div class="tw-ctl" id="twCtl" hidden
           data-enable="{{ $v['sound_enable'] }}" data-on="{{ $v['sound_on'] }}" data-off="{{ $v['sound_off'] }}">
        <button type="button" class="tw-btn" id="twSound" aria-pressed="true"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="sp" d="M4 9v6h4l5 4V5L8 9z"/><path class="sw" d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/><path class="sx" d="M16 9l5 6M21 9l-5 6"/></svg><span></span></button>
        <button type="button" class="tw-btn" id="twReplay"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.6-5.9M4 4v4h4"/></svg><span>{{ $v['replay'] }}</span></button>
      </div>
    </div>
  </div>
</section>
<section class="dark" style="padding-bottom:clamp(70px,9vw,120px)" data-sec="vision" data-t="{{ $v['title_short'] }}">
  <div class="wrap pillars" style="--n:{{ min(3, max(1, $cards->count())) }}">
    @foreach ($cards as $i => $pil)
    <article class="pil {{ ! empty($pil['featured']) ? 'vision' : '' }}" data-rv @if ($i > 0) style="--d:{{ $i * .1 }}s" @endif>
      <svg class="ico" viewBox="0 0 74 74"><x-home.icon set="pillar" :name="$pil['icon'] ?? 'factory'" :featured="! empty($pil['featured'])" /></svg>
      <h3>{{ $pil['title'] ?? '' }}</h3>
      <p>{{ $pil['text'] ?? '' }}</p>
    </article>
    @endforeach
  </div>
</section>
