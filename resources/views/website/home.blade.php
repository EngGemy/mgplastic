@extends('layouts.home')

@section('title', $c['seo']['title'])
@section('description', $c['seo']['description'])

@section('content')
@php
    $t = fn ($s) => \App\Support\HomeText::html($s);
    $img = fn ($p) => \App\Support\HomeImage::url($p);
    $plain = fn ($s) => \App\Support\HomeText::plain($s);
    $wa = 'https://wa.me/'.$whatsapp;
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
@include('website.home.network')
@include('website.home.app')
@include('website.home.contact')
</main>

@include('website.home.footer')
@include('website.home.tabbar')
@include('website.home.sheet')
@endsection

@push('scripts')
<script>window.MG_HOME = @json($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);</script>
<script src="{{ asset('js/home.js') }}?v={{ @filemtime(public_path('js/home.js')) }}"></script>
@endpush