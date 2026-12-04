@if (app(\App\Services\FcmService::class)->isClientReady())
    <!-- Card Kecil Ajakan Aktivasi Notifikasi -->
    <div class="fcm-nudge-card hidden mb-6 rounded-2xl border border-rose-200/80 dark:border-rose-900/60 bg-gradient-to-r from-rose-50/80 via-[#fffdfa] to-amber-50/60 dark:from-rose-950/40 dark:via-slate-900 dark:to-slate-900 p-3.5 sm:p-4 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start sm:items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#990d1b] text-amber-300 flex items-center justify-center shrink-0 shadow-xs">
                    <i class="bi bi-bell-fill text-sm" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white leading-snug">
                        Selalu dapatkan informasi terupdate!
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-600 dark:text-slate-300 mt-0.5 leading-snug">
                        Aktifkan notifikasi browser untuk menerima update skor pertandingan, klasemen, dan berita terbaru langsung di perangkat Anda.
                    </p>
                </div>
            </div>
            <button type="button"
                class="fcm-nudge-enable-btn inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-[#990d1b] hover:bg-[#7a0b15] transition-colors shadow-xs whitespace-nowrap shrink-0 cursor-pointer">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <span>Aktifkan Notifikasi</span>
            </button>
        </div>
    </div>
@endif
