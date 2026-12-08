@extends('errors.layout')

@section('title', 'Akses Terbatas (402)')
@section('accent', 'amber')
@section('badge', 'ERROR 402 · RESTRICTED')
@section('code', '402')
@section('heading', 'Akses Terbatas')
@section('footer_right', 'Kode Status: 402')

@section('illustration')
<svg width="88" height="88" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(245, 158, 11, 0.12)" stroke="#f59e0b" stroke-width="2"/>
    <rect x="26" y="34" width="44" height="28" rx="6" stroke="#d97706" stroke-width="3" fill="rgba(245, 158, 11, 0.14)"/>
    <line x1="26" y1="43" x2="70" y2="43" stroke="#d97706" stroke-width="3"/>
</svg>
@endsection

@section('message')
    Permintaan ini saat ini dibatasi oleh sistem. Silakan kembali ke halaman utama portal turnamen.
@endsection
