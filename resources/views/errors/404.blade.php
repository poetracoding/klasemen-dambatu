@extends('errors.layout')

@section('title', 'Halaman Tidak Ditemukan (404)')
@section('accent', 'indigo')
@section('badge', 'ERROR 404 · NOT FOUND')
@section('code', '404')
@section('heading', 'Halaman Tidak Ditemukan')
@section('footer_right', 'Kode Status: 404')

@section('illustration')
<svg width="92" height="92" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(79, 70, 229, 0.10)" stroke="#6366f1" stroke-width="2" stroke-dasharray="5 5"/>
    <rect x="25" y="30" width="22" height="36" rx="5" transform="rotate(-10 25 30)" fill="rgba(79, 70, 229, 0.15)" stroke="#4f46e5" stroke-width="2.6"/>
    <circle cx="57" cy="48" r="16" fill="#ffffff" fill-opacity="0.7" stroke="#4f46e5" stroke-width="3"/>
    <line x1="69" y1="60" x2="77" y2="68" stroke="#4f46e5" stroke-width="3.5" stroke-linecap="round"/>
    <text x="57" y="53" text-anchor="middle" font-size="16" font-weight="800" fill="#4f46e5">?</text>
</svg>
@endsection

@section('message')
    Tautan yang Anda buka tidak tersedia, sudah kedaluwarsa, atau data pertandingan/berita yang dicari telah dipindahkan.
@endsection

@section('extra')
    <div class="err-pills">
        <a href="/klasemen" class="err-pill">Klasemen Liga</a>
        <a href="/jadwal" class="err-pill">Jadwal Pertandingan</a>
        <a href="/jadwal-hari" class="err-pill">Jadwal Hari Ini</a>
        <a href="/berita" class="err-pill">Berita Turnamen</a>
    </div>
@endsection

@section('actions')
    <a href="/" class="btn btn-primary">
        <span>Kembali ke Beranda</span>
    </a>
    <button type="button" class="btn btn-secondary" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '/'; }">
        <span>Halaman Sebelumnya</span>
    </button>
@endsection
