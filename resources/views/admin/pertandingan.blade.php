@extends('layouts.admin')

@section('title', 'Input Hasil Pertandingan')

@section('content')
@php
    $pertandingans = $matches ?? $pertandingans ?? collect();
    $filterStatus = $f ?? 'belum';
    $filterTanggal = $ft ?? '';
    $teams = $tims ?? \App\Models\Tim::where('liga_id', $liga->id)->orderBy('nama_tim')->get();
    $filterTim = (int) ($timId ?? request('tim', 0));
    $searchQuery = $qSearch ?? (string) request('q', '');
    $klasemen = $kl ?? [];
@endphp

<div class="mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Input Hasil &amp; Poin Pertandingan</h1>
        <p class="text-sm text-slate-500 mt-1">Masukkan skor/poin pertandingan seperti gol sepak bola dan tentukan status laga.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if (!empty($klasemen))
            <button id="unduh-klasemen-png" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-emerald-200 dark:border-emerald-700/70 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 shadow-xs transition-colors cursor-pointer" title="Unduh Klasemen PNG">
                <i class="bi bi-image" aria-hidden="true"></i> Klasemen PNG
            </button>
            <a href="{{ route('klasemen.pdf', ['download' => 1]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-indigo-200 dark:border-indigo-700/70 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 shadow-xs transition-colors" title="Unduh Klasemen PDF">
                <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Klasemen PDF
            </a>
        @endif
        <span class="text-xs text-slate-500 font-medium ml-1">
            Menampilkan <span class="font-bold text-slate-800">{{ $pertandingans->count() }}</span> pertandingan
        </span>
    </div>
</div>
<div class="mb-4 flex flex-wrap items-center gap-3 empty:hidden">
    <span id="unduh-klasemen-status" role="status" class="text-xs font-medium text-emerald-600 dark:text-emerald-400"></span>
    <span id="admin-match-png-status" role="status" class="text-xs font-medium text-emerald-600 dark:text-emerald-400"></span>
</div>

@if ($savedMatch = session('last_saved_match'))
    <div class="mb-6 p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-950 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <div class="text-xs sm:text-sm">
            <span class="font-bold text-emerald-800">Siap Dibagikan:</span>
            Laga #{{ $savedMatch['nomor_pertandingan'] }} &mdash;
            <strong>{{ $savedMatch['home'] }}</strong> ({{ $savedMatch['score'] }}) <strong>{{ $savedMatch['away'] }}</strong>
            @if (!empty($savedMatch['date']))
                <span class="text-emerald-700/80">&middot; {{ $savedMatch['date'] }}</span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" data-download-match-png
                data-league="{{ $liga->nama_liga }}"
                data-home="{{ $savedMatch['home'] }}"
                data-away="{{ $savedMatch['away'] }}"
                data-home-players="{{ $savedMatch['home_players'] ?? '' }}"
                data-away-players="{{ $savedMatch['away_players'] ?? '' }}"
                data-score="{{ $savedMatch['score'] }}"
                data-match-number="{{ $savedMatch['nomor_pertandingan'] }}"
                data-round="{{ $savedMatch['ronde'] }}"
                data-lokasi="{{ $savedMatch['lokasi'] ?? '' }}"
                data-date="{{ $savedMatch['date'] ?? '' }}"
                data-input-time="{{ $savedMatch['input_time'] ?? '' }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition-colors cursor-pointer shadow-xs">
                <i class="bi bi-image" aria-hidden="true"></i> Unduh Kartu Hasil PNG
            </button>
            <a href="{{ route('pertandingan.pdf', $savedMatch['id']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white text-indigo-700 border border-indigo-200 hover:bg-indigo-50 transition-colors shadow-xs">
                <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Unduh Detail PDF
            </a>
        </div>
    </div>
@endif

