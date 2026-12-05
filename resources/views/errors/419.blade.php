@extends('errors.layout')

@section('title', 'Sesi Kedaluwarsa (419)')
@section('accent', 'amber')
@section('badge', 'ERROR 419 · PAGE EXPIRED')
@section('code', '419')
@section('heading', 'Sesi Halaman Kedaluwarsa')
@section('footer_right', 'Kode Status: 419')

@section('illustration')
<svg width="88" height="88" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(245, 158, 11, 0.12)" stroke="#f59e0b" stroke-width="2"/>
    <circle cx="48" cy="48" r="21" fill="rgba(245, 158, 11, 0.14)" stroke="#d97706" stroke-width="3"/>
    <polyline points="48 36 48 49 57 54" stroke="#d97706" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@endsection

@section('message')
    Token keamanan formulir telah kedaluwarsa karena halaman dibuka terlalu lama tanpa aktivitas. Muat ulang halaman lalu kirim ulang formulir Anda.
@endsection

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.location.reload()">
        <span>Muat Ulang Halaman</span>
    </button>
    <a href="/" class="btn btn-secondary">
        <span>Kembali ke Beranda</span>
    </a>
@endsection
