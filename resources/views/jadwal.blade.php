@extends('layouts.app')

@section('title', 'Jadwal Liga')

@section('content')
@php
    $jadwalGrup = $grup ?? $jadwalByTanggal ?? [];
    $teams = $daftarTim ?? $tims ?? [];
    $selectedTim = (int) ($fTim ?? $timId ?? 0);
    $selectedStatus = (string) ($fStatus ?? '');
    $selectedTanggal = (string) ($tanggal ?? '');
    $tampilJadwal = $tampil ?? ($liga->status !== 'draft');
    $totalCount = 0;
    foreach ($jadwalGrup as $mList) {
        $totalCount += count($mList);
    }
@endphp

<div class="mb-6 rounded-3xl overflow-hidden crimson-masthead shadow-sm relative">
    <div class="h-1 w-full crimson-accent-bar" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>
    <div class="relative px-6 py-6 sm:px-8 sm:py-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-amber-400 text-[#450a0a] mb-2">
                <i class="bi bi-calendar3" aria-hidden="true"></i> Agenda Kompetisi
            </div>
            <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-white tracking-tight">Jadwal Seluruh Liga</h1>
            <p class="text-xs sm:text-sm text-rose-100/90 mt-1">Daftar pertandingan lengkap single round-robin (Total: {{ $totalCount }} laga).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('jadwal.pdf', array_filter(['tim' => $selectedTim ?: null, 'status' => $selectedStatus ?: null])) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 transition-colors print:hidden" title="Buka PDF untuk dicetak">
                <i class="bi bi-printer" aria-hidden="true"></i> Cetak PDF
            </a>
            <a href="{{ route('jadwal.pdf', array_filter(['tim' => $selectedTim ?: null, 'status' => $selectedStatus ?: null, 'download' => 1])) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-[#450a0a] bg-amber-400 hover:bg-amber-300 transition-colors shadow-xs print:hidden" title="Unduh berkas PDF">
                <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Unduh PDF
            </a>
            <a href="{{ route('jadwal.hari') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 transition-colors print:hidden">
                <i class="bi bi-calendar-day" aria-hidden="true"></i> Jadwal Harian
            </a>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-stone-200/90 dark:border-slate-800 shadow-xs mb-8 print:hidden">
    <form class="grid grid-cols-1 sm:grid-cols-12 gap-3" method="get" action="{{ route('jadwal') }}">
        <div class="sm:col-span-5">
            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Filter Tim</label>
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
            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Status Pertandingan</label>
            <select name="status" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 px-3 text-slate-800 dark:text-slate-100 form-input-focus">
                <option value="">Semua Status</option>
                @foreach (\App\Services\TournamentService::STATUS_MATCH as $k => $v)
                    <option value="{{ $k }}" {{ $selectedStatus === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3 flex items-end">
            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-4 rounded-xl text-sm font-semibold crimson-btn-primary transition-colors shadow-xs cursor-pointer">
                <i class="bi bi-funnel" aria-hidden="true"></i> Terapkan Filter
            </button>
        </div>
    </form>
</div>

@if (!$tampilJadwal)
    <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center text-sm text-slate-500 shadow-xs">
        <i class="bi bi-calendar-lock text-4xl text-slate-400 mb-3 block"></i>
        Jadwal liga belum dipublikasikan oleh administrator.
    </div>
@elseif (empty($jadwalGrup))
    <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center text-sm text-slate-500 shadow-xs">
        <i class="bi bi-calendar-x text-4xl text-slate-400 mb-3 block"></i>
        Tidak ada pertandingan yang sesuai dengan kriteria filter.
    </div>
@else
    <div class="space-y-8">
        @foreach ($jadwalGrup as $tgl => $matchList)
            <div class="space-y-3">
                <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">
                            @if ($tgl)
                                {{ \App\Services\TournamentService::hariId($tgl) }}, {{ \App\Services\TournamentService::tglId($tgl) }}
                            @else
                                Tanggal Belum Ditentukan
                            @endif
                        </h2>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                        {{ count($matchList) }} Pertandingan
                    </span>
                </div>

                @include('partials.match_table', ['matches' => $matchList, 'tampilTanggal' => false])
            </div>
        @endforeach
    </div>
@endif
@endsection
