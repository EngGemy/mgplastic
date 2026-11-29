@php $v = $c['vision']; @endphp
<section class="mani dark" id="vision" data-sec="vision" data-t="{{ $v['title_short'] }}" data-pin="mani">
  <div class="sticky"><div class="wrap">
    <span class="kick">{{ $v['kicker'] }}</span>
    <p class="mani-txt" id="maniTxt">{{ $t($v['text']) }}</p>
  </div></div>
</section>
<section class="dark" style="padding-bottom:clamp(70px,9vw,120px)" data-sec="vision" data-t="{{ $v['title_short'] }}">
  <div class="wrap pillars">
    @foreach ($v['pillars'] as $i => $pil)
    <article class="pil {{ ! empty($pil['featured']) ? 'vision' : '' }}" data-rv @if ($i > 0) style="--d:{{ $i * .1 }}s" @endif>
      <svg class="ico" viewBox="0 0 74 74"><x-home.icon set="pillar" :name="$pil['icon'] ?? 'factory'" :featured="! empty($pil['featured'])" /></svg>
      <h3>{{ $pil['title'] ?? '' }}</h3>
      <p>{{ $pil['text'] ?? '' }}</p>
    </article>
    @endforeach
  </div>
</section>