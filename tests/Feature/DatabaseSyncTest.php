<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Liga;
use App\Models\Pertandingan;
use App\Models\Poster;
use App\Models\Tim;
use App\Models\User;
use App\Services\DatabaseSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DatabaseSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@test.local',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_export_endpoint_fails_closed_404_when_token_unset_or_too_short(): void
    {
        config(['services.sync.export_token' => '']);
        $this->getJson('/api/sync/export')->assertStatus(404);

        config(['services.sync.export_token' => 'short-token']);
        $this->getJson('/api/sync/export')->assertStatus(404);
    }

    public function test_export_endpoint_rejects_missing_invalid_or_expired_hmac_headers(): void
    {
        $token = str_repeat('a', 64);
        config(['services.sync.export_token' => $token]);
        config(['services.sync.max_clock_skew' => 60]);

        $sync = app(DatabaseSyncService::class);

        // 1. Missing headers
        $this->getJson('/api/sync/export')->assertStatus(401);

        // 2. Invalid signature
        $now = time();
        $this->getJson('/api/sync/export', [
            'X-Sync-Timestamp' => (string) $now,
            'X-Sync-Signature' => str_repeat('0', 64),
        ])->assertStatus(401);

        // 3. Expired timestamp (> 60s old) even with valid signature
        $expired = $now - 180;
        $expiredSig = $sync->signRequest($expired, $token);
        $this->getJson('/api/sync/export', [
            'X-Sync-Timestamp' => (string) $expired,
            'X-Sync-Signature' => $expiredSig,
        ])->assertStatus(401);
    }

    public function test_export_endpoint_returns_sanitized_tournament_payload_with_valid_hmac(): void
    {
        $this->createAdmin();
        $liga = Liga::create([
            'nama_liga' => 'Liga Dam Batu Online',
            'musim' => '2026/2027',
            'status' => 'berjalan',
        ]);
        $t1 = Tim::create(['liga_id' => $liga->id, 'nama_tim' => 'TIM ALPHA', 'pemain1' => 'A1', 'pemain2' => 'A2']);
        $t2 = Tim::create(['liga_id' => $liga->id, 'nama_tim' => 'TIM BETA', 'pemain1' => 'B1', 'pemain2' => 'B2']);
        Pertandingan::create([
            'liga_id' => $liga->id,
            'ronde' => 1,
            'nomor_pertandingan' => 1,
            'tim_home' => $t1->id,
            'tim_away' => $t2->id,
            'skor_home' => 31,
            'skor_away' => 20,
            'pemenang_id' => $t1->id,
            'status' => 'selesai',
        ]);

        $token = bin2hex(random_bytes(32));
        config(['services.sync.export_token' => $token]);

        $sync = app(DatabaseSyncService::class);
        $ts = time();
        $sig = $sync->signRequest($ts, $token);

        $res = $this->getJson('/api/sync/export', [
            'X-Sync-Timestamp' => (string) $ts,
            'X-Sync-Signature' => $sig,
        ]);

        $res->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $res->headers->get('cache-control'));
        $this->assertStringContainsString('noindex', (string) $res->headers->get('x-robots-tag'));

        $json = $res->json();
        $this->assertEquals('Liga Dam Batu Online', $json['liga']['nama_liga']);
        $this->assertCount(2, $json['tims']);
        $this->assertCount(1, $json['pertandingans']);
        $this->assertArrayNotHasKey('users', $json);
        $this->assertArrayNotHasKey('sessions', $json);
        $this->assertArrayNotHasKey('fcm_tokens', $json);
    }

    public function test_pull_endpoint_is_blocked_with_403_and_hidden_in_production_environment(): void
    {
        $admin = $this->createAdmin();
        Liga::create(['nama_liga' => 'Liga Prod', 'musim' => '2026', 'status' => 'berjalan']);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $page = $this->actingAs($admin)->get('/admin/pengaturan/backup-restore');
            $page->assertStatus(200);
            $page->assertDontSee('id="sync-online-card"', false);

            $this->actingAs($admin)
                ->withSession(['_token' => 'sync-test-token'])
                ->post('/admin/pengaturan/sync-online', ['_token' => 'sync-test-token'])
                ->assertStatus(403);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_pull_endpoint_rejects_non_https_or_localhost_source_urls(): void
    {
        $admin = $this->createAdmin();
        Liga::create(['nama_liga' => 'Liga Lokal', 'musim' => '2026', 'status' => 'berjalan']);
        $token = str_repeat('b', 64);

        // Non-HTTPS URL
        config([
            'services.sync.source_url' => 'http://dambatu-online.example.com',
            'services.sync.api_token' => $token,
        ]);
        $resHttp = $this->actingAs($admin)->post('/admin/pengaturan/sync-online');
        $resHttp->assertRedirect();
        $resHttp->assertSessionHas('danger');

        // Localhost SSRF attempt even with https
        config([
            'services.sync.source_url' => 'https://127.0.0.1',
            'services.sync.api_token' => $token,
        ]);
        $resLocal = $this->actingAs($admin)->post('/admin/pengaturan/sync-online');
        $resLocal->assertRedirect();
        $resLocal->assertSessionHas('danger');
    }

    public function test_pull_endpoint_fetches_verifies_backs_up_and_restores_online_data(): void
    {
        $admin = $this->createAdmin();
        $localLiga = Liga::create([
            'nama_liga' => 'Liga Lokal Lama',
            'musim' => '2025',
            'status' => 'draft',
        ]);
        Tim::create(['liga_id' => $localLiga->id, 'nama_tim' => 'TIM LAMA', 'pemain1' => 'X', 'pemain2' => 'Y']);

        $token = bin2hex(random_bytes(32));
        config([
            'services.sync.source_url' => 'https://dambatu-online.example.com',
            'services.sync.api_token' => $token,
        ]);

        $remotePayload = [
            'app' => 'LIGA DAM BATU - LARAVEL 12',
            'exported_at' => '2026-12-02T07:00:00+00:00',
            'liga' => [
                'nama_liga' => 'Liga Dam Batu Live',
                'musim' => '2026/2027',
                'tanggal_mulai' => '2026-11-17',
                'tanggal_selesai' => '2027-02-03',
                'status' => 'berjalan',
                'jumlah_meja' => 6,
                'hari_pertandingan' => '2,3,4',
                'tanggal_libur' => null,
            ],
            'tims' => [
                ['id' => 10, 'nama_tim' => 'ONLINE TEAM 1', 'pemain1' => 'P1', 'pemain2' => 'P2', 'status' => 1],
                ['id' => 11, 'nama_tim' => 'ONLINE TEAM 2', 'pemain1' => 'P3', 'pemain2' => 'P4', 'status' => 1],
            ],
            'pertandingans' => [
                [
                    'id' => 50,
                    'ronde' => 1,
                    'nomor_pertandingan' => 1,
                    'tanggal' => '2026-12-01',
                    'waktu' => '17:00:00',
                    'lokasi' => 'Meja 1',
                    'tim_home' => 10,
                    'tim_away' => 11,
                    'skor_home' => 31,
                    'skor_away' => 24,
                    'pemenang_id' => 10,
                    'status' => 'selesai',
                    'catatan' => null,
                ],
            ],
            'posters' => [
                ['judul' => 'Banner Live', 'file_path' => 'uploads/posters/test.png', 'urutan' => 1, 'is_active' => true],
            ],
            'beritas' => [
                [
                    'judul' => 'Berita Sinkron',
                    'slug' => 'berita-sinkron',
                    'kategori' => 'Berita',
                    'isi' => '<p>Konten berita dari server online</p>',
                    'format_isi' => 'html',
                    'status' => 'published',
                    'published_at' => '2026-12-02T05:00:00+00:00',
                ],
            ],
        ];

        $sync = app(DatabaseSyncService::class);
        $beforeFiles = glob(storage_path('app/private/sync-backups/pre-sync-*.json')) ?: [];

        Http::fake([
            'https://dambatu-online.example.com/api/sync/export' => function ($request) use ($sync, $token, $remotePayload) {
                $ts = (int) ($request->header('X-Sync-Timestamp')[0] ?? 0);
                $sig = (string) ($request->header('X-Sync-Signature')[0] ?? '');
                $expected = $sync->signRequest($ts, $token);
                if (!hash_equals($expected, $sig)) {
                    return Http::response(['message' => 'Bad signature'], 401);
                }

                return Http::response($remotePayload, 200);
            },
        ]);

        try {
            $page = $this->actingAs($admin)->get('/admin/pengaturan/backup-restore');
            $page->assertStatus(200);
            $page->assertSee('id="sync-online-card"', false);
            $page->assertSee('https://dambatu-online.example.com');

            $res = $this->actingAs($admin)->post('/admin/pengaturan/sync-online');
            $res->assertRedirect();
            $res->assertSessionHas('success');

            $this->assertDatabaseHas('ligas', ['nama_liga' => 'Liga Dam Batu Live']);
            $this->assertDatabaseMissing('tims', ['nama_tim' => 'TIM LAMA']);
            $this->assertDatabaseHas('tims', ['id' => 10, 'nama_tim' => 'ONLINE TEAM 1']);
            $this->assertDatabaseHas('pertandingans', ['id' => 50, 'skor_home' => 31, 'skor_away' => 24]);
            $this->assertDatabaseHas('posters', ['judul' => 'Banner Live']);
            $this->assertDatabaseHas('beritas', ['slug' => 'berita-sinkron', 'format_isi' => 'html']);

            $afterFiles = glob(storage_path('app/private/sync-backups/pre-sync-*.json')) ?: [];
            $newFiles = array_diff($afterFiles, $beforeFiles);
            $this->assertCount(1, $newFiles);
        } finally {
            $afterFiles = glob(storage_path('app/private/sync-backups/pre-sync-*.json')) ?: [];
            foreach (array_diff($afterFiles, $beforeFiles) as $createdFile) {
                @unlink($createdFile);
            }
        }
    }

    public function test_guest_cannot_access_admin_sync_online_route(): void
    {
        $this->post('/admin/pengaturan/sync-online')->assertRedirect('/login');
    }
}
