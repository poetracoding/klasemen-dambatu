<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Liga;
use App\Models\Pertandingan;
use App\Models\Tim;
use App\Services\FcmService;
use App\Services\TournamentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PertandinganController extends Controller
{
    public function index(Request $request)
    {
        $liga = Liga::current();
        $f = $request->has('f') ? (string) $request->get('f') : 'belum';
        $ft = (string) $request->get('tanggal', '');
        $timId = (int) $request->get('tim', 0);
        $qSearch = trim((string) $request->get('q', ''));

        $query = Pertandingan::where('liga_id', $liga->id)
            ->with(['homeTeam', 'awayTeam', 'pemenang']);

        if ($f === 'belum') {
            $query->where('status', '<>', 'selesai');
        } elseif ($f === 'selesai') {
            $query->where('status', 'selesai');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ft)) {
            $query->where('tanggal', $ft);
        } else {
            $ft = '';
        }

        if ($timId > 0) {
            $query->where(function ($q) use ($timId) {
                $q->where('tim_home', $timId)->orWhere('tim_away', $timId);
            });
        }

        if ($qSearch !== '') {
            $like = '%' . $qSearch . '%';
            $query->where(function ($q) use ($like) {
                $q->whereHas('homeTeam', function ($sub) use ($like) {
                    $sub->where('nama_tim', 'like', $like)
                        ->orWhere('pemain1', 'like', $like)
                        ->orWhere('pemain2', 'like', $like);
                })->orWhereHas('awayTeam', function ($sub) use ($like) {
                    $sub->where('nama_tim', 'like', $like)
                        ->orWhere('pemain1', 'like', $like)
                        ->orWhere('pemain2', 'like', $like);
                });
            });
        }

        $matches = $query->orderByRaw('tanggal IS NULL, tanggal, waktu, nomor_pertandingan')->get();
        $tims = Tim::where('liga_id', $liga->id)->orderBy('nama_tim')->get();
        $kl = TournamentService::hitungKlasemen($liga);
        $trenTims = TournamentService::analisisTrenTim($liga);
        $trendMap = [];
        foreach ($trenTims as $t) {
            $trendMap[$t['id']] = $t;
        }
        $totalMatch = Pertandingan::where('liga_id', $liga->id)->count();
        $totalSelesai = Pertandingan::where('liga_id', $liga->id)->where('status', 'selesai')->count();

        return view('admin.pertandingan', compact('liga', 'f', 'ft', 'timId', 'qSearch', 'matches', 'tims', 'kl', 'trendMap', 'totalMatch', 'totalSelesai'));
    }

    public function pdfBelumMain(Request $request)
    {
        $liga = Liga::current();
        $maxMain = max(0, min(99, (int) $request->query('max_main', 0)));
        $mode = $request->query('mode') === 'any' ? 'any' : 'both';
        $timId = max(0, (int) $request->query('tim', 0));

        $klasemen = TournamentService::hitungKlasemen($liga);
        $mpByTeam = [];
        $posByTeam = [];
        foreach ($klasemen as $row) {
            $mpByTeam[(int) $row['id']] = (int) $row['mp'];
            $posByTeam[(int) $row['id']] = (int) $row['pos'];
        }

        $allTeams = Tim::where('liga_id', $liga->id)->orderBy('nama_tim')->get();
        foreach ($allTeams as $team) {
            if (!array_key_exists((int) $team->id, $mpByTeam)) {
                $mpByTeam[(int) $team->id] = 0;
            }
        }

        $allUnfinished = Pertandingan::where('liga_id', $liga->id)
            ->where('status', '<>', 'selesai')
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('ronde')
            ->orderBy('nomor_pertandingan')
            ->get();

        $totalBelumLiga = $allUnfinished->count();
        $sisaByTeam = [];
        foreach ($allUnfinished as $m) {
            $sisaByTeam[(int) $m->tim_home] = ($sisaByTeam[(int) $m->tim_home] ?? 0) + 1;
            $sisaByTeam[(int) $m->tim_away] = ($sisaByTeam[(int) $m->tim_away] ?? 0) + 1;
        }

        $matches = $allUnfinished->filter(function ($m) use ($timId, $maxMain, $mode, $mpByTeam) {
            $homeId = (int) $m->tim_home;
            $awayId = (int) $m->tim_away;
            if ($timId > 0 && $homeId !== $timId && $awayId !== $timId) {
                return false;
            }
            if ($maxMain > 0) {
                $homeMp = $mpByTeam[$homeId] ?? 0;
                $awayMp = $mpByTeam[$awayId] ?? 0;

                return $mode === 'both'
                    ? ($homeMp < $maxMain && $awayMp < $maxMain)
                    : ($homeMp < $maxMain || $awayMp < $maxMain);
            }

            return true;
        })->values();

        $teamSummary = $allTeams->filter(function ($team) use ($timId, $maxMain, $mpByTeam, $sisaByTeam) {
            $id = (int) $team->id;
            if ($timId > 0 && $id !== $timId) {
                return false;
            }
            $mp = $mpByTeam[$id] ?? 0;
            $sisa = $sisaByTeam[$id] ?? 0;

            return $maxMain > 0 ? $mp < $maxMain : $sisa > 0;
        })->map(function ($team) use ($posByTeam, $mpByTeam, $sisaByTeam, $maxMain) {
            $id = (int) $team->id;
            $mp = $mpByTeam[$id] ?? 0;

            return [
                'id' => $id,
                'pos' => $posByTeam[$id] ?? null,
                'nama_tim' => $team->nama_tim,
                'pemain1' => $team->pemain1,
                'pemain2' => $team->pemain2,
                'mp' => $mp,
                'sisa' => $sisaByTeam[$id] ?? 0,
                'kurang' => $maxMain > 0 ? max(0, $maxMain - $mp) : 0,
            ];
        })->sort(function ($a, $b) {
            return [$a['mp'], -$a['sisa'], $a['nama_tim']] <=> [$b['mp'], -$b['sisa'], $b['nama_tim']];
        })->values();

        $selectedTeam = $timId > 0 ? $allTeams->firstWhere('id', $timId) : null;

        $logoDataUri = null;
        $iconPath = trim((string) ($liga->app_icon ?? ''));
        if ($iconPath !== '' && !str_contains($iconPath, '..') && str_starts_with($iconPath, 'uploads/app/')) {
            $fullIcon = public_path($iconPath);
            if (is_file($fullIcon)) {
                $ext = strtolower(pathinfo($fullIcon, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    default => 'image/png',
                };
                $raw = @file_get_contents($fullIcon);
                if ($raw !== false) {
                    $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            }
        }

        $pdf = Pdf::loadView('pdf.pertandingan_belum_main', compact(
            'liga',
            'maxMain',
            'mode',
            'timId',
            'selectedTeam',
            'matches',
            'teamSummary',
            'mpByTeam',
            'totalBelumLiga',
            'logoDataUri'
        ))->setPaper('a4', 'portrait')->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'defaultFont' => 'Helvetica',
        ]);

        $filename = 'pertandingan-belum-main'
            . ($maxMain > 0 ? '-dibawah-' . $maxMain : '')
            . '-' . (Str::slug($liga->nama_liga ?: 'liga') ?: 'liga')
            . '-' . date('Ymd-His') . '.pdf';

        if ($request->has('download') || $request->get('action') === 'download') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function simpanHasil(Request $request, $id)
    {
        $liga = Liga::current();
        if ($liga->status === 'draft') {
            return back()->with('danger', 'Publikasikan jadwal terlebih dahulu sebelum menginput hasil.');
        }

        $match = Pertandingan::where('liga_id', $liga->id)->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(TournamentService::STATUS_MATCH))],
            'skor_home' => 'nullable|integer|min:0|max:9999',
            'skor_away' => 'nullable|integer|min:0|max:9999',
            'pemenang_id' => 'nullable|integer',
            'catatan' => 'nullable|string|max:500',
        ]);

        $status = $validated['status'];
        $skorHome = max(0, (int) ($validated['skor_home'] ?? 0));
        $skorAway = max(0, (int) ($validated['skor_away'] ?? 0));
        $pemenang = (int) ($validated['pemenang_id'] ?? 0);
        $catatan = trim((string) ($validated['catatan'] ?? ''));

        // Otomatis tentukan pemenang jika skor berbeda dan belum dipilih manual
        if ($status === 'selesai' && !$pemenang) {
            if ($skorHome > $skorAway) {
                $pemenang = $match->tim_home;
            } elseif ($skorAway > $skorHome) {
                $pemenang = $match->tim_away;
            }
        }

        if ($status === 'selesai' && !in_array($pemenang, [$match->tim_home, $match->tim_away], true)) {
            return back()->with('danger', 'Pilih pemenang pertandingan (harus ada pemenang, tidak boleh seri).');
        }

        $match->update([
            'status' => $status,
            'skor_home' => $skorHome,
            'skor_away' => $skorAway,
            'pemenang_id' => $status === 'selesai' ? $pemenang : null,
            'catatan' => $catatan ?: null,
        ]);

        TournamentService::sinkronStatusLiga($liga);

        try {
            app(FcmService::class)->notifyScoreUpdate($match);
        } catch (\Throwable $e) {
            // Pastikan gagal kirim notifikasi tidak menggagalkan penyimpanan skor
        }

        $msg = 'Hasil & poin pertandingan #' . $match->nomor_pertandingan . " ($skorHome - $skorAway) berhasil disimpan. Klasemen terupdate.";
        if ($liga->fresh()->status === 'selesai') {
            $msg .= ' Seluruh pertandingan telah selesai! Juara liga sudah ditentukan.';
        }

        $redirect = redirect()->route('admin.pertandingan.index', array_filter([
            'f' => $request->input('f'),
            'tanggal' => $request->input('ft'),
            'tim' => $request->input('tim'),
            'q' => $request->input('q'),
        ]))->with('success', $msg);

        if ($status === 'selesai') {
            $freshMatch = $match->fresh(['homeTeam', 'awayTeam']);
            $redirect->with('last_saved_match', [
                'id' => $freshMatch->id,
                'nomor_pertandingan' => (int) $freshMatch->nomor_pertandingan,
                'ronde' => (int) $freshMatch->ronde,
                'lokasi' => $freshMatch->lokasi ?? '',
                'home' => $freshMatch->homeTeam->nama_tim ?? ('Tim #' . $freshMatch->tim_home),
                'away' => $freshMatch->awayTeam->nama_tim ?? ('Tim #' . $freshMatch->tim_away),
                'home_players' => TournamentService::pemainLabel($freshMatch->homeTeam?->pemain1, $freshMatch->homeTeam?->pemain2, false),
                'away_players' => TournamentService::pemainLabel($freshMatch->awayTeam?->pemain1, $freshMatch->awayTeam?->pemain2, false),
                'score' => $skorHome . ' - ' . $skorAway,
                'date' => ($freshMatch->updated_at ?? $freshMatch->tanggal)?->locale('id')->translatedFormat('d F Y'),
                'input_time' => $freshMatch->updated_at ? $freshMatch->updated_at->format('H:i') . ' WIB' : '',
            ]);
        }

        return $redirect;
    }
}

