@php $tb = $c['tabbar']; @endphp
<nav class="tabbar" id="tabbar" aria-label="تنقل التطبيق">
  <span class="ind"></span>
  <a href="#home" data-tab="home" class="on"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z"/></svg>{{ $tb['home'] }}</a>
  <a href="#story" data-tab="story"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/></svg>{{ $tb['story'] }}</a>
  <a href="#products" data-tab="products"><svg viewBox="0 0 24 24"><path d="M12 2l9 5v10l-9 5-9-5V7z"/><path d="M12 22V12M21 7l-9 5-9-5"/></svg>{{ $tb['products'] }}</a>
  <a href="#quality" data-tab="quality"><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/></svg>{{ $tb['quality'] }}</a>
  <a href="#contact" data-tab="contact"><svg viewBox="0 0 24 24"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12z"/></svg>{{ $tb['contact'] }}</a>
</nav>