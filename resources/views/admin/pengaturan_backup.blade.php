@extends('layouts.admin')

@section('title', 'Backup & Restore Database')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Backup &amp; Restore Database</h1>
    <p class="text-sm text-slate-500 mt-1">Cadangkan atau pulihkan seluruh data liga, tim, jadwal, dan hasil pertandingan.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Card 1: Download Backup Database -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-3 pb-4 mb-4 border-b border-slate-100">
                <span class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shadow-2xs">
                    <i class="bi bi-cloud-arrow-down-fill"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Backup Data Turnamen</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Unduh seluruh berkas data liga, tim, dan skor pertandingan.</p>
                </div>
            </div>

            <p class="text-sm text-slate-600 leading-relaxed mb-6">
                Simpan cadangan data turnamen sewaktu-waktu sebagai arsip keamanan atau untuk dipindahkan ke server lain dengan aman. Berkas cadangan berformat JSON yang berisi konfigurasi liga, daftar tim, jadwal, serta skor pertandingan.
            </p>
        </div>

        <form action="{{ route('admin.pengaturan.backup') }}" method="POST">
            @csrf
            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-sm font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-colors shadow-2xs cursor-pointer">
                <i class="bi bi-download"></i> Unduh File Backup (JSON)
            </button>
        </form>
    </div>

    <!-- Card 2: Upload / Restore Database -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <div class="flex items-center gap-3 pb-4 mb-4 border-b border-slate-100">
            <span class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg shadow-2xs">
                <i class="bi bi-cloud-arrow-up-fill"></i>
            </span>
            <div>
                <h2 class="text-base font-bold text-slate-900">Restore / Unggah Database</h2>
                <p class="text-xs text-slate-400 mt-0.5">Pulihkan turnamen dari backup SQLite (.sqlite) atau JSON.</p>
            </div>
        </div>

        <div class="p-3.5 mb-5 rounded-2xl bg-amber-50/80 border border-amber-200/80 text-amber-900 text-xs flex items-start gap-2.5">
            <i class="bi bi-exclamation-triangle-fill text-amber-600 text-base flex-shrink-0 mt-0.5"></i>
            <div>
                <strong>Peringatan Restore:</strong> Mengunggah berkas database akan menimpa seluruh data liga, jadwal, tim, dan skor saat ini.
            </div>
        </div>

        <form action="{{ route('admin.pengaturan.upload_db') }}" method="POST" enctype="multipart/form-data" class="space-y-4 form-delete" data-confirm="PERINGATAN: Seluruh data saat ini akan ditimpa dengan database yang diunggah. Apakah Anda yakin ingin melanjutkan?" data-confirm-title="Pulihkan Database?" data-confirm-btn="Ya, Pulihkan Sekarang">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Berkas (.sqlite atau .json)</label>
                <input type="file" name="db_file" accept=".sqlite,.db,.sqlite3,.json" required
                       class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-200 rounded-xl bg-slate-50/50 cursor-pointer">
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs shadow-indigo-600/20 cursor-pointer">
                    <i class="bi bi-upload"></i> Unggah &amp; Pulihkan Turnamen
                </button>
            </div>
        </form>
    </div>
</div>

@if (!empty($isLocalEnv))
    <!-- Card 3: Sinkronisasi Satu Arah dari Server Online (Khusus Lingkungan Lokal) -->
    <div id="sync-online-card" class="mt-8 bg-white rounded-3xl p-6 sm:p-8 border border-indigo-200/80 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 mb-5 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shadow-2xs shrink-0">
                    <i class="bi bi-cloud-download-fill"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tarik Data dari Server Online (Satu Arah)</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Ambil data terbaru dari server online langsung ke database lokal tanpa ekspor/upload manual.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 self-start sm:self-center">
                <i class="bi bi-shield-lock-fill"></i> KHUSUS LOKAL &middot; ONLINE &rarr; LOKAL
            </span>
        </div>

        @if (!empty($syncReady))
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                <div class="lg:col-span-8 space-y-2.5">
                    <div class="text-xs text-slate-600 flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-slate-700">Server Sumber:</span>
                        <code class="px-2 py-0.5 rounded-lg bg-slate-100 text-indigo-700 font-mono text-xs border border-slate-200">{{ $syncSourceHost }}</code>
                    </div>
                    <ul class="text-xs text-slate-500 space-y-1">
                        <li>&bull; Koneksi dienkripsi <strong>HTTPS</strong> dengan autentikasi <strong>HMAC-SHA256</strong> &amp; batas waktu 60 detik (anti-replay).</li>
                        <li>&bull; Hanya menarik data turnamen (<code class="font-mono">liga, tims, pertandingans, posters, beritas</code>) &mdash; tidak menyentuh akun/password.</li>
                        <li>&bull; Cadangan otomatis database lokal disimpan di <code class="font-mono">storage/app/private/sync-backups/</code> sebelum data ditimpa.</li>
                    </ul>
                </div>
                <div class="lg:col-span-4">
                    <form action="{{ route('admin.pengaturan.sync_online') }}" method="POST" class="form-delete"
                          data-confirm="Data liga, tim, jadwal, skor, poster, dan berita lokal akan diperbarui dari server online ({{ $syncSourceHost }}). Cadangan lokal akan disimpan otomatis sebelum ditimpa. Lanjutkan?"
                          data-confirm-title="Tarik Data dari Server Online?"
                          data-confirm-btn="Ya, Sinkronkan Sekarang">
                        @csrf
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs shadow-indigo-600/20 cursor-pointer">
                            <i class="bi bi-arrow-repeat"></i> Tarik &amp; Sinkronkan dari Server Online
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="p-4 rounded-2xl bg-amber-50/80 border border-amber-200/80 text-amber-900 text-xs space-y-3">
                <div class="flex items-start gap-2.5">
                    <i class="bi bi-info-circle-fill text-amber-600 text-base shrink-0 mt-0.5"></i>
                    <div>
                        <strong>Belum Siap Sinkronisasi:</strong> {{ $syncDisabledReason }}
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                    <div class="p-3 rounded-xl bg-white/80 border border-amber-200/60">
                        <div class="font-bold text-slate-800 mb-1">1. Di <code class="font-mono">.env</code> Server Online</div>
                        <pre class="text-[11px] font-mono text-slate-700 overflow-x-auto">SYNC_EXPORT_TOKEN=token_acak_min_32_karakter</pre>
                    </div>
                    <div class="p-3 rounded-xl bg-white/80 border border-amber-200/60">
                        <div class="font-bold text-slate-800 mb-1">2. Di <code class="font-mono">.env</code> Laragon Lokal</div>
                        <pre class="text-[11px] font-mono text-slate-700 overflow-x-auto">SYNC_SOURCE_URL=https://domain-online-anda.com
SYNC_API_TOKEN=token_sama_dengan_online</pre>
                    </div>
                </div>
                <div class="text-[11px] text-amber-800">
                    Buat token aman 64 karakter hex lewat terminal: <code class="font-mono bg-white/70 px-1.5 py-0.5 rounded">php -r "echo bin2hex(random_bytes(32));"</code>
                </div>
            </div>
        @endif
    </div>
@endif
@endsection
