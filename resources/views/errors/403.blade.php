@extends('errors.layout')

@section('title', 'Akses Ditolak (403)')
@section('accent', 'rose')
@section('badge', 'ERROR 403 · FORBIDDEN')
@section('code', '403')
@section('heading', 'Akses Ditolak')
@section('footer_right', 'Kode Status: 403')

@section('illustration')
<svg width="88" height="88" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(225, 29, 72, 0.10)" stroke="#f43f5e" stroke-width="2"/>
    <path d="M48 22L68 30V47C68 59.5 59.4 70.6 48 74C36.6 70.6 28 59.5 28 47V30L48 22Z" fill="rgba(225, 29, 72, 0.14)" stroke="#e11d48" stroke-width="3" stroke-linejoin="round"/>
    <line x1="40" y1="40" x2="56" y2="56" stroke="#e11d48" stroke-width="3.2" stroke-linecap="round"/>
    <line x1="56" y1="40" x2="40" y2="56" stroke="#e11d48" stroke-width="3.2" stroke-linecap="round"/>
</svg>
@endsection

@section('message')
    @php
        $customMsg = isset($exception) ? trim((string) $exception->getMessage()) : '';
    @endphp
    @if ($customMsg !== '' && strlen($customMsg) <= 180)
        {{ $customMsg }}
    @else
        Anda tidak memiliki izin untuk membuka halaman atau menjalankan aksi yang diminta.
    @endif
@endsection

@section('actions')
    <a href="/" class="btn btn-primary">
        <span>Kembali ke Beranda</span>
    </a>
    <button type="button" class="btn btn-secondary" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '/'; }">
        <span>Kembali</span>
    </button>
@endsection
