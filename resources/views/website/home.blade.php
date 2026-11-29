@extends('layouts.home')

@section('title', $c['seo']['title'])
@section('description', $c['seo']['description'])

@section('content')
@php
    $t = fn ($s) => \App\Support\HomeText::html($s);
    $img = fn ($p) => \App\Support\HomeImage::url($p);
    $plain = fn ($s) => \App\Support\HomeText::plain($s);
    $wa = 'https://wa.me/'.$whatsapp;
    $ver = static fn (string $file) => @filemtime(public_path($file)) ?: (@filemtime(__FILE__) ?: 1);
@endphp
@include('website.home.splash')
@include('website.home.header')

<main>
@include('website.home.hero')
@include('website.home.story')
@include('website.home.vision')
@include('website.home.products')
@include('website.home.pipes')
@include('website.home.quality')
@include('website.home.map')
@include('website.home.distributors')
@include('website.home.network')
@include('website.home.app')
@include('website.home.login')
@include('website.home.contact')
</main>

@include('website.home.footer')
@include('website.home.tabbar')
@include('website.home.sheet')
@endsection

@push('head')
<link rel="stylesheet" href="{{ asset('css/distributors.css') }}?v={{ $ver('css/distributors.css') }}">
@endpush

@push('scripts')
<script>window.MG_HOME = @json($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);</script>
<script src="{{ asset('js/home-typewriter.js') }}?v={{ $ver('js/home-typewriter.js') }}"></script>
<script src="{{ asset('js/home.js') }}?v={{ $ver('js/home.js') }}"></script>
<script src="{{ asset('js/distributors.js') }}?v={{ $ver('js/distributors.js') }}"></script>
<script>
(function(){var m=document.getElementById('lgMenu');if(!m)return;var b=m.querySelector('.lg-btn');
b.addEventListener('click',function(e){e.stopPropagation();var o=m.classList.toggle('open');b.setAttribute('aria-expanded',o)});
document.addEventListener('click',function(e){if(!m.contains(e.target)){m.classList.remove('open');b.setAttribute('aria-expanded','false')}});
document.addEventListener('keydown',function(e){if(e.key==='Escape'){m.classList.remove('open');b.setAttribute('aria-expanded','false')}});})();
</script>
@endpush