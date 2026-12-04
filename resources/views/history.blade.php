@extends('layouts.app')

@section('title', 'History Pertandingan')

@section('content')
@php
    $completedMatches = $matches ?? $riwayat ?? collect();
    $teams = $daftarTim ?? $tims ?? [];
    $selectedTim = (int) ($fTim ?? $timId ?? 0);
    $fTanggal = request('tanggal', '');
    $cari = request('q', '');
    $totalCount = $totalSelesai ?? $completedMatches->count();
@endphp

<div class="mb-6 rounded-3xl overflow-hidden crimson-masthead shadow-sm relative">
    <div class="h-1 w-full crimson-accent-bar" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>
    <div class="relative px-6 py-6 sm:px-8 sm:py-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-amber-400 text-[#450a0a] mb-2">
                <i class="bi bi-clock-history" aria-hidden="true"></i> Arsip Laga
            </div>
            <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-white tracking-tight">History Pertandingan</h1>
            <p class="text-xs sm:text-sm text-rose-100/90 mt-1">Daftar seluruh pertandingan yang telah selesai beserta rincian pemenang (Total: {{ $totalCount }} laga).</p>
        </div>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 transition-colors print:hidden cursor-pointer self-start sm:self-center">
            <i class="bi bi-printer" aria-hidden="true"></i> Cetak History
        </button>
    </div>
</div>

<!-- Filter Bar -->
<div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-stone-200/90 dark:border-slate-800 shadow-xs mb-8 print:hidden">
    <form class="grid grid-cols-1 sm:grid-cols-12 gap-3" method="get" action="{{ route('history') }}">
        <div class="sm:col-span-3">
            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Tanggal</label>
            <input type="date" name="tanggal" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 px-3 text-slate-800 dark:text-slate-100 form-input-focus" value="{{ $fTanggal }}">
        </div>
        <div class="sm:col-span-3">
            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Tim</label>
            <select name="tim" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 px-3 text-slate-800 dark:text-slate-100 form-input-focus">
                <option value="0">Semua Tim</option>
                @foreach ($teams as $t)
                    <option value="{{ $t->id }}" {{ $selectedTim === (int) $t->id ? 'selected' : '' }}>
                        {{ $t->nama_tim }} ({{ \App\Services\TournamentService::pemainLabel($t->pemain1, $t->pemain2, true, 7) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-4">
            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Pencarian</label>
            <div class="relative">
                <i class="bi bi-search absolute left-3.5 top-2.5 text-xs text-slate-400" aria-hidden="true"></i>
                <input type="search" name="q" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 pl-9 pr-3 text-slate-800 dark:text-slate-100 form-input-focus" placeholder="Cari tim atau pemain..." value="{{ $cari }}">
            </div>
        </div>
        <div class="sm:col-span-2 flex items-end">
            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-4 rounded-xl text-sm font-semibold crimson-btn-primary transition-colors shadow-xs cursor-pointer">
                <i class="bi bi-funnel" aria-hidden="true"></i> Cari
            </button>
        </div>
    </form>
</div>

@if ($completedMatches->isEmpty())
    <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center text-sm text-slate-500 shadow-xs">
        <i class="bi bi-clock-history text-4xl text-slate-400 mb-3 block"></i>
        Belum ada riwayat pertandingan selesai yang cocok dengan filter.
    </div>
@else
    @include('partials.match_table', ['matches' => $completedMatches, 'tampilTanggal' => true])
@endif
@endsection
