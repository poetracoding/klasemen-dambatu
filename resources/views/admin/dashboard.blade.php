@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
@php
    $totalTim = $jumlahTim ?? $totalTim ?? 0;
    $totalMatch = $total ?? $totalMatch ?? 0;
    $totalSelesai = $selesai ?? $totalSelesai ?? 0;
    $persenSelesai = $totalMatch > 0 ? round(($totalSelesai / $totalMatch) * 100) : 0;
    $belumMulai = $belum ?? $belumMulai ?? 0;
    $sedangMain = $main ?? $sedangMain ?? 0;
    $jadwalHariIni = $hariIni ?? $jadwalHariIni ?? collect();
    $klasemen = $kl ?? $klasemen ?? [];
@endphp

<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Dashboard Admin</h1>
        <p class="text-sm text-slate-500 mt-1">Ringkasan status, jadwal, dan progres jalannya liga.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.jadwal.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 hover:text-slate-900 dark:hover:text-white transition-colors shadow-xs">
            <i class="bi bi-calendar3 text-indigo-500"></i> Kelola Jadwal
        </a>
        <a href="{{ route('admin.pertandingan.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs shadow-indigo-600/20">
            <i class="bi bi-trophy"></i> Input Hasil
        </a>
    </div>
</div>

@if (auth()->check() && \Illuminate\Support\Facades\Hash::check('admin123', auth()->user()->password))
    <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-3">
            <i class="bi bi-shield-exclamation text-xl text-amber-600"></i>
            <div class="text-xs sm:text-sm">
                <span class="font-bold">Peringatan Keamanan:</span> Anda masih memakai password bawaan (<code class="bg-amber-100 px-1 py-0.5 rounded text-amber-800 font-mono">admin123</code>). Segera ganti di menu <a href="{{ route('admin.pengaturan.password') }}" class="font-bold underline hover:text-amber-700">Ganti Password</a>.
            </div>
        </div>
    </div>
@endif

<!-- Metric Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Status Liga</div>
        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ \App\Services\TournamentService::labelStatusLiga($liga->status) }}</div>
        <div class="text-xs text-slate-400 mt-1 capitalize">Musim {{ $liga->musim }}</div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Jumlah Tim</div>
        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ (int) $totalTim }}</div>
        <div class="text-xs text-indigo-600 font-medium mt-1">
            <a href="{{ route('admin.tim.index') }}" class="hover:underline">Kelola tim &rarr;</a>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Total Pertandingan</div>
        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900">
            {{ (int) $totalMatch }}
            @if ($totalTim > 1)
                <span class="text-base text-slate-400 font-normal"> / {{ (int) (($totalTim * ($totalTim - 1)) / 2) }}</span>
            @endif
        </div>
        <div class="text-xs text-slate-400 mt-1">Round Robin</div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Progres Selesai</div>
        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ (int) $totalSelesai }} <span class="text-base font-normal text-slate-400">({{ $persenSelesai }}%)</span></div>
        <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2">
            <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ $persenSelesai }}%"></div>
        </div>
    </div>
</div>

<!-- Match Breakdown -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600">
                <i class="bi bi-clock text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-slate-400">Belum Main</div>
                <div class="text-xl font-bold text-slate-800">{{ $belumMulai }}</div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-50 flex items-center justify-center text-amber-600">
                <i class="bi bi-play-circle text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-amber-600">Sedang Berlangsung</div>
                <div class="text-xl font-bold text-slate-800">{{ $sedangMain }}</div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600">
                <i class="bi bi-check-circle text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-emerald-600">Selesai</div>
                <div class="text-xl font-bold text-slate-800">{{ $totalSelesai }}</div>
            </div>
        </div>
    </div>
</div>

