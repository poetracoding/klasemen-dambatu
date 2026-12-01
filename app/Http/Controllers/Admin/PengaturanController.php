<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\FcmToken;
use App\Models\Liga;
use App\Models\Pertandingan;
use App\Models\Poster;
use App\Models\Tim;
use App\Models\User;
use App\Models\VisitorLog;
use App\Services\FcmService;
use App\Services\TournamentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;
use Throwable;

class PengaturanController extends Controller
{
    public function index(FcmService $fcm)
    {
        $liga = Liga::current();
        $fcmEnabled = $fcm->isEnabled();
        $fcmClientReady = $fcm->isClientReady();
        $fcmVapidValid = $fcm->hasValidVapidKey();
        $fcmServerReady = $fcm->isServerReady();
        $fcmCredentialsPath = (string) config('services.fcm.credentials_path', '');
        $fcmTokenCount = FcmToken::count();
        $fcmSkorCount = FcmToken::where('notify_skor', true)->count();
        $fcmBeritaCount = FcmToken::where('notify_berita', true)->count();

        return view('admin.pengaturan', compact(
            'liga',
            'fcmEnabled',
            'fcmClientReady',
            'fcmVapidValid',
            'fcmServerReady',
            'fcmCredentialsPath',
            'fcmTokenCount',
            'fcmSkorCount',
            'fcmBeritaCount'
        ));
    }

    public function password()
    {
        $liga = Liga::current();
        return view('admin.pengaturan_password', compact('liga'));
    }

    public function backupRestore()
    {
        $liga = Liga::current();
        return view('admin.pengaturan_backup', compact('liga'));
    }

    public function monopoli()
    {
        $liga = Liga::current();
        return view('admin.monopoli', compact('liga'));
    }

    public function flappyBird()
    {
        $liga = Liga::current();
        return view('admin.flappy_bird', compact('liga'));
    }

    public function ludoQueen()
    {
        $liga = Liga::current();
        return view('admin.ludo_queen', compact('liga'));
    }

    public function catur()
    {
        $liga = Liga::current();
        return view('admin.catur', compact('liga'));
    }

    public function analytics()
    {
        $liga = Liga::current();
        $today = now()->toDateString();
        $sevenDaysAgo = now()->subDays(6)->toDateString();
        $fourteenDaysAgo = now()->subDays(13)->toDateString();

        $todayViews = VisitorLog::where('visit_date', $today)->count();
        $todayUnique = VisitorLog::where('visit_date', $today)->distinct('session_id')->count('session_id');
        $weekViews = VisitorLog::where('visit_date', '>=', $sevenDaysAgo)->count();
        $weekUnique = VisitorLog::where('visit_date', '>=', $sevenDaysAgo)->distinct('session_id')->count('session_id');
        $totalViews = VisitorLog::count();
        $totalUnique = VisitorLog::distinct('session_id')->count('session_id');

        $dailyRaw = VisitorLog::where('visit_date', '>=', $fourteenDaysAgo)
            ->selectRaw('visit_date, COUNT(*) as views, COUNT(DISTINCT session_id) as uniques')
            ->groupBy('visit_date')
            ->get()
            ->keyBy(fn ($row) => $row->visit_date instanceof \Carbon\Carbon ? $row->visit_date->format('Y-m-d') : substr((string) $row->visit_date, 0, 10));

        $dailyStats = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $row = $dailyRaw->get($d);
            $dailyStats[] = [
                'date' => $d,
                'label' => date('d/m', strtotime($d)),
                'day' => TournamentService::hariId($d),
                'views' => $row ? (int) $row->views : 0,
                'uniques' => $row ? (int) $row->uniques : 0,
            ];
        }
        $maxDailyViews = max(1, collect($dailyStats)->max('views'));

        $topPages = VisitorLog::selectRaw('path, COALESCE(MAX(page_title), path) as page_title, COUNT(*) as views, COUNT(DISTINCT session_id) as uniques')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(8)
            ->get();

        $mobileViews = VisitorLog::where('device_type', 'mobile')->count();
        $desktopViews = VisitorLog::where('device_type', 'desktop')->count();
        $recentVisits = VisitorLog::orderByDesc('id')->limit(15)->get();

