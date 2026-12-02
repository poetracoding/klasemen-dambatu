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
use App\Services\DatabaseSyncService;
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

    public function backupRestore(DatabaseSyncService $sync)
    {
        $liga = Liga::current();
        $isLocalEnv = $sync->isPullEnvironmentAllowed();
        $syncReady = $sync->canPullFromOnline();
        $syncSourceHost = $sync->configuredSourceHost();
        $syncDisabledReason = $sync->pullStatusReason();

        return view('admin.pengaturan_backup', compact(
            'liga',
            'isLocalEnv',
            'syncReady',
            'syncSourceHost',
            'syncDisabledReason'
        ));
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

    public function backup(DatabaseSyncService $sync)
    {
        $data = $sync->buildExportPayload(Liga::current());

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $filename = 'backup-dambatu-' . date('Ymd-His') . '.json';

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function syncFromOnline(DatabaseSyncService $sync)
    {
        if (!$sync->isPullEnvironmentAllowed()) {
            abort(403, 'Fitur sinkronisasi hanya tersedia di lingkungan lokal.');
        }

        if ($reason = $sync->pullStatusReason()) {
            return back()->with('danger', $reason);
        }

        try {
            $data = $sync->pullPayloadFromOnline();
            $snapshotPath = $sync->saveLocalSafetySnapshot(Liga::current());
            $counts = $sync->restoreFromJsonData($data, Auth::id());

            $msg = "Sinkronisasi dari server online berhasil! ({$counts['tims']} tim, {$counts['pertandingans']} laga, {$counts['posters']} poster, {$counts['beritas']} berita)";
            if ($snapshotPath !== null) {
                $msg .= ' Cadangan lokal sebelum sinkronisasi disimpan di ' . basename($snapshotPath) . '.';
            }

            return back()->with('success', $msg);
        } catch (Throwable $e) {
            return back()->with('danger', 'Gagal sinkronisasi dari server online: ' . $e->getMessage());
        }
    }

    public function uploadDb(Request $request, DatabaseSyncService $sync)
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
        if ($fp) {
            fclose($fp);
        }
        $isSqlite = strpos($header, 'SQLite format 3') === 0 || in_array($ext, ['sqlite', 'sqlite3', 'db'], true);

        if ($ext === 'json' && !$isSqlite) {
            try {
                $content = file_get_contents($realPath);
                $data = json_decode((string) $content, true);
                if (!is_array($data)) {
                    throw new \Exception('Struktur file JSON backup tidak valid.');
                }

                $sync->restoreFromJsonData($data, Auth::id());

                return back()->with('success', 'Database berhasil dipulihkan dari berkas yang diunggah!');
            } catch (Throwable $e) {
                return back()->with('danger', 'Gagal memulihkan database: ' . $e->getMessage());
            }
        }

        if (!$isSqlite) {
            return back()->with('danger', 'Gagal memulihkan database: Format berkas harus .json, .sqlite, atau .db.');
        }

        try {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            }
            DB::beginTransaction();

            $liga = Liga::current();
            $now = now();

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
                'tanggal_mulai' => $sync->normalizeDate($ligaRow['tanggal_mulai'] ?? null),
                'tanggal_selesai' => $sync->normalizeDate($ligaRow['tanggal_selesai'] ?? null),
                'status' => $ligaRow['status'] ?? 'draft',
                'jumlah_meja' => $ligaRow['jumlah_meja'] ?? 2,
                'hari_pertandingan' => $ligaRow['hari_pertandingan'] ?? '1,2,3,4,5,6,7',
                'tanggal_libur' => $ligaRow['tanggal_libur'] ?? null,
            ]);

            DB::table('pertandingans')->where('liga_id', $liga->id)->delete();
            DB::table('tims')->where('liga_id', $liga->id)->delete();

            $tims = $sqlite->query('SELECT * FROM tim WHERE id_liga=' . (int) $ligaRow['id'])->fetchAll();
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
                    'created_at' => $sync->normalizeDateTime($t['created_at'] ?? null) ?? $now,
                    'updated_at' => $sync->normalizeDateTime($t['updated_at'] ?? null) ?? $now,
                ];
            }
            if (!empty($timRecords)) {
                DB::table('tims')->insert($timRecords);
            }

            $pertandingans = $sqlite->query('SELECT * FROM pertandingan WHERE id_liga=' . (int) $ligaRow['id'])->fetchAll();
            if (empty($pertandingans)) {
                $pertandingans = $sqlite->query('SELECT * FROM pertandingan')->fetchAll();
            }

            $matchRecords = [];
            foreach ($pertandingans as $p) {
                $pemenangId = (!empty($p['pemenang_id']) && in_array((int) $p['pemenang_id'], $validTeamIds, true))
                    ? (int) $p['pemenang_id']
                    : null;

                $matchRecords[] = [
                    'id' => (int) $p['id'],
                    'liga_id' => $liga->id,
                    'ronde' => $p['ronde'] ?? 1,
                    'nomor_pertandingan' => $p['nomor_pertandingan'] ?? 1,
                    'tanggal' => $sync->normalizeDate($p['tanggal'] ?? null),
                    'waktu' => $sync->normalizeTime($p['waktu'] ?? null),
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

            TournamentService::sinkronStatusLiga($liga);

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
}

