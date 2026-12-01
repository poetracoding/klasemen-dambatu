<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Pertandingan #{{ $match->nomor_pertandingan }}</title>
    <style>
        body { margin: 36px; font-family: "DejaVu Sans", sans-serif; color: #172554; font-size: 12px; }
        h1 { margin: 4px 0 8px; font-size: 26px; }
        h2 { font-size: 15px; margin-bottom: 8px; }
        p { margin: 4px 0; }
        table { border-collapse: collapse; width: 100%; table-layout: fixed; }
        td { vertical-align: middle; padding: 14px; overflow-wrap: break-word; }
        .muted { color: #475569; }
        .scoreboard { background: #eef2ff; margin: 22px 0; }
        .scoreboard td { text-align: center; }
        .team { font-weight: bold; font-size: 16px; }
        .score { width: 96px; font-size: 21px; font-weight: bold; }
        .details td { border-bottom: 1px solid #e2e8f0; padding: 9px 0; }
        .key { color: #475569; width: 120px; }
    </style>
</head>
<body>
    <p class="muted">{{ $liga->nama_liga }} &middot; {{ $liga->musim }}</p>
    <h1>Detail Pertandingan #{{ $match->nomor_pertandingan }}</h1>
    <p class="muted">Ronde {{ $match->ronde }} &middot; {{ \App\Services\TournamentService::STATUS_MATCH[$match->status] ?? $match->status }}</p>

    <table class="scoreboard">
        <tr>
            <td>
                <p class="team">{{ $match->homeTeam?->nama_tim ?? 'Tim #' . $match->tim_home }}</p>
                @if ($match->homeTeam)
                    <p class="muted">{{ $match->homeTeam->pemain1 }} &amp; {{ $match->homeTeam->pemain2 }}</p>
                @endif
            </td>
            <td class="score">{{ in_array($match->status, ['berlangsung', 'selesai'], true) ? $match->skor_home . ' : ' . $match->skor_away : 'vs' }}</td>
            <td>
                <p class="team">{{ $match->awayTeam?->nama_tim ?? 'Tim #' . $match->tim_away }}</p>
                @if ($match->awayTeam)
                    <p class="muted">{{ $match->awayTeam->pemain1 }} &amp; {{ $match->awayTeam->pemain2 }}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="details">
        <tr><td class="key">Tanggal</td><td>{{ $match->tanggal?->locale('id')->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</td></tr>
        <tr><td class="key">Waktu</td><td>{{ $match->waktu ? substr($match->waktu, 0, 5) . ' WIB' : 'Belum ditentukan' }}</td></tr>
        <tr><td class="key">Lokasi</td><td>{{ $match->lokasi ?: 'Belum ditentukan' }}</td></tr>
        @if ($match->status === 'selesai' && $match->pemenang)
            <tr><td class="key">Pemenang</td><td>{{ $match->pemenang->nama_tim }}</td></tr>
        @endif
    </table>

    @if ($match->catatan)
        <h2>Catatan Pertandingan</h2>
        <p>{!! nl2br(e($match->catatan)) !!}</p>
    @endif
</body>
</html>
