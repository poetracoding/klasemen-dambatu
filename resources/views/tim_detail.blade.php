@extends('layouts.app')

@section('title', $tim->nama_tim)

@section('content')
@php
    $stats = $stat ?? $stats ?? null;
    $teamMatches = $matches ?? $riwayat ?? collect();
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-2">
    <a href="{{ route('klasemen') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition-colors">
        <i class="bi bi-arrow-left"></i> Kembali ke Klasemen
    </a>
    <a href="{{ route('perbandingan', ['tim1' => $tim->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-indigo-200 dark:border-indigo-700/70 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/60 shadow-xs transition-colors">
        <i class="bi bi-arrows-angle-contract"></i> Bandingkan Tim Ini (H2H)
    </a>
</div>

<!-- Team Profile Card -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 mb-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-indigo-500 to-violet-600 flex items-center justify-center text-white text-2xl font-black shadow-md shadow-indigo-500/20">
                {{ strtoupper(substr($tim->nama_tim, 0, 2)) }}
            </div>
            <div>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $tim->nama_tim }}</h1>
                <div class="text-xs text-slate-500 flex items-center gap-2 mt-1">
                    <span class="inline-flex items-center gap-1 font-medium text-slate-700">
                        <i class="bi bi-person-fill text-indigo-500"></i> {{ $tim->pemain1 }}
                    </span>
                    <span>&amp;</span>
                    <span class="inline-flex items-center gap-1 font-medium text-slate-700">
                        <i class="bi bi-person-fill text-indigo-500"></i> {{ $tim->pemain2 }}
                    </span>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button id="ikuti-tim" type="button" data-tim="{{ $tim->id }}" aria-pressed="false"
                class="min-h-11 rounded-xl border border-indigo-200 px-3.5 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 dark:border-indigo-700 dark:text-indigo-300">
                <i class="bi bi-star" aria-hidden="true"></i> <span>Ikuti Tim</span>
            </button>
            <a href="{{ route('jadwal.pdf', ['tim' => $tim->id, 'download' => 1]) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200">
                <i class="bi bi-download" aria-hidden="true"></i> Unduh Jadwal Tim
            </a>
            @if ($stats)
                <span class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 shadow-2xs">
                    Peringkat #{{ $stats['pos'] }} Klasemen
                </span>
            @endif
        </div>
    </div>
    <p id="ikuti-tim-status" class="mt-3 text-xs text-slate-600 dark:text-slate-300" aria-live="polite">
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
            <div class="bg-indigo-50/50 rounded-2xl p-4 border border-indigo-100 text-center">
                <div class="text-xs font-semibold uppercase text-indigo-600">Poin Liga</div>
                <div class="text-2xl font-black text-indigo-700 mt-1 font-mono">{{ $stats['pts'] }}</div>
                <div class="text-xs text-indigo-600 font-medium mt-0.5">PTS Klasemen</div>
            </div>
        </div>
    @endif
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
