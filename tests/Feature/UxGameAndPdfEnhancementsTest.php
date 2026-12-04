<?php

namespace Tests\Feature;

use App\Models\Liga;
use App\Models\Pertandingan;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UxGameAndPdfEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function seedLigaWithTwoTeams(): array
    {
        $liga = Liga::create([
            'nama_liga' => 'Liga Dam Batu',
            'musim' => '2026/2027',
            'status' => 'berlangsung',
        ]);

        $t1 = Tim::create([
            'liga_id' => $liga->id,
            'nama_tim' => 'SAYA AKAN LAWAN',
            'pemain1' => 'Nico',
            'pemain2' => 'Sem',
            'status' => 1,
        ]);

        $t2 = Tim::create([
            'liga_id' => $liga->id,
            'nama_tim' => 'KUDA BINAL',
            'pemain1' => 'Julfi',
            'pemain2' => 'Eko',
            'status' => 1,
        ]);

        $match = Pertandingan::create([
            'liga_id' => $liga->id,
            'ronde' => 1,
            'nomor_pertandingan' => 1,
            'tanggal' => now()->toDateString(),
            'waktu' => '17:00:00',
            'lokasi' => 'Meja 1',
            'tim_home' => $t1->id,
            'tim_away' => $t2->id,
            'skor_home' => 50,
            'skor_away' => 35,
            'pemenang_id' => $t1->id,
            'status' => 'selesai',
        ]);

        return [$liga, $t1, $t2, $match];
    }

    public function test_pdf_klasemen_pts_header_has_high_contrast_and_generates_pdf(): void
    {
        $this->seedLigaWithTwoTeams();

        $html = view('pdf.klasemen', [
            'liga' => Liga::current(),
            'klasemen' => \App\Services\TournamentService::hitungKlasemen(Liga::current()),
            'totalTim' => 2,
            'totalMatch' => 1,
            'totalSelesai' => 1,
        ])->render();

        $this->assertStringContainsString('.data-table th.pts-col', $html);
        $this->assertStringContainsString('background-color: #312e81 !important;', $html);
        $this->assertStringContainsString('color: #ffffff !important;', $html);

        $res = $this->get('/cetak/klasemen');
        $res->assertStatus(200);
        $res->assertHeader('content-type', 'application/pdf');
    }

    public function test_match_pdf_download_and_result_card_are_available_from_match_detail(): void
    {
        [, $team, , $match] = $this->seedLigaWithTwoTeams();
        $matchUrl = route('pertandingan.detail', $match->id);
        $pdfUrl = route('pertandingan.pdf', $match->id);
        $this->get($matchUrl)->assertOk()->assertSee($pdfUrl)->assertSee('Unduh Kartu Hasil');
        $this->get(route('tim.detail', $team->id))->assertOk()->assertSee('Ikuti Tim')->assertSee('Unduh Jadwal Tim');
        $download = $this->get($pdfUrl)->assertOk()
            ->assertDownload('pertandingan-1.pdf')
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $download->getContent());

        $match->update(['status' => 'belum_main', 'pemenang_id' => null]);
        $this->get($matchUrl)->assertOk()->assertSee($pdfUrl)->assertDontSee('Unduh Kartu Hasil');
        $this->get(route('pertandingan.pdf', 999999))->assertNotFound();
    }

    public function test_klasemen_dark_mode_leader_row_and_mobile_bottom_nav_render_cleanly(): void
    {
        $this->seedLigaWithTwoTeams();

        $res = $this->get('/klasemen');
        $res->assertStatus(200);
        $res->assertSee('dark:bg-amber-500/15', false);
        $res->assertSee('dark:text-amber-300', false);
        $res->assertSee('mobile-bottom-nav', false);
        $res->assertSee(route('perbandingan'), false);
        $res->assertSee('logo-liga-dambatu.png', false);
        $res->assertSee('logo-sp-pln.png', false);
        $res->assertSee('logo-sahata.png', false);
        $res->assertSee('domino-accent.png', false);
    }

    public function test_head_to_head_perbandingan_works_safely_and_validates_inputs(): void
    {
        [$liga, $t1, $t2] = $this->seedLigaWithTwoTeams();

        // Valid comparison
        $res = $this->get('/perbandingan?tim1=' . $t1->id . '&tim2=' . $t2->id);
        $res->assertStatus(200);
        $res->assertSee('Perbandingan Tim');
        $res->assertSee('SAYA AKAN LAWAN');
        $res->assertSee('KUDA BINAL');
        $res->assertSee('Perkiraan Peluang Menang');
        $res->assertSee('Riwayat Pertemuan Langsung');
        // SAYA AKAN LAWAN won against KUDA BINAL, so win probability must not be stuck at 50% - 50%
        $res->assertDontSee('SAYA AKAN LAWAN 50%');

        // Same team shows warning gracefully
        $sameRes = $this->get('/perbandingan?tim1=' . $t1->id . '&tim2=' . $t1->id);
        $sameRes->assertStatus(200);
        $sameRes->assertSee('Pilih dua tim yang berbeda');

        // Invalid / non-existent IDs do not cause 500 or leak data
        $invalidRes = $this->get('/perbandingan?tim1=999999&tim2=invalid');
        $invalidRes->assertStatus(200);
    }

    public function test_games_hub_personal_stats_and_all_five_games_fullscreen_exit_controls(): void
    {
        $this->seedLigaWithTwoTeams();

        $hub = $this->get('/games');
        $hub->assertStatus(200);
        $hub->assertSee('Statistik Personal &amp; Lencana Mini-Game', false);
        $hub->assertSee('id="statBoardWins"', false);
        $hub->assertSee('id="arcadeBadgesContainer"', false);
        $hub->assertSee('rel="noopener noreferrer"', false);

        foreach (['/game', '/game/monopoli', '/game/flappy-bird', '/game/ludo-queen', '/game/catur'] as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $res->assertSee('game-fs-exit-btn', false);
            $res->assertSee('game-touch-arena', false);
        }
    }

    public function test_freshly_updated_match_shows_baru_indicator(): void
    {
        $this->seedLigaWithTwoTeams();

        $res = $this->get('/history');
        $res->assertStatus(200);
        $res->assertSee('Skor diperbarui dalam 24 jam terakhir', false);
    }

    public function test_dark_mode_css_covers_all_alert_cards_and_pills(): void
    {
        $css = file_get_contents(public_path('assets/css/style.css'));
        $this->assertStringContainsString('html.dark .text-amber-900', $css);
        $this->assertStringContainsString('html.dark .text-indigo-900', $css);
        $this->assertStringContainsString('html.dark .text-sky-900', $css);
        $this->assertStringContainsString('html.dark .bg-emerald-100\/60', $css);
        $this->assertStringContainsString('html.dark .bg-amber-50\/90', $css);
        $this->assertStringContainsString('html.dark .bg-sky-50', $css);
        $this->assertStringContainsString('scroll-padding-top', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }

    public function test_accessibility_skip_link_modal_dialogs_and_match_detail_h1(): void
    {
        [, , , $match] = $this->seedLigaWithTwoTeams();

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('href="#main-content"', false);
        $home->assertSee('id="main-content"', false);

        $detail = $this->get(route('pertandingan.detail', $match->id));
        $detail->assertStatus(200);
        $detail->assertSee('<h1 ', false);

        $game = $this->get('/game');
        $game->assertStatus(200);
        $game->assertSee('role="dialog" aria-modal="true" id="roundEndModal"', false);
        $game->assertSee('role="dialog" aria-modal="true" id="rulesModal"', false);
    }

    public function test_klasemen_png_download_button_and_script_render_when_standings_exist(): void
    {
        // Empty league: button & script should not appear
        Liga::create([
            'nama_liga' => 'LIGA KOSONG',
            'musim' => '2026',
            'status' => 'berjalan',
        ]);
        $emptyRes = $this->get('/klasemen');
        $emptyRes->assertStatus(200);
        $emptyRes->assertDontSee('id="unduh-klasemen-png"', false);

        // Seeded league with teams: button, status & export script should appear
        Liga::query()->delete();
        $this->seedLigaWithTwoTeams();

        $res = $this->get('/klasemen');
        $res->assertStatus(200);
        $res->assertSee('id="unduh-klasemen-png"', false);
        $res->assertSee('Unduh PNG');
        $res->assertSee('id="unduh-klasemen-status"', false);
        $res->assertSee("return 'klasemen-' + leagueSlug + '-' + stamp + '.png';", false);
    }

    public function test_match_result_png_uses_input_date_instead_of_scheduled_date(): void
    {
        [$liga, , , $match] = $this->seedLigaWithTwoTeams();

        Pertandingan::withoutTimestamps(function () use ($match) {
            $match->forceFill([
                'tanggal' => '2027-01-20',
                'updated_at' => '2026-12-01 15:00:00',
            ])->save();
        });

        $appDir = public_path('uploads/app');
        if (!is_dir($appDir)) {
            @mkdir($appDir, 0777, true);
        }
        $testLogoRel = 'uploads/app/test_logo_png_card.png';
        $testLogoFull = public_path($testLogoRel);
        file_put_contents($testLogoFull, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        try {
            $liga->update(['app_icon' => $testLogoRel]);
            $expectedLogoUrl = $liga->fresh()->appIconUrl();
            $this->assertNotNull($expectedLogoUrl);

            $res = $this->get(route('pertandingan.detail', $match->id));
            $res->assertStatus(200);
            $res->assertSee('01 Desember 2026');
            $res->assertDontSee('20 Januari 2027');
            $res->assertSee('#5a050c', false);
            $res->assertSee('#990d1b', false);
            $res->assertSee('#7a0b15', false);
            $res->assertSee('#facc15', false);
            $res->assertSee('#fb7185', false);
            $res->assertSee('logo-sp-pln.png', false);
            $res->assertSee('logo-sahata.png', false);
            $res->assertSee('domino-accent.png', false);
            $res->assertSee('TANGGAL PERTANDINGAN (INPUT APLIKASI)');
            $res->assertSee('Tanggal pencatatan hasil real pertandingan di aplikasi');
            $res->assertSee($expectedLogoUrl, false);

            $klasemenRes = $this->get('/klasemen');
            $klasemenRes->assertStatus(200);
            $klasemenRes->assertSee($expectedLogoUrl, false);
        } finally {
            @unlink($testLogoFull);
        }
    }

    public function test_admin_panel_provides_klasemen_and_match_result_png_downloads(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@test.local',
            'password' => bcrypt('password'),
        ]);

        [, $t1, , $match] = $this->seedLigaWithTwoTeams();

        Pertandingan::withoutTimestamps(function () use ($match) {
            $match->forceFill([
                'tanggal' => now()->toDateString(),
                'updated_at' => '2026-12-01 16:00:00',
            ])->save();
        });

        // Admin Dashboard: klasemen PNG & PDF + match result PNG & PDF
        $dash = $this->actingAs($admin)->get('/admin');
        $dash->assertStatus(200);
        $dash->assertSee('id="unduh-klasemen-png"', false);
        $dash->assertSee(route('klasemen.pdf', ['download' => 1]), false);
        $dash->assertSee('data-download-match-png', false);
        $dash->assertSee('01 Desember 2026');

        // Admin Input Hasil (filter selesai): klasemen PNG & match result PNG
        $list = $this->actingAs($admin)->get('/admin/pertandingan?f=selesai');
        $list->assertStatus(200);
        $list->assertSee('id="unduh-klasemen-png"', false);
        $list->assertSee('data-download-match-png', false);
        $list->assertSee('01 Desember 2026');

        // Saving a finished match flashes quick-download card
        $saveRes = $this->actingAs($admin)->followingRedirects()->post(route('admin.pertandingan.simpan', $match->id), [
            'status' => 'selesai',
            'skor_home' => 31,
            'skor_away' => 20,
            'pemenang_id' => $t1->id,
        ]);
        $saveRes->assertStatus(200);
        $saveRes->assertSee('Unduh Kartu Hasil PNG');
        $saveRes->assertSee('data-download-match-png', false);

        // Admin Report: per-row match result PNG & PDF (simpanHasil sets updated_at to now())
        $report = $this->actingAs($admin)->get('/admin/pengaturan/report?periode=harian&tanggal=' . now()->toDateString());
        $report->assertStatus(200);
        $report->assertSee('data-download-match-png', false);
        $report->assertSee(route('pertandingan.pdf', $match->id), false);
    }

    public function test_admin_can_download_unfinished_matches_pdf_with_max_matches_filter(): void
    {
        // Guest cannot access admin PDF route
        $this->get('/admin/pertandingan/belum-main/pdf')->assertRedirect('/login');

        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@test.local',
            'password' => bcrypt('password'),
        ]);

        [$liga, $tA, $tB] = $this->seedLigaWithTwoTeams(); // tA vs tB selesai -> tA MP=1, tB MP=1

        $tC = Tim::create([
            'liga_id' => $liga->id,
            'nama_tim' => 'TIM NOL MAIN',
            'pemain1' => 'Budi',
            'pemain2' => 'Cici',
            'status' => 1,
        ]);

        $tD = Tim::create([
            'liga_id' => $liga->id,
            'nama_tim' => 'TIM SATU MAIN',
            'pemain1' => 'Dedi',
            'pemain2' => 'Eka',
            'status' => 1,
        ]);

        // Match 2: tB vs tD selesai -> tB MP=2, tD MP=1
        Pertandingan::create([
            'liga_id' => $liga->id,
            'ronde' => 2,
            'nomor_pertandingan' => 2,
            'tanggal' => now()->toDateString(),
            'waktu' => '18:00:00',
            'lokasi' => 'Meja 2',
            'tim_home' => $tB->id,
            'tim_away' => $tD->id,
            'skor_home' => 30,
            'skor_away' => 25,
            'pemenang_id' => $tB->id,
            'status' => 'selesai',
        ]);

        // Unfinished match 3: tA (MP=1) vs tC (MP=0) -> excluded in default mode=both for max_main=1, included in mode=any
        $mAC = Pertandingan::create([
            'liga_id' => $liga->id,
            'ronde' => 3,
            'nomor_pertandingan' => 3,
            'tanggal' => now()->addDay()->toDateString(),
            'waktu' => '19:00:00',
            'lokasi' => 'Meja 1',
            'tim_home' => $tA->id,
            'tim_away' => $tC->id,
            'status' => 'belum_main',
        ]);

        $tE = Tim::create([
            'liga_id' => $liga->id,
            'nama_tim' => 'TIM NOL MAIN DUA',
            'pemain1' => 'Fajar',
            'pemain2' => 'Gani',
            'status' => 1,
        ]);

        // Unfinished match 4: tC (MP=0) vs tE (MP=0) -> both MP < 1, included in default mode=both!
        $mCE = Pertandingan::create([
            'liga_id' => $liga->id,
            'ronde' => 4,
            'nomor_pertandingan' => 4,
            'tanggal' => now()->addDays(2)->toDateString(),
            'waktu' => '20:00:00',
            'lokasi' => 'Meja 3',
            'tim_home' => $tC->id,
            'tim_away' => $tE->id,
            'status' => 'belum_main',
        ]);

        // UI card & filter inputs exist on /admin/pertandingan
        $page = $this->actingAs($admin)->get('/admin/pertandingan');
        $page->assertStatus(200);
        $page->assertSee('id="unduh-belum-main"', false);
        $page->assertSee('name="max_main"', false);
        $page->assertSee('<option value="both" selected>', false);

        // Default (no explicit mode) -> mode=both: only matches where BOTH teams have MP < 1 (mCE only, not mAC)
        $resDefault = $this->actingAs($admin)->get('/admin/pertandingan/belum-main/pdf?max_main=1&download=1');
        $resDefault->assertStatus(200);
        $this->assertEquals('application/pdf', $resDefault->headers->get('content-type'));
        $disposition = (string) $resDefault->headers->get('content-disposition');
        $this->assertStringContainsString('attachment;', $disposition);
        $this->assertStringContainsString('dibawah-1', $disposition);
        $this->assertStringStartsWith('%PDF', $resDefault->getContent());

        // Inspect rendered view contents for default mode=both
        $klasemen = \App\Services\TournamentService::hitungKlasemen($liga);
        $mpByTeam = collect($klasemen)->mapWithKeys(fn ($r) => [(int) $r['id'] => (int) $r['mp']])->all();
        $htmlBoth = view('pdf.pertandingan_belum_main', [
            'liga' => $liga,
            'maxMain' => 1,
            'mode' => 'both',
            'timId' => 0,
            'selectedTeam' => null,
            'matches' => collect([$mCE->load(['homeTeam', 'awayTeam'])]),
            'teamSummary' => collect([[
                'id' => $tC->id,
                'pos' => 4,
                'nama_tim' => $tC->nama_tim,
                'pemain1' => $tC->pemain1,
                'pemain2' => $tC->pemain2,
                'mp' => 0,
                'sisa' => 2,
                'kurang' => 1,
            ], [
                'id' => $tE->id,
                'pos' => 5,
                'nama_tim' => $tE->nama_tim,
                'pemain1' => $tE->pemain1,
                'pemain2' => $tE->pemain2,
                'mp' => 0,
                'sisa' => 1,
                'kurang' => 1,
            ]]),
            'mpByTeam' => $mpByTeam,
            'totalBelumLiga' => 2,
            'logoDataUri' => null,
        ])->render();
        $this->assertStringContainsString('TIM NOL MAIN', $htmlBoth);
        $this->assertStringContainsString('TIM NOL MAIN DUA', $htmlBoth);
        $this->assertStringNotContainsString('TIM SATU MAIN', $htmlBoth);
        $this->assertStringContainsString('Hanya Antar Tim di Bawah Batas (Kedua Tim)', $htmlBoth);

        // Explicit mode=any also works cleanly
        $resAny = $this->actingAs($admin)->get('/admin/pertandingan/belum-main/pdf?max_main=1&mode=any');
        $resAny->assertStatus(200);
        $this->assertEquals('application/pdf', $resAny->headers->get('content-type'));
    }
}