<!-- 2 Columns: Today's Matches & Standings Preview -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <div class="lg:col-span-7 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 tracking-tight flex items-center gap-2">
                <i class="bi bi-calendar-event text-indigo-500"></i> Pertandingan Hari Ini
                @if ($jadwalHariIni->isNotEmpty())
                    <span class="text-[11px] font-semibold px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        {{ $jadwalHariIni->count() }}
                    </span>
                @endif
            </h2>
            <div class="flex items-center gap-2">
                <span id="admin-match-png-status" role="status" class="empty:hidden text-[11px] font-medium text-emerald-600 dark:text-emerald-400"></span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    {{ \App\Services\TournamentService::tglId(date('Y-m-d')) }}
                </span>
            </div>
        </div>

        @if ($jadwalHariIni->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center text-xs text-slate-500 shadow-xs">
                Tidak ada pertandingan dijadwalkan untuk hari ini.
            </div>
        @else
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
                <div class="px-3.5 py-2 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Selesai</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Live</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-slate-300 dark:bg-slate-600"></span> Belum Main</span>
                    </div>
                    <span class="font-medium tabular-nums">
                        {{ $jadwalHariIni->where('status', 'selesai')->count() }}/{{ $jadwalHariIni->count() }} selesai
                    </span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($jadwalHariIni as $m)
                        @php
                            $isDone = $m->status === 'selesai';
                            $isLive = $m->status === 'berlangsung';
                            $hasScore = $isDone || $isLive;
                            $isHomeWin = $isDone && (int) $m->pemenang_id === (int) $m->tim_home;
                            $isAwayWin = $isDone && (int) $m->pemenang_id === (int) $m->tim_away;
                            $homeName = $m->homeTeam->nama_tim ?? ('Tim #' . $m->tim_home);
                            $awayName = $m->awayTeam->nama_tim ?? ('Tim #' . $m->tim_away);
                            $homePlayers = \App\Services\TournamentService::pemainLabel($m->homeTeam?->pemain1, $m->homeTeam?->pemain2, false);
                            $awayPlayers = \App\Services\TournamentService::pemainLabel($m->awayTeam?->pemain1, $m->awayTeam?->pemain2, false);
                            $homeTooltip = $homePlayers !== '' ? $homeName . ' (' . $homePlayers . ')' : $homeName;
                            $awayTooltip = $awayPlayers !== '' ? $awayName . ' (' . $awayPlayers . ')' : $awayName;
                            $mejaShort = $m->lokasi ? preg_replace('/^Meja\s*/i', 'M', trim($m->lokasi)) : 'M?';
                            $statusDotClass = $isDone ? 'bg-emerald-500' : ($isLive ? 'bg-amber-500 animate-pulse' : 'bg-slate-300 dark:bg-slate-600');
                            $statusLabel = $isDone ? 'Selesai' : ($isLive ? 'Berlangsung' : 'Belum Main');
                            $teamClass = fn (bool $isWinner) => $isWinner
                                ? 'font-bold text-emerald-700 dark:text-emerald-400'
                                : ($isDone ? 'font-medium text-slate-500 dark:text-slate-400' : 'font-semibold text-slate-800 dark:text-slate-100');
                        @endphp
                        <div class="px-3.5 py-2.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-x-2.5 gap-y-1.5 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                            <div class="order-1 flex items-center gap-2 shrink-0 sm:w-[94px]">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $statusDotClass }}" title="{{ $statusLabel }}" aria-label="{{ $statusLabel }}"></span>
                                <span class="font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-200 tabular-nums">{{ \App\Services\TournamentService::jamId($m->waktu) }}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400" title="{{ $m->lokasi ?: 'Meja' }}">{{ $mejaShort }}</span>
                            </div>

                            <div class="order-3 sm:order-2 w-full sm:w-auto sm:flex-1 min-w-0 grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                                <div class="min-w-0 text-right">
                                    <div class="text-xs leading-snug truncate {{ $teamClass($isHomeWin) }}" title="{{ $homeTooltip }}">
                                        @if ($isHomeWin)
                                            <i class="bi bi-trophy-fill text-[9px] text-amber-500 mr-0.5" aria-hidden="true"></i>
                                        @endif
                                        {{ $homeName }}
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    @if ($hasScore)
                                        <span class="min-w-[54px] px-2 py-0.5 rounded-md font-mono text-[11px] font-bold tabular-nums bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200 inline-flex items-center justify-center gap-1">
                                            <span class="{{ $isHomeWin ? 'text-emerald-600 dark:text-emerald-400' : '' }}">{{ (int) $m->skor_home }}</span>
                                            <span class="text-slate-400 font-normal">-</span>
                                            <span class="{{ $isAwayWin ? 'text-emerald-600 dark:text-emerald-400' : '' }}">{{ (int) $m->skor_away }}</span>
                                        </span>
                                    @else
                                        <span class="min-w-[54px] px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wider text-slate-400 bg-slate-50 dark:bg-slate-800/60 inline-flex items-center justify-center">
                                            vs
                                        </span>
                                    @endif
                                </div>

                                <div class="min-w-0 text-left">
                                    <div class="text-xs leading-snug truncate {{ $teamClass($isAwayWin) }}" title="{{ $awayTooltip }}">
                                        {{ $awayName }}
                                        @if ($isAwayWin)
                                            <i class="bi bi-trophy-fill text-[9px] text-amber-500 ml-0.5" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="order-2 sm:order-3 flex items-center justify-end gap-1 shrink-0 sm:w-[92px]">
                                @if ($isDone)
                                    <button type="button" data-download-match-png
                                        data-league="{{ $liga->nama_liga }}"
                                        data-home="{{ $homeName }}"
                                        data-away="{{ $awayName }}"
                                        data-home-players="{{ $homePlayers }}"
                                        data-away-players="{{ $awayPlayers }}"
                                        data-score="{{ (int) $m->skor_home . ' - ' . (int) $m->skor_away }}"
                                        data-match-number="{{ (int) $m->nomor_pertandingan }}"
                                        data-round="{{ (int) $m->ronde }}"
                                        data-lokasi="{{ $m->lokasi ?? '' }}"
                                        data-date="{{ ($m->updated_at ?? $m->tanggal)?->locale('id')->translatedFormat('d F Y') }}"
                                        data-input-time="{{ $m->updated_at ? $m->updated_at->format('H:i') . ' WIB' : '' }}"
                                        class="w-7 h-7 inline-flex items-center justify-center rounded-lg text-xs bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800 transition-colors cursor-pointer"
                                        title="Unduh Kartu Hasil PNG" aria-label="Unduh Kartu Hasil PNG">
                                        <i class="bi bi-image" aria-hidden="true"></i>
                                    </button>
                                    <a href="{{ route('pertandingan.pdf', $m->id) }}"
                                        class="w-7 h-7 inline-flex items-center justify-center rounded-lg text-xs bg-slate-50 text-slate-600 border border-slate-200/80 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 transition-colors"
                                        title="Unduh Detail PDF" aria-label="Unduh Detail PDF">
                                        <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
                                    </a>
                                @endif
                                <a href="{{ route('admin.pertandingan.index', ['tanggal' => $m->tanggal]) }}#m{{ $m->id }}"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded-lg text-xs bg-indigo-50 text-indigo-600 border border-indigo-200/80 hover:bg-indigo-100 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800 transition-colors"
                                    title="Input / Edit Skor" aria-label="Input Skor">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Standings Preview -->
    <div class="lg:col-span-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 tracking-tight flex items-center gap-2">
                <i class="bi bi-list-ol text-indigo-500"></i> Top 5 Klasemen
            </h2>
            <div class="flex flex-wrap items-center gap-1.5">
                @if (!empty($klasemen))
                    <button id="unduh-klasemen-png" type="button" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800 transition-colors cursor-pointer" title="Unduh Klasemen PNG">
                        <i class="bi bi-image" aria-hidden="true"></i> PNG
                    </button>
                    <a href="{{ route('klasemen.pdf', ['download' => 1]) }}" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800 transition-colors" title="Unduh PDF Klasemen">
                        <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> PDF
                    </a>
                @endif
                <a href="{{ route('klasemen') }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-indigo-600 hover:underline ml-1">
                    Publik &rarr;
                </a>
            </div>
        </div>
        @if (!empty($klasemen))
            <span id="unduh-klasemen-status" role="status" class="empty:hidden block text-right text-[11px] font-medium text-emerald-600 dark:text-emerald-400"></span>
        @endif

        @if (empty($klasemen))
            <div class="rounded-2xl border border-dashed border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center text-xs text-slate-500 shadow-xs">
                Belum ada tim terdaftar.
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300 divide-y divide-slate-100 dark:divide-slate-800">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <tr>
                                <th scope="col" class="py-2.5 px-3 text-center w-8">#</th>
                                <th scope="col" class="py-2.5 px-3">Tim</th>
                                <th scope="col" class="py-2.5 px-2 text-center">MP</th>
                                <th scope="col" class="py-2.5 px-2 text-center">Δ</th>
                                <th scope="col" class="py-2.5 px-3 text-center font-bold text-slate-800 dark:text-slate-100">PTS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach (array_slice($klasemen, 0, 5) as $k)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="py-2.5 px-3 text-center text-[11px] font-bold text-slate-400">
                                        {{ $k['pos'] }}
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="text-xs font-semibold text-slate-800 dark:text-slate-100 line-clamp-1">{{ $k['nama_tim'] }}</div>
                                        @include('partials.team_players', [
                                            'p1' => $k['pemain1'] ?? null,
                                            'p2' => $k['pemain2'] ?? null,
                                            'short' => true,
                                            'maxLen' => 7,
                                        ])
                                    </td>
                                    <td class="py-2.5 px-2 text-center font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $k['mp'] }}</td>
                                    <td class="py-2.5 px-2 text-center font-mono text-[11px] font-bold {{ $k['sb'] > 0 ? 'text-emerald-700 dark:text-emerald-400' : ($k['sb'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                                        {{ $k['sb'] > 0 ? '+' : '' }}{{ (int) $k['sb'] }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-mono text-xs font-bold text-slate-900 dark:text-slate-100">{{ $k['pts'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>

@php
    $trenList = collect($trenTims ?? [])->where('mp', '>', 0);
    $trenMenang = $trenList->whereIn('trend_key', ['dominant', 'rising'])->take(3);
    $trenKalah = $trenList->whereIn('trend_key', ['vulnerable', 'slump'])->sortBy('strength')->take(3);
@endphp

@if ($trenList->isNotEmpty())
    <div class="mt-8 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 mb-5 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight flex items-center gap-2">
                    <i class="bi bi-activity text-indigo-500"></i> Ringkasan Tren &amp; Proyeksi Tim
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Perkiraan kecenderungan menang atau kalah berdasarkan performa terakhir (kemenangan tetap di meja pertandingan).</p>
            </div>
            <a href="{{ route('admin.tren_tim.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline whitespace-nowrap">
                Lihat Semua Analisis &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/70">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-700 mb-3 flex items-center gap-1.5">
                    <i class="bi bi-graph-up-arrow"></i> Tren Menang / Membaik
                </div>
                @if ($trenMenang->isEmpty())
                    <div class="text-xs text-slate-400 py-2">Belum ada tim dengan tren menang menonjol.</div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($trenMenang as $tm)
                            <div class="flex items-center justify-between gap-2 bg-white/80 p-2.5 rounded-xl border border-emerald-100">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900 truncate">{{ $tm['nama_tim'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $tm['trend_label'] }} &middot; {{ $tm['w'] }}W-{{ $tm['l'] }}L</div>
                                </div>
                                <span class="text-xs font-mono font-bold text-emerald-700 shrink-0">{{ $tm['projected_win_pct'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="p-4 rounded-2xl bg-rose-50/50 border border-rose-200/70">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-700 mb-3 flex items-center gap-1.5">
                    <i class="bi bi-graph-down-arrow"></i> Tren Menurun / Rentan Kalah
                </div>
                @if ($trenKalah->isEmpty())
                    <div class="text-xs text-slate-400 py-2">Belum ada tim dengan tren kekalahan menonjol.</div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($trenKalah as $tk)
                            <div class="flex items-center justify-between gap-2 bg-white/80 p-2.5 rounded-xl border border-rose-100">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900 truncate">{{ $tk['nama_tim'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $tk['trend_label'] }} &middot; {{ $tk['w'] }}W-{{ $tk['l'] }}L</div>
                                </div>
                                <span class="text-xs font-mono font-bold text-rose-700 shrink-0">{{ $tk['projected_win_pct'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
@endsection

@section('scripts')
@if (!empty($klasemen))
    @include('partials.klasemen_png_download')
@endif
@include('partials.match_result_download')
@endsection
