@extends('errors.layout')

@section('title', 'Terlalu Banyak Permintaan (429)')
@section('accent', 'amber')
@section('badge', 'ERROR 429 · TOO MANY REQUESTS')
@section('code', '429')
@section('heading', 'Terlalu Banyak Permintaan')
@section('footer_right', 'Kode Status: 429')

@section('illustration')
<svg width="88" height="88" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(245, 158, 11, 0.12)" stroke="#f59e0b" stroke-width="2"/>
    <path d="M26 56C26 42.745 35.85 32 48 32C60.15 32 70 42.745 70 56" stroke="#d97706" stroke-width="3.2" stroke-linecap="round"/>
    <line x1="48" y1="56" x2="60" y2="41" stroke="#d97706" stroke-width="3.5" stroke-linecap="round"/>
    <circle cx="48" cy="56" r="4" fill="#d97706"/>
</svg>
@endsection

@section('message')
    @php
        $headers = isset($exception) && method_exists($exception, 'getHeaders') ? $exception->getHeaders() : [];
        $retryAfter = $headers['Retry-After'] ?? $headers['retry-after'] ?? null;
    @endphp
    Sistem mendeteksi terlalu banyak permintaan dalam waktu singkat untuk menjaga stabilitas server.
    @if ($retryAfter)
        Silakan tunggu sekitar <strong>{{ $retryAfter }} detik</strong> lalu coba kembali.
    @else
        Silakan tunggu beberapa saat sebelum mencoba kembali.
    @endif
@endsection

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.location.reload()">
        <span>Coba Lagi</span>
    </button>
    <a href="/" class="btn btn-secondary">
        <span>Kembali ke Beranda</span>
    </a>
@endsection
