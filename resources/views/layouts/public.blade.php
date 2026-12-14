<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title') - Absensi PKL</title><meta name="description" content="@yield('description')">@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body><a href="#main" class="skip">Lewati ke konten utama</a>
<header class="public-header"><a class="brand" href="/"><span class="brand-mark"><x-icon name="logs"/></span>Absensi PKL</a>
<nav aria-label="Halaman informasi"><a href="{{ route('guide') }}" @if(request()->routeIs('guide')) aria-current="page" @endif>Panduan penggunaan</a><a href="{{ route('privacy') }}" @if(request()->routeIs('privacy')) aria-current="page" @endif>Kebijakan privasi</a><a class="button secondary" href="{{ auth()->check() ? url('/') : route('login') }}">{{ auth()->check() ? 'Ke dashboard' : 'Masuk' }}</a></nav></header>
<main class="public-main" id="main">@yield('content')</main>
<footer class="public-footer"><p class="footer">Absensi PKL - Waktu mengikuti Asia/Jakarta (WIB)</p></footer>
</body></html>
