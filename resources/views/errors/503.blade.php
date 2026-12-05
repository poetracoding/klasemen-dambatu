@extends('errors.layout')

@section('title', 'Mode Perawatan · Maintenance (503)')
@section('accent', 'crimson')

@section('badge')
    <span class="pulse-dot"></span>
    <span>MODE PERAWATAN · 503</span>
@endsection

@section('code', '503')
@section('heading', 'Sedang Pembaruan & Perawatan Sistem')
@section('footer_right', 'Pemeliharaan Berkala')

@section('illustration')
<svg width="104" height="104" viewBox="0 0 112 112" fill="none" aria-hidden="true">
    <circle cx="56" cy="56" r="48" fill="rgba(153, 13, 27, 0.10)" stroke="#990d1b" stroke-width="2" stroke-dasharray="7 5"/>
    <!-- Rotating Outer Gear -->
    <g class="spin-slow" style="transform-origin: 56px 56px;">
        <circle cx="56" cy="56" r="34" stroke="rgba(250, 204, 21, 0.45)" stroke-width="2" stroke-dasharray="4 6"/>
    </g>
    <!-- Domino Tile Card -->
    <rect x="35" y="25" width="42" height="62" rx="9" fill="#ffffff" stroke="#990d1b" stroke-width="3"/>
    <line x1="35" y1="56" x2="77" y2="56" stroke="#990d1b" stroke-width="2.6"/>
    <!-- Top pips -->
    <circle cx="47" cy="36" r="3.5" fill="#990d1b"/>
    <circle cx="65" cy="46" r="3.5" fill="#990d1b"/>
    <!-- Bottom pips -->
    <circle cx="46" cy="66" r="3.5" fill="#0f172a"/>
    <circle cx="56" cy="72" r="3.5" fill="#f59e0b"/>
    <circle cx="66" cy="78" r="3.5" fill="#0f172a"/>
    <!-- Wrench Badge -->
    <circle cx="80" cy="80" r="14" fill="#990d1b" stroke="#facc15" stroke-width="2.5"/>
    <path d="M84 75C82.4 73.4 79.8 73.4 78.2 75L76.4 76.8L81.2 81.6L83 79.8C84.6 78.2 84.6 75.6 84 75ZM75.5 77.7L72.5 80.7C71.8 81.4 71.8 82.6 72.5 83.3L74.7 85.5C75.4 86.2 76.6 86.2 77.3 85.5L80.3 82.5L75.5 77.7Z" fill="#fde047"/>
</svg>
@endsection

@section('message')
    Portal resmi Liga Dam Batu sedang dalam tahap pembaruan fitur dan pemeliharaan database untuk pengalaman yang lebih baik. Seluruh data pertandingan, klasemen, dan skor tetap aman tersimpan.
@endsection

@section('extra')
    <div class="err-pills">
        <span class="err-pill">Data Turnamen Aman</span>
        <span class="err-pill">Pembaruan Sistem</span>
        <span class="err-pill">Segera Kembali Online</span>
    </div>

    <div class="err-tips" style="text-align: center; margin-top: 18px;">
        Halaman akan memeriksa koneksi otomatis dalam
        <strong><span id="maintCountdown">30</span> detik</strong>.
    </div>
@endsection

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.location.reload()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
        <span>Cek Sekarang</span>
    </button>
    <button type="button" class="btn btn-secondary" id="maintPauseBtn">
        <span>Jeda Auto-Cek</span>
    </button>
@endsection

@section('scripts')
<script>
    (function () {
        var seconds = 30;
        var paused = false;
        var cdEl = document.getElementById('maintCountdown');
        var pauseBtn = document.getElementById('maintPauseBtn');
        var pauseSpan = pauseBtn ? pauseBtn.querySelector('span') : null;

        if (pauseBtn) {
            pauseBtn.addEventListener('click', function () {
                paused = !paused;
                if (pauseSpan) {
                    pauseSpan.textContent = paused ? 'Lanjutkan Auto-Cek' : 'Jeda Auto-Cek';
                }
            });
        }

        setInterval(function () {
            if (paused) return;
            seconds -= 1;
            if (seconds <= 0) {
                window.location.reload();
                return;
            }
            if (cdEl) {
                cdEl.textContent = String(seconds);
            }
        }, 1000);
    })();
</script>
@endsection
