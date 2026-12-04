@extends('layouts.app')

@section('title', 'Jadwal Hari Ini')

@section('content')
@php
    $tanggalAktif = $tanggal ?? date('Y-m-d');
    $prevDate = \Carbon\Carbon::parse($tanggalAktif)->subDay()->format('Y-m-d');
    $nextDate = \Carbon\Carbon::parse($tanggalAktif)->addDay()->format('Y-m-d');
    $today = date('Y-m-d');
    $selectedTim = (int) ($fTim ?? 0);
    $selectedStatus = (string) ($fStatus ?? '');
    $tampilJadwal = $tampil ?? ($liga->status !== 'draft');
    $teams = $daftarTim ?? [];
    $matches = $rows ?? collect();
@endphp

<div class="mb-6 rounded-3xl overflow-hidden crimson-masthead shadow-sm relative">
    <div class="h-1 w-full crimson-accent-bar" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>
    <div class="relative px-6 py-6 sm:px-8 sm:py-7 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-amber-400 text-[#450a0a] mb-2">
                <i class="bi bi-calendar-day" aria-hidden="true"></i> Agenda Harian
            </div>
            <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-white tracking-tight">Jadwal Harian</h1>
            <p class="text-xs sm:text-sm text-rose-100/90 mt-1">Pantau pertandingan berdasarkan tanggal pelaksanaan.</p>
        </div>
        <!-- Quick Date Navigation & Print Actions -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('jadwal.pdf', array_filter(['tanggal' => $tanggalAktif, 'tim' => $selectedTim ?: null, 'status' => $selectedStatus ?: null])) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/20 transition-colors" title="Buka PDF untuk dicetak">
                <i class="bi bi-printer" aria-hidden="true"></i> Cetak PDF
            </a>
            <a href="{{ route('jadwal.pdf', array_filter(['tanggal' => $tanggalAktif, 'tim' => $selectedTim ?: null, 'status' => $selectedStatus ?: null, 'download' => 1])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-[#450a0a] bg-amber-400 hover:bg-amber-300 transition-colors shadow-xs" title="Unduh berkas PDF">
                <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Unduh PDF
            </a>
            <div class="flex items-center gap-1.5 bg-black/25 p-1 rounded-2xl border border-white/15">
                <a class="p-2 text-rose-100 hover:text-white hover:bg-white/10 rounded-xl transition-colors" href="{{ route('jadwal.hari', array_filter(['tanggal' => $prevDate, 'tim' => $selectedTim ?: null, 'status' => $selectedStatus ?: null])) }}" title="Hari Sebelumnya">
                    <i class="bi bi-chevron-left text-sm"></i>
                </a>
                <div class="px-3 py-1 text-xs font-bold text-white flex items-center gap-1.5">
                    <i class="bi bi-calendar-event text-amber-300" aria-hidden="true"></i>
                    <span>{{ \App\Services\TournamentService::hariId($tanggalAktif) }}, {{ \App\Services\TournamentService::tglId($tanggalAktif) }}</span>
                </div>
                <a class="p-2 text-rose-100 hover:text-white hover:bg-white/10 rounded-xl transition-colors" href="{{ route('jadwal.hari', array_filter(['tanggal' => $nextDate, 'tim' => $selectedTim ?: null, 'status' => $selectedStatus ?: null])) }}" title="Hari Berikutnya">
                    <i class="bi bi-chevron-right text-sm"></i>
                </a>
                @if ($tanggalAktif !== $today)
                    <a class="px-3 py-1.5 text-xs font-bold text-[#450a0a] bg-amber-400 hover:bg-amber-300 rounded-xl transition-colors ml-1" href="{{ route('jadwal.hari', array_filter(['tanggal' => $today, 'tim' => $selectedTim ?: null, 'status' => $selectedStatus ?: null])) }}">
                        Hari Ini
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Date & Filters Form -->
<div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-stone-200/90 dark:border-slate-800 shadow-xs mb-8">
    <form class="grid grid-cols-1 sm:grid-cols-12 gap-3" method="get" action="{{ route('jadwal.hari') }}">
        <div class="sm:col-span-4">
            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Pilih Tanggal</label>
            <input type="date" name="tanggal" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 px-3 text-slate-800 dark:text-slate-100 form-input-focus" value="{{ $tanggalAktif }}">
        </div>
        <div class="sm:col-span-3">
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
        <div class="sm:col-span-3">
            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Status Pertandingan</label>
            <select name="status" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 px-3 text-slate-800 dark:text-slate-100 form-input-focus">
                <option value="">Semua Status</option>
                @foreach (\App\Services\TournamentService::STATUS_MATCH as $k => $v)
                    <option value="{{ $k }}" {{ $selectedStatus === $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end">
            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-4 rounded-xl text-sm font-semibold crimson-btn-primary transition-colors shadow-xs cursor-pointer">
                <i class="bi bi-funnel" aria-hidden="true"></i> Filter
            </button>
        </div>
    </form>
</div>

@if (!$tampilJadwal)
    <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center text-sm text-slate-500 shadow-xs">
        <i class="bi bi-calendar-lock text-4xl text-slate-400 mb-3 block"></i>
        Jadwal liga belum dipublikasikan oleh administrator.
    </div>
@elseif ($matches->isEmpty())
    <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center text-sm text-slate-500 shadow-xs">
        <i class="bi bi-calendar-x text-4xl text-slate-400 mb-3 block"></i>
        Tidak ada jadwal pertandingan pada tanggal <strong>{{ \App\Services\TournamentService::hariId($tanggalAktif) }}, {{ \App\Services\TournamentService::tglId($tanggalAktif) }}</strong>.
    </div>
@else
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <span>Pertandingan Terjadwal</span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-950/60 text-[#990d1b] dark:text-rose-300 border border-rose-200 dark:border-rose-800/70">
                    {{ $matches->count() }} Match
                </span>
            </div>
        </div>
        @include('partials.match_table', ['matches' => $matches, 'tampilTanggal' => false])
    </div>
@endif
@endsection
