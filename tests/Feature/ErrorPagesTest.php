<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_404_page_renders_for_unknown_routes(): void
    {
        $res = $this->get('/halaman-tidak-ditemukan-xyz-404');

        $res->assertStatus(404);
        $res->assertSee('Halaman Tidak Ditemukan');
        $res->assertSee('LIGA DAM BATU');
        $res->assertSee('/klasemen', false);
        $res->assertSee('/jadwal', false);
        $res->assertSee('/berita', false);
    }

    public function test_all_error_and_maintenance_views_render_cleanly(): void
    {
        $cases = [
            '400' => 'Permintaan Tidak Valid',
            '401' => 'Perlu Masuk Terlebih Dahulu',
            '402' => 'Akses Terbatas',
            '403' => 'Akses Ditolak',
            '404' => 'Halaman Tidak Ditemukan',
            '419' => 'Sesi Halaman Kedaluwarsa',
            '429' => 'Terlalu Banyak Permintaan',
            '500' => 'Terjadi Gangguan pada Server',
            '503' => 'Sedang Pembaruan &amp; Perawatan Sistem',
        ];

        foreach ($cases as $code => $expectedHeading) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString($code, $html);
            $this->assertStringContainsString($expectedHeading, $html);
            $this->assertStringContainsString('LIGA DAM BATU', $html);
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);

            $withException = view("errors.{$code}", [
                'exception' => new HttpException((int) $code, 'Pesan uji sistem'),
            ])->render();
            $this->assertStringContainsString($code, $withException);
        }
    }

    public function test_maintenance_503_view_includes_auto_refresh_and_rate_limit_429_displays_retry_after(): void
    {
        $html503 = view('errors.503')->render();
        $this->assertStringContainsString('MODE PERAWATAN', $html503);
        $this->assertStringContainsString('Cek Sekarang', $html503);
        $this->assertStringContainsString('maintCountdown', $html503);

        $html429 = view('errors.429', [
            'exception' => new HttpException(429, 'Too Many Requests', null, ['Retry-After' => '45']),
        ])->render();
        $this->assertStringContainsString('45 detik', $html429);
    }
}
