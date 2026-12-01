<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pertandingan Belum Main - {{ $liga->nama_liga ?? 'Liga Dam Batu' }}</title>
    <style>
        @page {
            margin: 20px 26px 26px 26px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.35;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-box {
            width: 40px;
            height: 40px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 3px;
            background: #ffffff;
            text-align: center;
        }
        .logo-box img {
            max-width: 34px;
            max-height: 34px;
        }
        .title {
            font-size: 17px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .subtitle {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 3px;
        }
        .doc-badge {
            display: inline-block;
            background: #eef2ff;
            color: #4338ca;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #c7d2fe;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 7px 10px;
        }
        .meta-table td {
            font-size: 9.5px;
            color: #475569;
        }
        .meta-table strong {
            color: #0f172a;
        }
        .section-title {
            background-color: #312e81;
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            padding: 5px 10px;
            border-radius: 4px;
            margin: 10px 0 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .data-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 6px;
            text-align: center;
            border: 1px solid #0f172a;
        }
        .data-table th.accent-col {
            background-color: #312e81;
        }
        .data-table td {
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 9.5px;
            vertical-align: middle;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .team-name {
            font-weight: bold;
            color: #0f172a;
            font-size: 9.5px;
        }
        .player-sub {
            font-size: 8px;
            color: #64748b;
            margin-top: 1px;
        }
        .mp-badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
            margin-left: 3px;
        }
        .mp-under {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }
        .mp-normal {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }
        .status-belum {
            background: #eef2ff;
            color: #4338ca;
            border: 1px solid #c7d2fe;
        }
        .status-live {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }
        .empty-box {
            padding: 18px;
            text-align: center;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 4px;
            color: #64748b;
            font-size: 9.5px;
            margin-bottom: 12px;
        }
        .footer {
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 8px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $filterLabel = $maxMain > 0
            ? 'Di Bawah ' . $maxMain . ' Pertemuan (0 - ' . ($maxMain - 1) . ' Main)'
            : 'Semua Pertandingan Belum Main';
        $modeLabel = $mode === 'any' ? 'Minimal 1 Tim di Bawah Batas' : 'Hanya Antar Tim di Bawah Batas (Kedua Tim)';
    @endphp

    <table class="header-table">
        <tr>
            @if (!empty($logoDataUri))
                <td style="width: 48px; padding-right: 10px;">
                    <div class="logo-box">
                        <img src="{{ $logoDataUri }}" alt="Logo">
                    </div>
                </td>
            @endif
            <td>
                <h1 class="title">{{ $liga->nama_liga ?? 'Liga Dam Batu' }}</h1>
                <div class="subtitle">
                    Musim {{ $liga->musim ?? '-' }} &middot; Daftar Pertandingan Belum Dimainkan &middot; Dicetak {{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                </div>
            </td>
            <td class="text-right" style="width: 150px;">
                <span class="doc-badge">BELUM BERTANDING</span>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td><strong>Filter Batas Main:</strong> {{ $filterLabel }}</td>
            <td><strong>Kriteria:</strong> {{ $maxMain > 0 ? $modeLabel : 'Semua Sisa Laga' }}</td>
            <td class="text-right">
                <strong>Tim Terfilter:</strong> {{ $teamSummary->count() }} Tim &middot;
                <strong>Laga Cocok:</strong> {{ $matches->count() }} / {{ $totalBelumLiga }} Laga
            </td>
        </tr>
        @if ($selectedTeam)
            <tr>
                <td colspan="3" style="padding-top: 4px;">
                    <strong>Fokus Tim:</strong> {{ $selectedTeam->nama_tim }} ({{ \App\Services\TournamentService::pemainLabel($selectedTeam->pemain1, $selectedTeam->pemain2, false) }})
                </td>
            </tr>
        @endif
    </table>

    <div class="section-title">
        1. Ringkasan Tim {{ $maxMain > 0 ? '(Sudah Main Di Bawah ' . $maxMain . ' Pertemuan)' : '(Masih Memiliki Sisa Laga)' }}
    </div>

    @if ($teamSummary->isEmpty())
        <div class="empty-box">
            Tidak ada tim yang memenuhi kriteria filter saat ini.
        </div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 34px;">Pos</th>
                    <th class="text-left">Tim &amp; Pemain</th>
                    <th class="accent-col" style="width: 72px;">Sudah Main</th>
                    <th style="width: 64px;">Sisa Laga</th>
                    @if ($maxMain > 0)
                        <th style="width: 78px;">Kurang ke {{ $maxMain }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($teamSummary as $idx => $ts)
                    @php
                        $tsPlayers = \App\Services\TournamentService::pemainLabel($ts['pemain1'], $ts['pemain2'], false);
                    @endphp
                    <tr>
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $ts['pos'] ? '#' . $ts['pos'] : '-' }}</td>
                        <td class="text-left">
                            <div class="team-name">{{ $ts['nama_tim'] }}</div>
                            @if ($tsPlayers !== '')
                                <div class="player-sub">{{ $tsPlayers }}</div>
                            @endif
                        </td>
                        <td class="text-center font-bold" style="background: #eef2ff; color: #312e81;">{{ $ts['mp'] }}x</td>
                        <td class="text-center font-bold" style="color: #0f172a;">{{ $ts['sisa'] }}</td>
                        @if ($maxMain > 0)
                            <td class="text-center font-bold" style="color: #b45309;">{{ $ts['kurang'] }}x</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">
        2. Daftar Pertandingan Belum Dimainkan ({{ $matches->count() }} Laga)
    </div>

    @if ($matches->isEmpty())
        <div class="empty-box">
            Tidak ada pertandingan belum main yang sesuai dengan filter ini.
        </div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 26px;">No</th>
                    <th style="width: 44px;">Laga</th>
                    <th style="width: 38px;">Ronde</th>
                    <th class="text-left" style="width: 105px;">Jadwal &amp; Meja</th>
                    <th class="text-left">Tim Home &amp; Pemain</th>
                    <th class="text-left">Tim Away &amp; Pemain</th>
                    <th style="width: 66px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($matches as $idx => $m)
                    @php
                        $homeName = $m->homeTeam?->nama_tim ?? ('Tim #' . $m->tim_home);
                        $awayName = $m->awayTeam?->nama_tim ?? ('Tim #' . $m->tim_away);
                        $homePlayers = \App\Services\TournamentService::pemainLabel($m->homeTeam?->pemain1, $m->homeTeam?->pemain2, false);
                        $awayPlayers = \App\Services\TournamentService::pemainLabel($m->awayTeam?->pemain1, $m->awayTeam?->pemain2, false);
                        $homeMp = $mpByTeam[(int) $m->tim_home] ?? 0;
                        $awayMp = $mpByTeam[(int) $m->tim_away] ?? 0;
                        $tglStr = $m->tanggal ? \Carbon\Carbon::parse($m->tanggal)->format('Y-m-d') : null;
                        $homeUnder = $maxMain > 0 && $homeMp < $maxMain;
                        $awayUnder = $maxMain > 0 && $awayMp < $maxMain;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold">#{{ $m->nomor_pertandingan }}</td>
                        <td class="text-center">R{{ $m->ronde }}</td>
                        <td class="text-left">
                            <div class="font-bold" style="font-size: 8.5px;">
                                {{ $tglStr ? \App\Services\TournamentService::hariId($tglStr) . ', ' . \App\Services\TournamentService::tglId($tglStr) : '-' }}
                            </div>
                            <div style="font-size: 8px; color: #64748b;">
                                {{ \App\Services\TournamentService::jamId($m->waktu) }} &middot; {{ $m->lokasi ?: 'Meja' }}
                            </div>
                        </td>
                        <td class="text-left">
                            <div class="team-name">
                                {{ $homeName }}
                                <span class="mp-badge {{ $homeUnder ? 'mp-under' : 'mp-normal' }}">{{ $homeMp }} main</span>
                            </div>
                            @if ($homePlayers !== '')
                                <div class="player-sub">{{ $homePlayers }}</div>
                            @endif
                        </td>
                        <td class="text-left">
                            <div class="team-name">
                                {{ $awayName }}
                                <span class="mp-badge {{ $awayUnder ? 'mp-under' : 'mp-normal' }}">{{ $awayMp }} main</span>
                            </div>
                            @if ($awayPlayers !== '')
                                <div class="player-sub">{{ $awayPlayers }}</div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($m->status === 'berlangsung')
                                <span class="status-badge status-live">Berlangsung</span>
                            @else
                                <span class="status-badge status-belum">Belum Main</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dicetak secara otomatis dari Sistem Manajemen Turnamen {{ $liga->nama_liga ?? 'Liga Dam Batu' }}
    </div>
</body>
</html>
