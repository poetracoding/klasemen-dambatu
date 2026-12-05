@extends('errors.layout')

@section('title', 'Perlu Autentikasi (401)')
@section('accent', 'indigo')
@section('badge', 'ERROR 401 · UNAUTHORIZED')
@section('code', '401')
@section('heading', 'Perlu Masuk Terlebih Dahulu')
@section('footer_right', 'Kode Status: 401')

@section('illustration')
<svg width="88" height="88" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(79, 70, 229, 0.10)" stroke="#6366f1" stroke-width="2"/>
    <rect x="30" y="42" width="36" height="28" rx="7" fill="rgba(79, 70, 229, 0.14)" stroke="#4f46e5" stroke-width="3"/>
    <path d="M36 42V35C36 28.373 41.373 23 48 23C54.627 23 60 28.373 60 35V42" stroke="#4f46e5" stroke-width="3" stroke-linecap="round"/>
    <circle cx="48" cy="54" r="3.5" fill="#4f46e5"/>
    <line x1="48" y1="57" x2="48" y2="62" stroke="#4f46e5" stroke-width="3" stroke-linecap="round"/>
</svg>
@endsection

@section('message')
    Halaman atau tindakan ini memerlukan akun administrator yang terautentikasi. Silakan masuk terlebih dahulu untuk melanjutkan.
@endsection

@section('actions')
    <a href="/login" class="btn btn-primary">
        <span>Masuk Panel Admin</span>
    </a>
    <a href="/" class="btn btn-secondary">
        <span>Kembali ke Beranda</span>
    </a>
@endsection
