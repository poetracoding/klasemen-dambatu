<?php

namespace App\Services;

use App\Models\Berita;
use App\Models\Liga;
use App\Models\Pertandingan;
use App\Models\Poster;
use App\Models\Tim;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DatabaseSyncService
{
    public const MIN_TOKEN_LENGTH = 32;
    public const EXPORT_PATH = '/api/sync/export';
    public const MAX_PAYLOAD_BYTES = 20971520; // 20 MB

    /**
     * Susun payload JSON resmi turnamen tanpa tabel sensitif (users, sessions, fcm_tokens).
     */
    public function buildExportPayload(Liga $liga): array
    {
        return [
            'app' => 'LIGA DAM BATU - LARAVEL 12',
            'exported_at' => now()->toIso8601String(),
            'liga' => $liga->toArray(),
            'tims' => Tim::where('liga_id', $liga->id)->get()->toArray(),
            'pertandingans' => Pertandingan::where('liga_id', $liga->id)->get()->toArray(),
            'posters' => Poster::where('liga_id', $liga->id)->get()->toArray(),
            'beritas' => Berita::where('liga_id', $liga->id)->get()->toArray(),
        ];
    }

    public function signRequest(
        int $timestamp,
        string $token,
        string $method = 'GET',
        string $path = self::EXPORT_PATH
    ): string {
        $canonical = strtoupper($method) . "\n" . $path . "\n" . $timestamp;

        return hash_hmac('sha256', $canonical, $token);
    }

    /**
     * Verifikasi request export pada server online (fail-closed 404 bila token tidak aktif).
     *
     * @return array{ok: bool, status: int, reason: string}
     */
    public function verifyExportRequest(Request $request): array
    {
        $exportToken = trim((string) config('services.sync.export_token', ''));
        if (strlen($exportToken) < self::MIN_TOKEN_LENGTH) {
            return [
                'ok' => false,
                'status' => 404,
                'reason' => 'Not found.',
            ];
        }

        $tsRaw = trim((string) $request->header('X-Sync-Timestamp', ''));
        $sigRaw = trim((string) $request->header('X-Sync-Signature', ''));

        if ($tsRaw === '' || !ctype_digit($tsRaw) || !preg_match('/^[a-f0-9]{64}$/i', $sigRaw)) {
            return [
                'ok' => false,
                'status' => 401,
                'reason' => 'Header autentikasi sinkronisasi tidak lengkap atau tidak valid.',
            ];
        }

        $timestamp = (int) $tsRaw;
        $maxSkew = max(15, (int) config('services.sync.max_clock_skew', 60));
        if (abs(time() - $timestamp) > $maxSkew) {
            return [
                'ok' => false,
                'status' => 401,
                'reason' => 'Timestamp sinkronisasi sudah kedaluwarsa.',
            ];
        }

        $expected = $this->signRequest($timestamp, $exportToken, $request->method(), self::EXPORT_PATH);
        if (!hash_equals($expected, strtolower($sigRaw))) {
            return [
                'ok' => false,
                'status' => 401,
                'reason' => 'Signature HMAC tidak valid.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'reason' => 'OK',
        ];
    }

    public function isPullEnvironmentAllowed(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public function pullStatusReason(): ?string
    {
        if (!$this->isPullEnvironmentAllowed()) {
            return 'Sinkronisasi tarik data hanya diizinkan di lingkungan lokal.';
        }

        $sourceUrl = rtrim(trim((string) config('services.sync.source_url', '')), '/');
        if ($sourceUrl === '') {
            return 'SYNC_SOURCE_URL belum diatur di file .env lokal.';
        }

        $parts = parse_url($sourceUrl);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $isBlockedHost = $host === ''
            || in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test');

        if ($scheme !== 'https' || $isBlockedHost) {
            return 'SYNC_SOURCE_URL wajib menggunakan HTTPS dan menunjuk ke domain server online publik.';
        }

        $apiToken = trim((string) config('services.sync.api_token', ''));
        if (strlen($apiToken) < self::MIN_TOKEN_LENGTH) {
            return 'SYNC_API_TOKEN minimal 32 karakter dan harus sama dengan SYNC_EXPORT_TOKEN di server online.';
        }

        return null;
    }

    public function canPullFromOnline(): bool
    {
        return $this->pullStatusReason() === null;
    }

    public function configuredSourceHost(): ?string
    {
        $sourceUrl = rtrim(trim((string) config('services.sync.source_url', '')), '/');
        if ($sourceUrl === '') {
            return null;
        }

        $parts = parse_url($sourceUrl);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if ($scheme === '' || $host === '') {
            return null;
        }

        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';

        return $scheme . '://' . $host . $port;
    }

    /**
     * Tarik payload JSON dari endpoint read-only server online dengan signature HMAC-SHA256.
     */
    public function pullPayloadFromOnline(): array
    {
        if ($reason = $this->pullStatusReason()) {
            throw new RuntimeException($reason);
        }

        $sourceUrl = rtrim(trim((string) config('services.sync.source_url', '')), '/');
        $apiToken = trim((string) config('services.sync.api_token', ''));
        $timeout = max(5, min(60, (int) config('services.sync.timeout', 20)));
        $timestamp = time();
        $signature = $this->signRequest($timestamp, $apiToken, 'GET', self::EXPORT_PATH);

        $response = Http::timeout($timeout)
            ->withoutRedirecting()
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Sync-Timestamp' => (string) $timestamp,
                'X-Sync-Signature' => $signature,
            ])
            ->get($sourceUrl . self::EXPORT_PATH);

        if ($response->status() !== 200) {
            $detail = '';
            $decodedErr = $response->json();
            if (is_array($decodedErr) && !empty($decodedErr['message'])) {
                $detail = ' (' . $decodedErr['message'] . ')';
            }
            throw new RuntimeException('Server online menolak permintaan sinkronisasi (HTTP ' . $response->status() . ')' . $detail . '.');
        }

        $rawBody = $response->body();
        if (strlen($rawBody) > self::MAX_PAYLOAD_BYTES) {
            throw new RuntimeException('Ukuran data sinkronisasi melebihi batas maksimal 20 MB.');
        }

        $data = json_decode($rawBody, true);
        if (!is_array($data) || !isset($data['liga'], $data['tims']) || !is_array($data['liga']) || !is_array($data['tims'])) {
            throw new RuntimeException('Struktur data JSON dari server online tidak valid.');
        }

        return $data;
    }

    /**
     * Simpan cadangan JSON lokal sebelum menimpa database agar aman bila perlu rollback.
     */
    public function saveLocalSafetySnapshot(Liga $liga): ?string
    {
        $dir = storage_path('app/private/sync-backups');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            return null;
        }

        $filename = 'pre-sync-' . date('Ymd-His') . '-' . Str::lower(Str::random(4)) . '.json';
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;
        $json = json_encode($this->buildExportPayload($liga), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false || @file_put_contents($fullPath, $json) === false) {
            return null;
        }

        // Pertahankan maksimal 5 snapshot terbaru
        $files = glob($dir . DIRECTORY_SEPARATOR . 'pre-sync-*.json') ?: [];
        if (count($files) > 5) {
            usort($files, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));
            foreach (array_slice($files, 5) as $oldFile) {
                @unlink($oldFile);
            }
        }

        return $fullPath;
    }

    /**
     * Pulihkan data turnamen dari array JSON hasil backup/sinkronisasi dalam satu transaksi.
     *
     * @return array{tims: int, pertandingans: int, posters: int, beritas: int}
     */
    public function restoreFromJsonData(array $data, ?int $fallbackUserId = null): array
    {
        if (!isset($data['liga'], $data['tims']) || !is_array($data['liga']) || !is_array($data['tims'])) {
            throw new RuntimeException('Struktur file JSON backup tidak valid.');
        }

        $counts = [
            'tims' => 0,
            'pertandingans' => 0,
            'posters' => 0,
            'beritas' => 0,
        ];

        try {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            }
            DB::beginTransaction();

            $liga = Liga::current();
            $now = now();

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
            if ($timRecords !== []) {
                DB::table('tims')->insert($timRecords);
                $counts['tims'] = count($timRecords);
            }

            if (!empty($data['pertandingans']) && is_array($data['pertandingans'])) {
                $matchRecords = [];
                foreach ($data['pertandingans'] as $p) {
                    $pemenangId = (!empty($p['pemenang_id']) && in_array((int) $p['pemenang_id'], $validTeamIds, true))
                        ? (int) $p['pemenang_id']
                        : null;

                    $matchRecords[] = [
                        'id' => (int) $p['id'],
                        'liga_id' => $liga->id,
                        'ronde' => $p['ronde'] ?? 1,
                        'nomor_pertandingan' => $p['nomor_pertandingan'] ?? 1,
                        'tanggal' => $this->normalizeDate($p['tanggal'] ?? null),
                        'waktu' => $this->normalizeTime($p['waktu'] ?? null),
                        'lokasi' => !empty($p['lokasi']) ? $p['lokasi'] : null,
                        'tim_home' => (int) $p['tim_home'],
                        'tim_away' => (int) $p['tim_away'],
                        'skor_home' => (int) ($p['skor_home'] ?? 0),
                        'skor_away' => (int) ($p['skor_away'] ?? 0),
                        'pemenang_id' => $pemenangId,
                        'status' => $p['status'] ?? 'belum_main',
                        'catatan' => !empty($p['catatan']) ? $p['catatan'] : null,
                        'created_at' => $this->normalizeDateTime($p['created_at'] ?? null) ?? $now,
                        'updated_at' => $this->normalizeDateTime($p['updated_at'] ?? null) ?? $now,
                    ];
                }
                foreach (array_chunk($matchRecords, 50) as $chunk) {
                    DB::table('pertandingans')->insert($chunk);
                }
                $counts['pertandingans'] = count($matchRecords);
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
                if ($posterRecords !== []) {
                    DB::table('posters')->insert($posterRecords);
                    $counts['posters'] = count($posterRecords);
                }
            }

            if (isset($data['beritas']) && is_array($data['beritas'])) {
                DB::table('beritas')->where('liga_id', $liga->id)->delete();
                $validUserIds = User::pluck('id')->all();
                $defaultUserId = $fallbackUserId ?: ($validUserIds[0] ?? null);
                $beritaRecords = [];
                foreach ($data['beritas'] as $br) {
                    if (empty($br['judul']) || empty($br['slug'])) {
                        continue;
                    }
                    $uid = (!empty($br['user_id']) && in_array((int) $br['user_id'], $validUserIds, true))
                        ? (int) $br['user_id']
                        : $defaultUserId;
                    if ($uid === null) {
                        continue;
                    }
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
                $counts['beritas'] = count($beritaRecords);
            }

            TournamentService::sinkronStatusLiga($liga);

            DB::commit();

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

            return $counts;
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            throw $e;
        } finally {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            }
        }
    }

    public function normalizeDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $val = trim((string) $value);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $val, $matches)) {
            return $matches[1];
        }

        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    public function normalizeTime($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $val = trim((string) $value);
        if (preg_match('/^(\d{2}:\d{2}(?::\d{2})?)/', $val, $matches)) {
            return strlen($matches[1]) === 5 ? $matches[1] . ':00' : $matches[1];
        }

        try {
            return Carbon::parse($val)->format('H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }

    public function normalizeDateTime($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $val = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}$/', $val)) {
            return $val;
        }

        try {
            return Carbon::parse($val)
                ->setTimezone(config('app.timezone', 'UTC'))
                ->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }
}