@if ($liga->status === 'draft')
    <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm flex items-center gap-3 shadow-xs">
        <i class="bi bi-exclamation-triangle-fill text-amber-600 text-lg flex-shrink-0"></i>
        <div>Jadwal liga masih draft. Publikasikan terlebih dahulu di menu <a href="{{ route('admin.jadwal.index') }}" class="font-bold underline hover:text-amber-800">Jadwal</a> agar hasil dapat diinput.</div>
    </div>
@endif

<!-- Filter Bar -->
<div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs mb-6">
    <form class="grid grid-cols-1 sm:grid-cols-12 gap-3" method="get" action="{{ route('admin.pertandingan.index') }}">
        <div class="sm:col-span-3">
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Filter Tim</label>
            <select name="tim" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-slate-800 form-input-focus">
                <option value="0">Semua Tim</option>
                @foreach ($teams as $t)
                    <option value="{{ $t->id }}" {{ $filterTim === (int) $t->id ? 'selected' : '' }}>
                        {{ $t->nama_tim }} ({{ \App\Services\TournamentService::pemainLabel($t->pemain1, $t->pemain2, true, 7) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Cari Tim / Pemain</label>
            <div class="relative">
                <i class="bi bi-search absolute left-3 top-2.5 text-xs text-slate-400"></i>
                <input type="search" name="q" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2 pl-8 pr-3 text-slate-800 form-input-focus" placeholder="Ketik nama tim/pemain..." value="{{ $searchQuery }}">
            </div>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Status</label>
            <select name="f" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-slate-800 form-input-focus">
                <option value="belum" {{ $filterStatus === 'belum' ? 'selected' : '' }}>Belum Bertanding</option>
                <option value="selesai" {{ $filterStatus === 'selesai' ? 'selected' : '' }}>Sudah Selesai</option>
                <option value="semua" {{ $filterStatus === 'semua' || $filterStatus === '' ? 'selected' : '' }}>Semua</option>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Tanggal</label>
            <input type="date" name="tanggal" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-slate-800 form-input-focus" value="{{ $filterTanggal }}">
        </div>
        <div class="sm:col-span-2 flex items-end gap-1.5">
            <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs shadow-indigo-600/20 cursor-pointer">
                <i class="bi bi-funnel"></i> Filter
            </button>
            @if ($filterTim > 0 || $searchQuery !== '' || $filterTanggal !== '' || $filterStatus !== 'belum')
                <a href="{{ route('admin.pertandingan.index') }}" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Export PDF Pertandingan Belum Main dengan Filter Batas Main -->
<div id="unduh-belum-main" class="bg-white rounded-2xl p-4 border border-indigo-200/70 shadow-xs mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                <i class="bi bi-file-earmark-pdf-fill text-indigo-600" aria-hidden="true"></i>
                <span>Unduh PDF Pertandingan Belum Main</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Saring daftar tim dan laga yang belum bertanding berdasarkan batas maksimal jumlah pertemuan (mis. di bawah 12 pertemuan = 0–11 main).</p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
            <span class="text-[11px] font-semibold text-slate-400 mr-0.5">Cepat:</span>
            <button type="button" data-max-main-preset="" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 transition-colors cursor-pointer">Semua</button>
            <button type="button" data-max-main-preset="5" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 transition-colors cursor-pointer">&lt; 5</button>
            <button type="button" data-max-main-preset="8" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 transition-colors cursor-pointer">&lt; 8</button>
            <button type="button" data-max-main-preset="10" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 transition-colors cursor-pointer">&lt; 10</button>
            <button type="button" data-max-main-preset="12" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-colors cursor-pointer">&lt; 12</button>
        </div>
    </div>

    <form class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end" method="get" action="{{ route('admin.pertandingan.belum_main.pdf') }}">
        <div class="sm:col-span-3">
            <label for="pdfMaxMainInput" class="block text-xs font-semibold text-slate-500 mb-1.5">Maksimal Main (Di Bawah N)</label>
            <input id="pdfMaxMainInput" type="number" name="max_main" min="1" max="99" placeholder="Contoh: 12 (kosong = semua)"
                class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-slate-800 form-input-focus">
        </div>
        <div class="sm:col-span-3">
            <label for="pdfModeSelect" class="block text-xs font-semibold text-slate-500 mb-1.5">Kriteria Tim</label>
            <select id="pdfModeSelect" name="mode" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-slate-800 form-input-focus">
                <option value="both" selected>Hanya antar tim di bawah batas (Kedua tim &lt; N)</option>
                <option value="any">Termasuk lawan tim &ge; batas (Minimal 1 tim &lt; N)</option>
            </select>
        </div>
        <div class="sm:col-span-3">
            <label for="pdfTimSelect" class="block text-xs font-semibold text-slate-500 mb-1.5">Fokus Tim (Opsional)</label>
            <select id="pdfTimSelect" name="tim" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2 px-3 text-slate-800 form-input-focus">
                <option value="0">Semua Tim</option>
                @foreach ($teams as $t)
                    <option value="{{ $t->id }}">{{ $t->nama_tim }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3 flex items-center gap-2">
            <button type="submit" formtarget="_blank"
                class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 transition-colors shadow-xs cursor-pointer">
                <i class="bi bi-printer" aria-hidden="true"></i> Pratinjau PDF
            </button>
            <button type="submit" name="download" value="1"
                class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs shadow-indigo-600/20 cursor-pointer">
                <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Unduh PDF
            </button>
        </div>
    </form>
</div>

@if ($pertandingans->isEmpty())
    <div class="rounded-3xl border border-dashed border-slate-200 bg-white p-12 text-center text-sm text-slate-500 shadow-xs">
        <i class="bi bi-calendar-x text-4xl text-slate-400 mb-3 block"></i>
        Tidak ada data pertandingan yang sesuai.
    </div>
@else
    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 divide-y divide-slate-100">
                <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="py-3.5 px-3 text-center w-10">#</th>
                        <th scope="col" class="py-3.5 px-3 w-32">Jadwal &amp; Meja</th>
                        <th scope="col" class="py-3.5 px-3">Pertandingan</th>
                        <th scope="col" class="py-3.5 px-3 w-36 text-center">Poin / Skor</th>
                        <th scope="col" class="py-3.5 px-3 w-32">Status</th>
                        <th scope="col" class="py-3.5 px-3 w-40">Pemenang</th>
                        <th scope="col" class="py-3.5 px-3">Catatan</th>
                        <th scope="col" class="py-3.5 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($pertandingans as $m)
                        @php
                            $fid = 'h' . $m->id;
                            $tglStr = $m->tanggal ? \Carbon\Carbon::parse($m->tanggal)->format('Y-m-d') : null;
                            $homeName = $m->homeTeam->nama_tim ?? ('Tim #' . $m->tim_home);
                            $awayName = $m->awayTeam->nama_tim ?? ('Tim #' . $m->tim_away);
                            $homePlayersLabel = \App\Services\TournamentService::pemainLabel($m->homeTeam->pemain1 ?? '', $m->homeTeam->pemain2 ?? '', true, 7);
                            $awayPlayersLabel = \App\Services\TournamentService::pemainLabel($m->awayTeam->pemain1 ?? '', $m->awayTeam->pemain2 ?? '', true, 7);
                        @endphp
                        <tr id="m{{ $m->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-3 text-center font-mono text-xs text-slate-400">
                                #{{ $m->nomor_pertandingan }}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap text-xs">
                                <div class="font-semibold text-slate-800">
                                    {{ $tglStr ? \App\Services\TournamentService::hariId($tglStr) . ', ' . \App\Services\TournamentService::tglId($tglStr) : '-' }}
                                </div>
                                <div class="text-slate-400 font-mono text-3xs">
                                    {{ \App\Services\TournamentService::jamId($m->waktu) }} &middot; <span class="text-indigo-600 font-bold">{{ $m->lokasi ?: '-' }}</span>
                                </div>
                            </td>
                            <!-- Kolom Pertandingan -->
                            <td class="py-3 px-3">
                                <div class="space-y-1.5">
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs leading-snug">{{ $homeName }}</div>
                                        @include('partials.team_players', [
                                            'p1' => $m->homeTeam->pemain1 ?? null,
                                            'p2' => $m->homeTeam->pemain2 ?? null,
                                            'short' => true,
                                            'maxLen' => 7,
                                        ])
                                    </div>
                                    <div class="border-t border-slate-100 pt-1">
                                        <div class="text-3xs text-slate-400 leading-snug">vs <span class="font-bold text-slate-800 text-xs">{{ $awayName }}</span></div>
                                        @include('partials.team_players', [
                                            'p1' => $m->awayTeam->pemain1 ?? null,
                                            'p2' => $m->awayTeam->pemain2 ?? null,
                                            'short' => true,
                                            'maxLen' => 7,
                                        ])
                                    </div>
                                </div>
                            </td>
                            <!-- Kolom Poin / Skor dengan Font Kecil Rapi -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5 bg-slate-100/90 py-1 px-2 rounded-xl border border-slate-200/80 shadow-2xs">
                                    <div class="text-center">
                                        <div class="text-[9px] font-semibold text-slate-500 truncate max-w-16 leading-tight" title="{{ $homeName }}">
                                            {{ $homeName }}
                                        </div>
                                        <input form="{{ $fid }}" type="number" min="0" max="99" name="skor_home"
                                            class="w-10 h-7 text-center text-xs font-black font-mono rounded-lg border border-slate-300 bg-white text-slate-900 form-input-focus score-input-home shadow-2xs"
                                            value="{{ (int) ($m->skor_home ?? 0) }}"
                                            title="Poin {{ $homeName }}"
                                            onchange="autoPilihPemenang({{ $m->id }}, {{ $m->tim_home }}, {{ $m->tim_away }})">
                                    </div>
                                    <span class="font-extrabold text-slate-300 text-xs mt-3">:</span>
                                    <div class="text-center">
                                        <div class="text-[9px] font-semibold text-slate-500 truncate max-w-16 leading-tight" title="{{ $awayName }}">
                                            {{ $awayName }}
                                        </div>
                                        <input form="{{ $fid }}" type="number" min="0" max="99" name="skor_away"
                                            class="w-10 h-7 text-center text-xs font-black font-mono rounded-lg border border-slate-300 bg-white text-slate-900 form-input-focus score-input-away shadow-2xs"
                                            value="{{ (int) ($m->skor_away ?? 0) }}"
                                            title="Poin {{ $awayName }}"
                                            onchange="autoPilihPemenang({{ $m->id }}, {{ $m->tim_home }}, {{ $m->tim_away }})">
                                    </div>
                                </div>
                            </td>
                            <!-- Status -->
                            <td class="py-3 px-3">
                                <select form="{{ $fid }}" id="status-{{ $m->id }}" name="status" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-1.5 px-2 text-slate-800 form-input-focus">
                                    @foreach (\App\Services\TournamentService::STATUS_MATCH as $k => $v)
                                        <option value="{{ $k }}" {{ $m->status === $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <!-- Pemenang -->
                            <td class="py-3 px-3">
                                <select form="{{ $fid }}" id="pemenang-{{ $m->id }}" name="pemenang_id" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-1.5 px-2 text-slate-800 form-input-focus">
                                    <option value="">— Belum / Pilih —</option>
                                    <option value="{{ $m->tim_home }}" {{ (int) $m->pemenang_id === (int) $m->tim_home ? 'selected' : '' }}>{{ $homeName }}{{ $homePlayersLabel ? ' (' . $homePlayersLabel . ')' : '' }}</option>
                                    <option value="{{ $m->tim_away }}" {{ (int) $m->pemenang_id === (int) $m->tim_away ? 'selected' : '' }}>{{ $awayName }}{{ $awayPlayersLabel ? ' (' . $awayPlayersLabel . ')' : '' }}</option>
                                </select>
                            </td>
                            <!-- Catatan -->
                            <td class="py-3 px-3">
                                <input form="{{ $fid }}" name="catatan" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50/50 py-1.5 px-2.5 text-slate-800 form-input-focus" maxlength="200" placeholder="Catatan opsional..." value="{{ $m->catatan }}">
                            </td>
                            <!-- Tombol Simpan & Unduh -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <form id="{{ $fid }}" action="{{ route('admin.pertandingan.simpan', $m->id) }}" method="POST" class="form-hasil">
                                        @csrf
                                        <input type="hidden" name="f" value="{{ $filterStatus }}">
                                        <input type="hidden" name="ft" value="{{ $filterTanggal }}">
                                        <input type="hidden" name="tim" value="{{ $filterTim ?: '' }}">
                                        <input type="hidden" name="q" value="{{ $searchQuery }}">
                                        <button type="submit" class="inline-flex items-center justify-center p-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs shadow-indigo-600/20 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer" {{ $liga->status === 'draft' ? 'disabled' : '' }} title="Simpan Skor &amp; Hasil">
                                            <i class="bi bi-floppy text-sm"></i>
                                        </button>
                                    </form>
                                    @if ($m->status === 'selesai')
                                        <button type="button" data-download-match-png
                                            data-league="{{ $liga->nama_liga }}"
                                            data-home="{{ $homeName }}"
                                            data-away="{{ $awayName }}"
                                            data-home-players="{{ \App\Services\TournamentService::pemainLabel($m->homeTeam?->pemain1, $m->homeTeam?->pemain2, false) }}"
                                            data-away-players="{{ \App\Services\TournamentService::pemainLabel($m->awayTeam?->pemain1, $m->awayTeam?->pemain2, false) }}"
                                            data-score="{{ (int) $m->skor_home . ' - ' . (int) $m->skor_away }}"
                                            data-match-number="{{ (int) $m->nomor_pertandingan }}"
                                            data-round="{{ (int) $m->ronde }}"
                                            data-lokasi="{{ $m->lokasi ?? '' }}"
                                            data-date="{{ ($m->updated_at ?? $m->tanggal)?->locale('id')->translatedFormat('d F Y') }}"
                                            data-input-time="{{ $m->updated_at ? $m->updated_at->format('H:i') . ' WIB' : '' }}"
                                            class="inline-flex items-center justify-center p-2 rounded-xl text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition-colors cursor-pointer"
                                            title="Unduh Kartu Hasil PNG">
                                            <i class="bi bi-image text-sm" aria-hidden="true"></i>
                                        </button>
                                        <a href="{{ route('pertandingan.pdf', $m->id) }}"
                                            class="inline-flex items-center justify-center p-2 rounded-xl text-slate-700 bg-slate-100 border border-slate-200 hover:bg-slate-200 transition-colors"
                                            title="Unduh Detail PDF">
                                            <i class="bi bi-file-earmark-arrow-down text-sm" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@section('scripts')
<script>
function autoPilihPemenang(matchId, homeId, awayId) {
    const row = document.getElementById('m' + matchId);
    if (!row) return;
    const skorHome = parseInt(row.querySelector('input[name="skor_home"]').value, 10) || 0;
    const skorAway = parseInt(row.querySelector('input[name="skor_away"]').value, 10) || 0;
    const selectPemenang = document.getElementById('pemenang-' + matchId);
    const selectStatus = document.getElementById('status-' + matchId);

    if (skorHome > 0 || skorAway > 0) {
        if (selectStatus.value === 'belum_main') {
            selectStatus.value = 'selesai';
        }
        if (skorHome > skorAway) {
            selectPemenang.value = homeId;
        } else if (skorAway > skorHome) {
            selectPemenang.value = awayId;
        }
    }
}

document.querySelectorAll('[data-max-main-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = document.getElementById('pdfMaxMainInput');
        if (input) {
            input.value = btn.dataset.maxMainPreset || '';
            input.focus();
        }
    });
});
</script>
@if (!empty($klasemen))
    @include('partials.klasemen_png_download')
@endif
@include('partials.match_result_download')
@endsection
