<?php

namespace App\Http\Controllers;

use App\Models\Liga;
use App\Models\Pertandingan;
use App\Models\Tim;
use App\Services\TournamentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PdfController extends Controller
{
    public function klasemen(Request $request)
    {
        $liga = Liga::current();
        $klasemen = TournamentService::hitungKlasemen($liga);
        $totalTim = count($klasemen);
        $totalMatch = Pertandingan::where('liga_id', $liga->id)->count();
        $totalSelesai = Pertandingan::where('liga_id', $liga->id)->where('status', 'selesai')->count();

        $pdf = Pdf::loadView('pdf.klasemen', compact('liga', 'klasemen', 'totalTim', 'totalMatch', 'totalSelesai'))
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => 'Helvetica',
            ]);

        $filename = 'klasemen-' . Str::slug($liga->nama_liga ?: 'liga') . '-' . date('Ymd-His') . '.pdf';

        if ($request->has('download') || $request->get('action') === 'download') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function jadwal(Request $request)
    {
        $liga = Liga::current();

        if ($liga->status === 'draft' && !auth()->check()) {
            $matches = collect();
            $jadwalPerRonde = collect();
        } else {
            $query = Pertandingan::where('liga_id', $liga->id)
                ->with(['homeTeam', 'awayTeam']);

            if ($request->filled('ronde')) {
                $query->where('ronde', (int) $request->ronde);
            }

            if ($request->filled('tim') && (int) $request->tim > 0) {
                $timId = (int) $request->tim;
                $query->where(function ($q) use ($timId) {
                    $q->where('tim_home', $timId)->orWhere('tim_away', $timId);
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('tanggal')) {
                $query->where('tanggal', $request->tanggal);
            }

            $matches = $query->orderByRaw('tanggal IS NULL, tanggal, waktu, nomor_pertandingan')->get();
            $jadwalPerRonde = $matches->groupBy('ronde');
        }

        // Kelompokkan per tanggal pertandingan (2 hari per halaman)
        $matchesByDate = $matches->groupBy(function ($item) {
            return $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') : 'TBD';
        });
        $pages = $matchesByDate->chunk(2);

        $pdf = Pdf::loadView('pdf.jadwal', compact('liga', 'matches', 'jadwalPerRonde', 'matchesByDate', 'pages', 'request'))
            ->setPaper('a4', 'landscape')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => 'Helvetica',
            ]);

        $filename = 'jadwal-' . Str::slug($liga->nama_liga ?: 'liga') . '-' . date('Ymd-His') . '.pdf';

        if ($request->has('download') || $request->get('action') === 'download') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function pertandingan($id)
    {
        $liga = Liga::current();
        $match = $liga->pertandingans()->with(['homeTeam', 'awayTeam', 'pemenang'])->findOrFail($id);

        return Pdf::loadView('pdf.pertandingan', compact('liga', 'match'))
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ])
            ->download("pertandingan-{$match->nomor_pertandingan}.pdf");
    }

    public function tim(Request $request)
    {
        $liga = Liga::current();
        $tims = Tim::where('liga_id', $liga->id)
            ->orderBy('id')
            ->get();

        $totalTim = $tims->count();
        $totalPemain = $totalTim * 2;

        $pdf = Pdf::loadView('pdf.tim', compact('liga', 'tims', 'totalTim', 'totalPemain', 'request'))
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'defaultFont' => 'Helvetica',
            ]);

        $filename = 'daftar-tim-' . Str::slug($liga->nama_liga ?: 'liga') . '-' . date('Ymd-His') . '.pdf';

        if ($request->has('download') || $request->get('action') === 'download') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}

