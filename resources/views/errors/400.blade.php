@extends('errors.layout')

@section('title', 'Permintaan Tidak Valid (400)')
@section('accent', 'amber')
@section('badge', 'ERROR 400 · BAD REQUEST')
@section('code', '400')
@section('heading', 'Permintaan Tidak Valid')
@section('footer_right', 'Kode Status: 400')

@section('illustration')
<svg width="88" height="88" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(245, 158, 11, 0.12)" stroke="#f59e0b" stroke-width="2" stroke-dasharray="6 5"/>
    <path d="M48 27L71 67H25L48 27Z" fill="rgba(245, 158, 11, 0.16)" stroke="#d97706" stroke-width="3" stroke-linejoin="round"/>
    <line x1="48" y1="41" x2="48" y2="53" stroke="#d97706" stroke-width="3.5" stroke-linecap="round"/>
    <circle cx="48" cy="60" r="2.2" fill="#d97706"/>
</svg>
@endsection

@section('message')
    Maaf, permintaan yang dikirim ke server tidak dapat diproses karena format tautan atau parameter tidak sesuai.
@endsection

@section('extra')
    <div class="err-tips">
        <strong>Saran penanganan:</strong> Periksa kembali alamat URL, kosongkan parameter yang diubah manual, atau kembali ke halaman sebelumnya lalu ulangi langkah Anda.
    </div>
@endsection

@section('actions')
    <a href="/" class="btn btn-primary">
        <span>Kembali ke Beranda</span>
    </a>
    <button type="button" class="btn btn-secondary" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '/'; }">
        <span>Halaman Sebelumnya</span>
    </button>
    <button type="button" class="btn btn-secondary" onclick="window.location.reload()">
        <span>Muat Ulang</span>
    </button>
@endsection
