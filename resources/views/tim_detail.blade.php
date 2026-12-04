@extends('layouts.app')

@section('title', $tim->nama_tim)

@section('content')
@php
    $stats = $stat ?? $stats ?? null;
    $teamMatches = $matches ?? $riwayat ?? collect();
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-2">
    <a href="{{ route('klasemen') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-[#990d1b] dark:text-rose-300 bg-white dark:bg-slate-900 border border-stone-200/90 dark:border-slate-800 hover:border-rose-300 dark:hover:border-rose-700 shadow-2xs transition-colors">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Klasemen
    </a>
    <a href="{{ route('perbandingan', ['tim1' => $tim->id]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-800/70 text-[#990d1b] dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/60 shadow-xs transition-colors">
        <i class="bi bi-arrows-angle-contract" aria-hidden="true"></i> Bandingkan Tim Ini (H2H)
    </a>
</div>

<!-- Team Profile Card -->
<div class="bg-white dark:bg-slate-900 rounded-3xl border border-stone-200/90 dark:border-slate-800 shadow-xs overflow-hidden mb-8">
    <div class="crimson-masthead relative">
        <div class="h-1 w-full crimson-accent-bar" aria-hidden="true"></div>
        <div class="p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-amber-400 text-[#450a0a] flex items-center justify-center text-2xl font-black shadow-md shrink-0">
                    {{ strtoupper(substr($tim->nama_tim, 0, 2)) }}
                </div>
                <div>
                    <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-white tracking-tight">{{ $tim->nama_tim }}</h1>
                    <div class="text-xs text-rose-100/90 flex flex-wrap items-center gap-2 mt-1">
                        <span class="inline-flex items-center gap-1 font-medium text-white">
                            <i class="bi bi-person-fill text-amber-300" aria-hidden="true"></i> {{ $tim->pemain1 }}
                        </span>
                        <span>&amp;</span>
                        <span class="inline-flex items-center gap-1 font-medium text-white">
                            <i class="bi bi-person-fill text-amber-300" aria-hidden="true"></i> {{ $tim->pemain2 }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button id="ikuti-tim" type="button" data-tim="{{ $tim->id }}" aria-pressed="false"
                    class="min-h-11 rounded-xl border border-white/25 bg-white/10 hover:bg-white/20 px-3.5 py-2 text-sm font-semibold text-white transition-colors cursor-pointer">
                    <i class="bi bi-star text-amber-300" aria-hidden="true"></i> <span>Ikuti Tim</span>
                </button>
                <a href="{{ route('jadwal.pdf', ['tim' => $tim->id, 'download' => 1]) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/25 bg-white/10 hover:bg-white/20 px-3.5 py-2 text-sm font-semibold text-white transition-colors">
                    <i class="bi bi-download" aria-hidden="true"></i> Unduh Jadwal Tim
                </a>
                @if ($stats)
                    <span class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-amber-400 text-[#450a0a] shadow-2xs">
                        Peringkat #{{ $stats['pos'] }} Klasemen
                    </span>
                @endif
            </div>
        </div>
    </div>
    <div class="p-6 sm:p-8 pt-4">
        <p id="ikuti-tim-status" class="text-xs text-slate-600 dark:text-slate-300" aria-live="polite">
            Aktifkan notifikasi situs untuk menerima pengingat dan skor tim yang diikuti.
        </p>

    @if ($stats)
        <!-- Team Stats Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6">
            <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-100 text-center">
                <div class="text-xs font-semibold uppercase text-slate-400">Total Main</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1 font-mono">{{ $stats['mp'] }}</div>
                <div class="text-2xs text-slate-400 mt-0.5">Pertandingan</div>
            </div>
            @php
                $winRateExact = $stats['mp'] > 0 ? ($stats['w'] / $stats['mp']) * 100 : 0;
                $winRate = round($winRateExact);
                if ($winRateExact > 50) {
                    $wlCardCls = 'bg-emerald-50/50 dark:bg-emerald-950/30 border-emerald-100 dark:border-emerald-800/50';
                    $wlLabelCls = 'text-emerald-600 dark:text-emerald-400';
                    $wlScoreCls = 'text-emerald-700 dark:text-emerald-300';
                } elseif ($winRateExact == 50) {
                    $wlCardCls = 'bg-orange-50/60 dark:bg-orange-950/30 border-orange-200 dark:border-orange-800/50';
                    $wlLabelCls = 'text-orange-600 dark:text-orange-400';
                    $wlScoreCls = 'text-orange-700 dark:text-orange-300';
                } else {
                    $wlCardCls = 'bg-rose-50/60 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/50';
                    $wlLabelCls = 'text-rose-600 dark:text-rose-400';
                    $wlScoreCls = 'text-rose-700 dark:text-rose-300';
                }
            @endphp
            <div class="rounded-2xl p-4 border text-center {{ $wlCardCls }}">
                <div class="text-xs font-semibold uppercase {{ $wlLabelCls }}">Menang - Kalah</div>
                <div class="text-2xl font-extrabold mt-1 font-mono {{ $wlScoreCls }}">{{ $stats['w'] }} - {{ $stats['l'] }}</div>
                <div class="text-xs font-medium mt-0.5 {{ $wlLabelCls }}">
                    {{ $winRate }}% Win Rate
                </div>
            </div>
            <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-100 text-center">
                <div class="text-xs font-semibold uppercase text-slate-400">Poin (+ / -)</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1 font-mono">{{ $stats['bm'] }} / {{ $stats['bk'] }}</div>
                <div class="text-xs font-bold mt-0.5 {{ $stats['sb'] > 0 ? 'text-emerald-700' : ($stats['sb'] < 0 ? 'text-rose-600' : 'text-slate-400') }}">
                    Selisih (&Delta;): {{ $stats['sb'] > 0 ? '+' : '' }}{{ (int) $stats['sb'] }}
                </div>
            </div>
            <div class="bg-amber-50/70 dark:bg-amber-950/30 rounded-2xl p-4 border border-amber-200/80 dark:border-amber-800/50 text-center">
                <div class="text-xs font-semibold uppercase text-amber-800 dark:text-amber-300">Poin Liga</div>
                <div class="text-2xl font-black text-[#990d1b] dark:text-amber-300 mt-1 font-mono">{{ $stats['pts'] }}</div>
                <div class="text-xs text-amber-700 dark:text-amber-400 font-medium mt-0.5">PTS Klasemen</div>
            </div>
        </div>
    @endif
    </div>
</div>

<!-- Team Match Record -->
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-slate-900 tracking-tight">Daftar Pertandingan Tim</h2>
        <span class="text-xs text-slate-500">{{ $teamMatches->count() }} Pertandingan</span>
    </div>
    @include('partials.match_table', ['matches' => $teamMatches, 'tampilTanggal' => true])
</div>
@endsection

@section('scripts')
<script>
(() => {
    const button = document.getElementById('ikuti-tim');
    const status = document.getElementById('ikuti-tim-status');
    const key = 'dambatu_favorite_teams';
    const teamId = Number(button.dataset.tim);
    const readTeams = () => JSON.parse(localStorage.getItem(key) || '[]');

    function render() {
        const following = readTeams().includes(teamId);
        button.setAttribute('aria-pressed', String(following));
        button.querySelector('i').className = following ? 'bi bi-star-fill' : 'bi bi-star';
        button.querySelector('span').textContent = following ? 'Diikuti' : 'Ikuti Tim';
    }

    render();
    window.addEventListener('storage', (event) => {
        if (event.key === key) render();
    });
    button.addEventListener('click', async () => {
        const teams = readTeams();
        const following = teams.includes(teamId);
        if (!following && teams.length >= 100) {
            status.textContent = 'Maksimal 100 tim dapat diikuti di browser ini.';
            return;
        }
        const next = following ? teams.filter(id => id !== teamId) : [...teams, teamId];
        localStorage.setItem(key, JSON.stringify(next));
        localStorage.setItem('dambatu_favorite_teams_pending', '1');
        render();
        button.disabled = true;
        try {
            const synced = await window.syncDambatuTeamNotifications?.();
            status.textContent = synced
                ? (next.length ? 'Preferensi notifikasi tim tersimpan.' : 'Notifikasi skor semua tim kembali aktif.')
                : 'Pilihan tersimpan di browser ini. Aktifkan notifikasi situs untuk menerima pengingat dan skor.';
        } catch {
            status.textContent = 'Pilihan tersimpan di browser ini. Sinkronisasi notifikasi akan dicoba lagi.';
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
@endsection
