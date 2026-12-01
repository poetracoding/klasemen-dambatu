<?php

namespace Tests\Feature;

use App\Models\Liga;
use App\Models\Pertandingan;
use App\Models\Tim;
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
}