        return view('admin.analytics', compact(
            'liga',
            'todayViews',
            'todayUnique',
            'weekViews',
            'weekUnique',
            'totalViews',
            'totalUnique',
            'dailyStats',
            'maxDailyViews',
            'topPages',
            'mobileViews',
            'desktopViews',
            'recentVisits'
        ));
    }

    public function resetAnalytics()
    {
        VisitorLog::truncate();

        return back()->with('success', 'Data statistik pengunjung berhasil direset.');
    }

    public function updateLiga(Request $request)
    {
        $liga = Liga::current();
        $request->validate([
            'nama_liga' => 'required|string|max:80',
            'musim' => 'nullable|string|max:40',
            'google_analytics_id' => ['nullable', 'string', 'max:40', 'regex:/^(G|GT|UA|AW)-[A-Za-z0-9-]+$/i'],
            'app_icon' => 'nullable|file|mimes:png,jpg,jpeg,webp,ico|max:1024',
            'hapus_app_icon' => 'nullable|boolean',
            'app_tagline' => 'nullable|string|max:160',
            'footer_text' => 'nullable|string|max:160',
            'kontak_panitia' => 'nullable|string|max:120',
            'theme_color' => ['nullable', 'string', 'max:20', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'tentang_aplikasi' => 'nullable|string|max:5000',
        ], [
            'google_analytics_id.regex' => 'Format Google Analytics ID tidak valid (contoh: G-XXXXXXXXXX).',
            'app_icon.mimes' => 'Icon aplikasi harus berupa file PNG, JPG, WEBP, atau ICO (maks. 1 MB).',
            'app_icon.max' => 'Ukuran icon aplikasi maksimal 1 MB.',
            'theme_color.regex' => 'Format warna tema harus berupa kode hex 6 digit (contoh: #4f46e5).',
        ]);

        $gaId = trim((string) ($request->google_analytics_id ?? ''));
        $themeColor = trim((string) ($request->theme_color ?? ''));
        $appIconPath = $liga->app_icon;

        // Hapus icon lama jika diminta
        if ($request->boolean('hapus_app_icon') && !$request->hasFile('app_icon')) {
            $this->deleteAppIconFile($appIconPath);
            $appIconPath = null;
        }

        // Upload icon baru dengan verifikasi konten/magic bytes (anti-SVG/PHP/fake upload)
        if ($request->hasFile('app_icon')) {
            $file = $request->file('app_icon');
            $ext = strtolower($file->getClientOriginalExtension());
            $realPath = $file->getRealPath();

            $isValidIcon = false;
            if ($ext === 'ico') {
                $fp = @fopen($realPath, 'rb');
                $head = $fp ? fread($fp, 4) : '';
                if ($fp) {
                    fclose($fp);
                }
                // ICO magic bytes: 00 00 01 00
                $isValidIcon = ($head === "\x00\x00\x01\x00");
            } else {
                $imgInfo = @getimagesize($realPath);
                $isValidIcon = is_array($imgInfo) && in_array($imgInfo[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true);
            }

            if (!$isValidIcon) {
                return back()->withErrors([
                    'app_icon' => 'File icon tidak valid atau rusak. Gunakan berkas PNG, JPG, WEBP, atau ICO asli.',
                ])->withInput();
            }

            $destDir = public_path('uploads/app');
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            $safeFilename = 'app-icon-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $file->move($destDir, $safeFilename);

            $this->deleteAppIconFile($appIconPath);
            $appIconPath = 'uploads/app/' . $safeFilename;
        }

        $updateData = [
            'nama_liga' => trim($request->nama_liga),
            'musim' => trim($request->musim ?? ''),
            'google_analytics_id' => $gaId !== '' ? strtoupper($gaId) : null,
            'app_icon' => $appIconPath,
        ];

        // Hanya timpa field konfigurasi tambahan jika dikirim oleh form agar request parsial tetap aman
        if ($request->has('app_tagline')) {
            $val = trim((string) $request->app_tagline);
            $updateData['app_tagline'] = $val !== '' ? $val : null;
        }
        if ($request->has('footer_text')) {
            $val = trim((string) $request->footer_text);
            $updateData['footer_text'] = $val !== '' ? $val : null;
        }
        if ($request->has('kontak_panitia')) {
            $val = trim((string) $request->kontak_panitia);
            $updateData['kontak_panitia'] = $val !== '' ? $val : null;
        }
        if ($request->has('theme_color')) {
            $updateData['theme_color'] = $themeColor !== '' ? strtolower($themeColor) : null;
        }
        if ($request->has('tentang_aplikasi')) {
            $val = trim((string) $request->tentang_aplikasi);
            $updateData['tentang_aplikasi'] = $val !== '' ? $val : null;
        }

        $liga->update($updateData);

        return back()->with('success', 'Pengaturan liga & aplikasi berhasil disimpan.');
    }

    private function deleteAppIconFile(?string $relativePath): void
    {
        $path = trim((string) ($relativePath ?? ''));
        if ($path === '' || str_contains($path, '..') || !str_starts_with($path, 'uploads/app/')) {
            return;
        }
        $full = public_path($path);
        if (is_file($full)) {
            @unlink($full);
        }
    }

    public function testFcm(Request $request, FcmService $fcm)
    {
        $validated = $request->validate([
            'judul' => 'nullable|string|max:120',
            'pesan' => 'nullable|string|max:255',
        ]);

        if (!$fcm->isEnabled()) {
            return back()->with('warning', 'FCM belum diaktifkan. Set FCM_ENABLED=true di file .env lalu jalankan php artisan config:clear.');
        }

        if (!$fcm->isServerReady()) {
            return back()->with('danger', 'File Service Account JSON FCM tidak ditemukan atau tidak valid. Periksa FCM_CREDENTIALS_PATH di .env.');
        }

        if (FcmToken::count() === 0) {
            return back()->with('warning', 'Belum ada browser yang berlangganan notifikasi. Buka halaman publik, klik ikon lonceng di navbar, lalu izinkan notifikasi terlebih dahulu.');
        }

        $title = trim((string) ($validated['judul'] ?? '')) ?: 'Tes Notifikasi Liga Dam Batu';
        $body = trim((string) ($validated['pesan'] ?? '')) ?: 'Jika notifikasi ini muncul, konfigurasi FCM Web Push Anda sudah aktif dan berhasil!';

        $res = $fcm->sendTestNotification($title, $body, route('home', [], false));

        if ($res['sent'] > 0) {
            $details = [];
            if ($res['removed'] > 0) {
                $details[] = "{$res['removed']} token kadaluarsa dihapus";
            }
            if ($res['failed'] > 0) {
                $details[] = "{$res['failed']} gagal";
            }
            $suffix = $details !== [] ? ' (' . implode(', ', $details) . ').' : '.';

            return back()->with('success', "Test notifikasi FCM berhasil dikirim ke {$res['sent']} perangkat{$suffix}");
        }

        return back()->with('danger', "Test notifikasi FCM gagal terkirim (gagal: {$res['failed']}, token kadaluarsa dihapus: {$res['removed']}). Periksa log Laravel dan konfigurasi Firebase.");
    }

    public function gantiPassword(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'lama' => 'required',
            'baru' => 'required|min:8|same:ulang',
            'ulang' => 'required',
        ]);

        if (!Hash::check($request->lama, $user->password)) {
            return back()->with('danger', 'Password lama tidak sesuai.');
        }

        $user->update([
            'password' => Hash::make($request->baru),
        ]);

        return back()->with('success', 'Password admin berhasil diperbarui.');
    }

    public function backup()
    {
        $liga = Liga::current();
        $tims = Tim::where('liga_id', $liga->id)->get()->toArray();
        $pertandingans = Pertandingan::where('liga_id', $liga->id)->get()->toArray();
        $posters = Poster::where('liga_id', $liga->id)->get()->toArray();
        $beritas = Berita::where('liga_id', $liga->id)->get()->toArray();

        $data = [
            'app' => 'LIGA DAM BATU - LARAVEL 12',
            'exported_at' => now()->toIso8601String(),
            'liga' => $liga->toArray(),
            'tims' => $tims,
            'pertandingans' => $pertandingans,
            'posters' => $posters,
            'beritas' => $beritas,
        ];

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $filename = 'backup-dambatu-' . date('Ymd-His') . '.json';

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function uploadDb(Request $request)
    {
        $request->validate([
            'db_file' => 'required|file|max:51200', // max 50MB
        ]);

        $file = $request->file('db_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $realPath = $file->getRealPath() ?: $file->getPathname();

        if (empty($realPath) || !is_readable($realPath)) {
            return back()->with('danger', 'File upload sementara tidak dapat dibaca. Periksa konfigurasi upload_tmp_dir PHP.');
        }

        // Cek header magic bytes untuk mendeteksi apakah berkas SQLite
        $fp = @fopen($realPath, 'rb');
        $header = $fp ? fread($fp, 16) : '';
        if ($fp) fclose($fp);
        $isSqlite = strpos($header, 'SQLite format 3') === 0 || in_array($ext, ['sqlite', 'sqlite3', 'db']);

        try {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            }
            DB::beginTransaction();

            $liga = Liga::current();
            $now = now();

            if ($ext === 'json' && !$isSqlite) {
                $content = file_get_contents($realPath);
                $data = json_decode($content, true);

                if (!isset($data['liga']) || !isset($data['tims'])) {
                    throw new \Exception('Struktur file JSON backup tidak valid.');
                }

                $liga->update([
                    'nama_liga' => $data['liga']['nama_liga'] ?? $liga->nama_liga,
                    'musim' => $data['liga']['musim'] ?? $liga->musim,
                    'tanggal_mulai' => $this->normalizeDate($data['liga']['tanggal_mulai'] ?? null),
                    'tanggal_selesai' => $this->normalizeDate($data['liga']['tanggal_selesai'] ?? null),
                    'status' => $data['liga']['status'] ?? 'draft',
                    'jumlah_meja' => $data['liga']['jumlah_meja'] ?? 2,
                    'hari_pertandingan' => $data['liga']['hari_pertandingan'] ?? '1,2,3,4,5,6,7',
                    'tanggal_libur' => isset($data['liga']['tanggal_libur']) && is_array($data['liga']['tanggal_libur'])
                        ? implode(',', $data['liga']['tanggal_libur'])
                        : ($data['liga']['tanggal_libur'] ?? null),
                ]);

                DB::table('pertandingans')->where('liga_id', $liga->id)->delete();
                DB::table('tims')->where('liga_id', $liga->id)->delete();

                $validTeamIds = [];
                $timRecords = [];
                foreach ($data['tims'] as $t) {
                    $timId = (int) $t['id'];
                    $validTeamIds[] = $timId;
                    $timRecords[] = [
                        'id' => $timId,
                        'liga_id' => $liga->id,
                        'nama_tim' => $t['nama_tim'],
                        'pemain1' => $t['pemain1'] ?? '',
                        'pemain2' => $t['pemain2'] ?? '',
                        'status' => $t['status'] ?? 1,
                        'created_at' => $this->normalizeDateTime($t['created_at'] ?? null) ?? $now,
                        'updated_at' => $this->normalizeDateTime($t['updated_at'] ?? null) ?? $now,
                    ];
                }
                if (!empty($timRecords)) {
                    DB::table('tims')->insert($timRecords);
                }

                if (!empty($data['pertandingans'])) {
                    $matchRecords = [];
                    foreach ($data['pertandingans'] as $p) {
                        $pemenangId = (!empty($p['pemenang_id']) && in_array((int)$p['pemenang_id'], $validTeamIds, true))
                            ? (int) $p['pemenang_id']
                            : null;

                        $matchRecords[] = [
                            'id' => (int) $p['id'],
                            'liga_id' => $liga->id,
                            'ronde' => $p['ronde'] ?? 1,
                            'nomor_pertandingan' => $p['nomor_pertandingan'] ?? 1,
                            'tanggal' => $this->normalizeDate($p['tanggal'] ?? null),
                            'waktu' => $this->normalizeTime($p['waktu'] ?? null),
                            'lokasi' => $p['lokasi'] ?: null,
                            'tim_home' => (int) $p['tim_home'],
                            'tim_away' => (int) $p['tim_away'],
                            'skor_home' => (int) ($p['skor_home'] ?? 0),
                            'skor_away' => (int) ($p['skor_away'] ?? 0),
                            'pemenang_id' => $pemenangId,
                            'status' => $p['status'] ?? 'belum_main',
                            'catatan' => $p['catatan'] ?: null,
                            'created_at' => $this->normalizeDateTime($p['created_at'] ?? null) ?? $now,
                            'updated_at' => $this->normalizeDateTime($p['updated_at'] ?? null) ?? $now,
                        ];
                    }
                    foreach (array_chunk($matchRecords, 50) as $chunk) {
                        DB::table('pertandingans')->insert($chunk);
                    }
                }

                if (isset($data['posters']) && is_array($data['posters'])) {
                    DB::table('posters')->where('liga_id', $liga->id)->delete();
                    $posterRecords = [];
                    foreach ($data['posters'] as $pt) {
                        if (empty($pt['file_path'])) {
                            continue;
                        }
                        $posterRecords[] = [
                            'liga_id' => $liga->id,
                            'judul' => $pt['judul'] ?? null,
                            'deskripsi' => $pt['deskripsi'] ?? null,
                            'file_path' => $pt['file_path'],
                            'urutan' => (int) ($pt['urutan'] ?? 1),
                            'is_active' => isset($pt['is_active']) ? (bool) $pt['is_active'] : true,
                            'created_at' => $this->normalizeDateTime($pt['created_at'] ?? null) ?? $now,
                            'updated_at' => $this->normalizeDateTime($pt['updated_at'] ?? null) ?? $now,
                        ];
                    }
                    if (!empty($posterRecords)) {
                        DB::table('posters')->insert($posterRecords);
                    }
                }

                if (isset($data['beritas']) && is_array($data['beritas'])) {
                    DB::table('beritas')->where('liga_id', $liga->id)->delete();
                    $validUserIds = User::pluck('id')->all();
                    $fallbackUserId = Auth::id();
                    $beritaRecords = [];
                    foreach ($data['beritas'] as $br) {
                        if (empty($br['judul']) || empty($br['slug'])) {
                            continue;
                        }
                        $uid = (!empty($br['user_id']) && in_array((int) $br['user_id'], $validUserIds, true))
                            ? (int) $br['user_id']
                            : $fallbackUserId;
                        $beritaRecords[] = [
                            'liga_id' => $liga->id,
                            'user_id' => $uid,
                            'judul' => $br['judul'],
                            'slug' => $br['slug'],
                            'kategori' => $br['kategori'] ?? 'Berita',
                            'ringkasan' => $br['ringkasan'] ?? null,
                            'isi' => $br['isi'] ?? '',
                            'format_isi' => ($br['format_isi'] ?? null) === 'html' ? 'html' : null,
                            'gambar' => $br['gambar'] ?? null,
                            'status' => $br['status'] ?? 'draft',
                            'published_at' => $this->normalizeDateTime($br['published_at'] ?? null),
                            'notified_at' => $this->normalizeDateTime($br['notified_at'] ?? null),
                            'views_count' => (int) ($br['views_count'] ?? 0),
                            'likes_count' => (int) ($br['likes_count'] ?? 0),
                            'created_at' => $this->normalizeDateTime($br['created_at'] ?? null) ?? $now,
                            'updated_at' => $this->normalizeDateTime($br['updated_at'] ?? null) ?? $now,
                        ];
                    }
                    foreach (array_chunk($beritaRecords, 30) as $chunk) {
                        DB::table('beritas')->insert($chunk);
                    }
                }
            } elseif ($isSqlite) {
                // Import from SQLite
                $sqlite = new PDO('sqlite:' . $realPath);
                $sqlite->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

                $ligaRow = $sqlite->query('SELECT * FROM liga LIMIT 1')->fetch();
                if (!$ligaRow) {
                    throw new \Exception('Berkas SQLite tidak memiliki tabel liga.');
                }

                $liga->update([
                    'nama_liga' => $ligaRow['nama_liga'] ?? $liga->nama_liga,
                    'musim' => $ligaRow['musim'] ?? $liga->musim,
                    'tanggal_mulai' => $this->normalizeDate($ligaRow['tanggal_mulai'] ?? null),
                    'tanggal_selesai' => $this->normalizeDate($ligaRow['tanggal_selesai'] ?? null),
                    'status' => $ligaRow['status'] ?? 'draft',
                    'jumlah_meja' => $ligaRow['jumlah_meja'] ?? 2,
                    'hari_pertandingan' => $ligaRow['hari_pertandingan'] ?? '1,2,3,4,5,6,7',
                    'tanggal_libur' => $ligaRow['tanggal_libur'] ?? null,
                ]);

                DB::table('pertandingans')->where('liga_id', $liga->id)->delete();
                DB::table('tims')->where('liga_id', $liga->id)->delete();

                $tims = $sqlite->query('SELECT * FROM tim WHERE id_liga=' . (int)$ligaRow['id'])->fetchAll();
                if (empty($tims)) {
                    $tims = $sqlite->query('SELECT * FROM tim')->fetchAll();
                }

                $validTeamIds = [];
                $timRecords = [];
                foreach ($tims as $t) {
                    $timId = (int) $t['id'];
                    $validTeamIds[] = $timId;
                    $timRecords[] = [
                        'id' => $timId,
                        'liga_id' => $liga->id,
                        'nama_tim' => $t['nama_tim'],
                        'pemain1' => $t['pemain1'] ?? '',
                        'pemain2' => $t['pemain2'] ?? '',
                        'status' => $t['status'] ?? 1,
                        'created_at' => $this->normalizeDateTime($t['created_at'] ?? null) ?? $now,
                        'updated_at' => $this->normalizeDateTime($t['updated_at'] ?? null) ?? $now,
                    ];
                }
                if (!empty($timRecords)) {
                    DB::table('tims')->insert($timRecords);
                }

                $pertandingans = $sqlite->query('SELECT * FROM pertandingan WHERE id_liga=' . (int)$ligaRow['id'])->fetchAll();
                if (empty($pertandingans)) {
                    $pertandingans = $sqlite->query('SELECT * FROM pertandingan')->fetchAll();
                }

                $matchRecords = [];
                foreach ($pertandingans as $p) {
                    $pemenangId = (!empty($p['pemenang_id']) && in_array((int)$p['pemenang_id'], $validTeamIds, true))
                        ? (int) $p['pemenang_id']
                        : null;

                    $matchRecords[] = [
                        'id' => (int) $p['id'],
                        'liga_id' => $liga->id,
                        'ronde' => $p['ronde'] ?? 1,
                        'nomor_pertandingan' => $p['nomor_pertandingan'] ?? 1,
                        'tanggal' => $this->normalizeDate($p['tanggal'] ?? null),
                        'waktu' => $this->normalizeTime($p['waktu'] ?? null),
                        'lokasi' => $p['lokasi'] ?: null,
                        'tim_home' => (int) $p['tim_home'],
                        'tim_away' => (int) $p['tim_away'],
                        'skor_home' => (int) ($p['skor_home'] ?? 0),
                        'skor_away' => (int) ($p['skor_away'] ?? 0),
                        'pemenang_id' => $pemenangId,
                        'status' => $p['status'] ?? 'belum_main',
                        'catatan' => $p['catatan'] ?: null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (array_chunk($matchRecords, 50) as $chunk) {
                    DB::table('pertandingans')->insert($chunk);
                }
            } else {
                throw new \Exception('Format berkas harus .json, .sqlite, atau .db.');
            }

            \App\Services\TournamentService::sinkronStatusLiga($liga);

            DB::commit();

            // Atur auto-increment setelah transaksi selesai
            if (DB::getDriverName() === 'mysql') {
                $maxTim = DB::table('tims')->max('id') ?? 0;
                if ($maxTim > 0) {
                    DB::statement('ALTER TABLE tims AUTO_INCREMENT = ' . ($maxTim + 1));
                }
                $maxMatch = DB::table('pertandingans')->max('id') ?? 0;
                if ($maxMatch > 0) {
                    DB::statement('ALTER TABLE pertandingans AUTO_INCREMENT = ' . ($maxMatch + 1));
                }
            }

            return back()->with('success', 'Database berhasil dipulihkan dari berkas yang diunggah!');
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            return back()->with('danger', 'Gagal memulihkan database: ' . $e->getMessage());
        } finally {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            }
        }
    }

    private function normalizeDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $val = trim((string) $value);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $val, $matches)) {
            return $matches[1];
        }

        try {
            return \Carbon\Carbon::parse($val)->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    private function normalizeTime($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $val = trim((string) $value);
        if (preg_match('/^(\d{2}:\d{2}(?::\d{2})?)/', $val, $matches)) {
            return strlen($matches[1]) === 5 ? $matches[1] . ':00' : $matches[1];
        }

        try {
            return \Carbon\Carbon::parse($val)->format('H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Normalisasi string tanggal-waktu (termasuk ISO-8601 UTC) ke format MySQL Y-m-d H:i:s.
     */
    private function normalizeDateTime($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $val = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}$/', $val)) {
            return $val;
        }

        try {
            return \Carbon\Carbon::parse($val)
                ->setTimezone(config('app.timezone', 'UTC'))
                ->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }
}

