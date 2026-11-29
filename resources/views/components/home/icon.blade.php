@props(['set', 'name', 'featured' => false])
@switch($set.'.'.$name)
{{-- Vision pillars (viewBox 74) --}}
@case('pillar.eye')
<path class="s1 anim" d="M6 37s11-20 31-20 31 20 31 20-11 20-31 20S6 37 6 37z" @if($featured) style="stroke:#fff" @endif/><circle class="s2 anim" cx="37" cy="37" r="9" @if($featured) style="stroke:#9FE9BF" @endif/>
@break
@case('pillar.factory')
<path class="s1 anim" d="M10 60V30l14 9V30l14 9V20h26v40z"/><path class="s2 anim" d="M10 60h54"/>
@break
@case('pillar.plumber')
<circle class="s1 anim" cx="28" cy="24" r="10"/><path class="s1 anim" d="M10 60c0-11 8-17 18-17s18 6 18 17"/><path class="s2 anim" d="M48 34l6 6 12-13"/>
@break
@case('pillar.shield')
<path class="s1 anim" d="M37 8l24 10v16c0 16-10 26-24 32C23 60 13 50 13 34V18z"/><path class="s2 anim" d="M26 36l8 8 15-16"/>
@break
@case('pillar.globe')
<circle class="s1 anim" cx="37" cy="37" r="26"/><path class="s2 anim" d="M11 37h52M37 11c-14 14-14 38 0 52M37 11c14 14 14 38 0 52"/>
@break
{{-- Network chain nodes (viewBox 24) --}}
@case('node.factory')
<path d="M3 21V10l6 4v-4l6 4V5h6v16z"/>
@break
@case('node.truck')
<rect x="1" y="7" width="14" height="10" rx="1"/><path d="M15 10h4l3 3v4h-7"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>
@break
@case('node.store')
<path d="M3 9l2-5h14l2 5M3 9v11h18V9M3 9h18M9 20v-6h6v6"/>
@break
@case('node.wrench')
<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>
@break
@case('node.user')
<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>
@break
{{-- Portals (viewBox 24) --}}
@case('portal.truck')
<rect x="1" y="7" width="14" height="10" rx="1"/><path d="M15 10h4l3 3v4h-7"/>
@break
@case('portal.store')
<path d="M3 9l2-5h14l2 5M3 9v11h18V9M3 9h18"/>
@break
@case('portal.user')
<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>
@break
@case('portal.shield')
<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>
@break
@case('portal.factory')
<path d="M3 21V10l6 4v-4l6 4V5h6v16z"/>
@break
@case('portal.wrench')
<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>
@break
{{-- Certificate seal marks (viewBox 100) --}}
@case('seal.check')
<path d="M38 50l8 8 16-17" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round"/>
@break
@case('seal.leaf')
<path d="M50 36c-8 8-10 14-6 20 3 4 9 4 12 0 4-6 2-12-6-20zM50 52v14" fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round"/>
@break
@case('seal.shield')
<path d="M50 34l13 6v9c0 9-6 15-13 18-7-3-13-9-13-18v-9z" fill="none" stroke="#fff" stroke-width="3.5" stroke-linejoin="round"/>
@break
{{-- Lab animations (viewBox 200x110) --}}
@case('lab.gauge')
<path d="M30 92a70 70 0 0 1 140 0" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="12" stroke-linecap="round"/><path d="M30 92a70 70 0 0 1 140 0" fill="none" stroke="url(#gg)" stroke-width="12" stroke-linecap="round" stroke-dasharray="220" stroke-dashoffset="40"/><defs><linearGradient id="gg"><stop offset="0" stop-color="#1FA853"/><stop offset="1" stop-color="#3D7BFF"/></linearGradient></defs><line class="needle" x1="100" y1="92" x2="100" y2="34" stroke="#fff" stroke-width="4" stroke-linecap="round"/><circle cx="100" cy="92" r="8" fill="#fff"/>
@break
@case('lab.press')
<g class="press"><rect x="60" y="4" width="80" height="14" rx="4" fill="#8FB4FF"/><rect x="94" y="0" width="12" height="8" fill="#8FB4FF"/></g><g class="squash"><rect x="72" y="36" width="56" height="60" rx="10" fill="none" stroke="#fff" stroke-width="5"/></g><rect x="50" y="98" width="100" height="8" rx="4" fill="rgba(255,255,255,.3)"/>
@break
@case('lab.flask')
<path d="M86 8h28M90 8v30l-26 52a8 8 0 0 0 7 12h58a8 8 0 0 0 7-12l-26-52V8" fill="none" stroke="#fff" stroke-width="4" stroke-linejoin="round"/><path d="M72 76h56l8 16a6 6 0 0 1-5 8H69a6 6 0 0 1-5-8z" fill="#1FA853" opacity=".8"/><circle class="bub" cx="92" cy="84" r="4" fill="#9FE9BF"/><circle class="bub" cx="108" cy="88" r="3" fill="#9FE9BF" style="animation-delay:.8s"/><circle class="bub" cx="100" cy="80" r="3.5" fill="#9FE9BF" style="animation-delay:1.6s"/>
@break
@case('lab.stretch')
<rect class="armL" x="18" y="38" width="22" height="34" rx="5" fill="#8FB4FF"/><rect class="armR" x="160" y="38" width="22" height="34" rx="5" fill="#8FB4FF"/><rect class="stretch" x="60" y="47" width="80" height="16" rx="8" fill="none" stroke="#fff" stroke-width="4"/><path d="M40 55h20M140 55h20" stroke="#fff" stroke-width="4"/>
@break
@endswitch