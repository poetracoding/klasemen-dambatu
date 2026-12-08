@extends('errors.layout')

@section('title', 'Gangguan Server (500)')
@section('accent', 'rose')
@section('badge', 'ERROR 500 · SERVER ERROR')
@section('code', '500')
@section('heading', 'Terjadi Gangguan pada Server')
@section('footer_right', 'Kode Status: 500')

@section('illustration')
<svg width="88" height="88" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <circle cx="48" cy="48" r="42" fill="rgba(225, 29, 72, 0.10)" stroke="#f43f5e" stroke-width="2"/>
    <rect x="27" y="30" width="42" height="14" rx="4" fill="rgba(225, 29, 72, 0.14)" stroke="#e11d48" stroke-width="2.6"/>
    <rect x="27" y="50" width="42" height="14" rx="4" fill="rgba(225, 29, 72, 0.14)" stroke="#e11d48" stroke-width="2.6"/>
    <circle cx="34" cy="37" r="2" fill="#e11d48"/>
    <circle cx="34" cy="57" r="2" fill="#e11d48"/>
    <line x1="56" y1="37" x2="62" y2="37" stroke="#e11d48" stroke-width="2.6" stroke-linecap="round"/>
    <line x1="56" y1="57" x2="62" y2="57" stroke="#e11d48" stroke-width="2.6" stroke-linecap="round"/>
</svg>
@endsection

@section('message')
    Maaf, terjadi gangguan teknis sementara pada server kami. Data klasemen, jadwal, dan pertandingan tetap tersimpan dengan aman.
@endsection

@section('extra')
    <div class="err-tips">
        <strong>Yang dapat Anda lakukan:</strong> Tunggu beberapa detik lalu muat ulang halaman. Jika kendala terus berlanjut, silakan hubungi panitia turnamen.
    </div>
@endsection
