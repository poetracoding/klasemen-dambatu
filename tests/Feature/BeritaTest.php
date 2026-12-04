<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Liga;
use App\Models\Poster;
use App\Models\User;
use App\Models\VisitorLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BeritaTest extends TestCase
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

    protected function tearDown(): void
    {
        $dir = public_path('uploads/berita');
        if (is_dir($dir)) {
            foreach (glob($dir . '/berita_*') as $file) {
                @unlink($file);
            }
        }
        parent::tearDown();
    }

    public function test_guest_cannot_access_admin_berita_routes(): void
    {
        $this->get('/admin/berita')->assertRedirect('/login');
        $this->post('/admin/berita', [])->assertRedirect('/login');
        $this->put('/admin/berita/1', [])->assertRedirect('/login');
        $this->post('/admin/berita/1/toggle')->assertRedirect('/login');
        $this->post('/admin/berita/1/publish-now')->assertRedirect('/login');
        $this->delete('/admin/berita/1')->assertRedirect('/login');
    }

    public function test_admin_can_crud_berita_with_unique_slug_and_safe_image_cleanup(): void
    {
        $admin = $this->createAdmin();
        Liga::current();

        $file = UploadedFile::fake()->image('cover.png', 800, 500);
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Hasil Pertandingan Pekan Pertama',
            'kategori' => 'Rekap Laga',
            'ringkasan' => 'Ringkasan singkat laga pembuka.',
            'isi' => "Baris pertama berita.\nBaris kedua berita.",
            'status' => 'published',
            'gambar' => $file,
        ])->assertSessionHas('success');

        $first = Berita::first();
        $this->assertNotNull($first);
        $this->assertEquals('hasil-pertandingan-pekan-pertama', $first->slug);
        $this->assertFileExists(public_path($first->gambar));

        // Judul kembar menghasilkan slug unik -2
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Hasil Pertandingan Pekan Pertama',
            'kategori' => 'Berita',
            'isi' => 'Artikel kedua dengan judul sama.',
            'status' => 'published',
        ])->assertSessionHas('success');

        $second = Berita::orderByDesc('id')->first();
        $this->assertEquals('hasil-pertandingan-pekan-pertama-2', $second->slug);

        // Update berita & toggle status
        $this->actingAs($admin)->put('/admin/berita/' . $second->id, [
            'judul' => 'Judul Berita Diperbarui',
            'kategori' => 'Liputan',
            'ringkasan' => 'Ringkasan baru.',
            'isi' => 'Konten baru.',
            'status' => 'published',
        ])->assertSessionHas('success');
        $this->assertEquals('judul-berita-diperbarui', $second->fresh()->slug);

        $this->actingAs($admin)->post('/admin/berita/' . $second->id . '/toggle')->assertSessionHas('success');
        $this->assertEquals('draft', $second->fresh()->status);

        // Hapus berita pertama -> file fisik ikut terhapus
        $imgPath = $first->gambar;
        $this->actingAs($admin)->delete('/admin/berita/' . $first->id)->assertSessionHas('success');
        $this->assertNull(Berita::find($first->id));
        $this->assertFileDoesNotExist(public_path($imgPath));
    }

    public function test_upload_rejects_php_and_svg_files_and_public_output_escapes_xss(): void
    {
        $admin = $this->createAdmin();
        Liga::current();

        // Tolak file .php
        $phpFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Tes Upload PHP',
            'kategori' => 'Berita',
            'isi' => 'Isi berita.',
            'status' => 'published',
            'gambar' => $phpFile,
        ])->assertSessionHasErrors('gambar');

        // Tolak file .svg (rawan XSS inline SVG)
        $svgFile = UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml');
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Tes Upload SVG',
            'kategori' => 'Berita',
            'isi' => 'Isi berita.',
            'status' => 'published',
            'gambar' => $svgFile,
        ])->assertSessionHasErrors('gambar');

        // Uji sanitasi XSS pada judul & isi berita
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Judul Aman <script>alert(1)</script>',
            'kategori' => 'Berita',
            'isi' => "Paragraf aman.\n<script>alert('xss')</script>",
            'status' => 'published',
        ])->assertSessionHas('success');

        $berita = Berita::orderByDesc('id')->first();
        $res = $this->get('/berita/' . $berita->slug);
        $res->assertStatus(200);
        $res->assertDontSee('<script>alert(1)</script>', false);
        $res->assertDontSee("<script>alert('xss')</script>", false);
        $res->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_draft_berita_returns_404_and_like_toggle_is_deduplicated_without_dislike(): void
    {
        $liga = Liga::current();
        Poster::query()->delete();
        Poster::create([
            'liga_id' => $liga->id,
            'judul' => 'Info Liga',
            'file_path' => 'peraturan4.png',
            'urutan' => 1,
            'is_active' => true,
        ]);

        $published = Berita::create([
            'liga_id' => $liga->id,
            'judul' => 'Berita Publik Utama',
            'slug' => 'berita-publik-utama',
            'kategori' => 'Berita',
            'isi' => 'Konten berita publik yang aman.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $draft = Berita::create([
            'liga_id' => $liga->id,
            'judul' => 'Berita Draft Rahasia',
            'slug' => 'berita-draft-rahasia',
            'kategori' => 'Berita',
            'isi' => 'Belum boleh tampil.',
            'status' => 'draft',
        ]);

        // Dashboard menampilkan Card Informasi dan Card Berita berdampingan, tanpa berita draft
        $homeRes = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0)'])->get('/');
        $homeRes->assertStatus(200);
        $homeRes->assertSee('id="informasiSection"', false);
        $homeRes->assertSee('id="beritaSection"', false);
        $homeRes->assertSee('Berita Publik Utama');
        $homeRes->assertDontSee('Berita Draft Rahasia');

        // Halaman /berita & detail berita hanya menampilkan yang published dan tidak memiliki tombol dislike
        $listRes = $this->get('/berita');
        $listRes->assertStatus(200);
        $listRes->assertSee('Berita Publik Utama');
        $listRes->assertDontSee('Berita Draft Rahasia');

        $detailRes = $this->get('/berita/' . $published->slug);
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Suka');
        $detailRes->assertDontSee('Dislike');
        $this->assertEquals(1, $published->fresh()->views_count);

        // Draft -> 404 di show maupun like
        $this->get('/berita/' . $draft->slug)->assertStatus(404);
        $this->postJson('/berita/' . $draft->slug . '/like')->assertStatus(404);

        // Toggle Like via AJAX JSON (0 -> 1 -> 0, tidak bisa lebih dari 1 per pengunjung)
        $likeRes1 = $this->postJson('/berita/' . $published->slug . '/like');
        $likeRes1->assertStatus(200)->assertJson([
            'success' => true,
            'liked' => true,
            'likes_count' => 1,
        ]);
        $this->assertEquals(1, $published->fresh()->likes_count);

        $likeRes2 = $this->postJson('/berita/' . $published->slug . '/like');
        $likeRes2->assertStatus(200)->assertJson([
            'success' => true,
            'liked' => false,
            'likes_count' => 0,
        ]);
        $this->assertEquals(0, $published->fresh()->likes_count);

        // Analytics mencatat /berita dan /berita/{slug}
        $this->assertEquals(1, VisitorLog::where('path', '/berita')->where('page_title', 'Berita Turnamen')->count());
        $this->assertEquals(1, VisitorLog::where('path', '/berita/' . $published->slug)->where('page_title', 'Baca Berita')->count());
    }

    public function test_scheduled_berita_stays_hidden_until_published_at_and_supports_publish_now(): void
    {
        $admin = $this->createAdmin();
        Liga::current();

        // Tolak status scheduled tanpa tanggal atau tanggal masa lalu
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Berita Terjadwal Tanpa Waktu',
            'kategori' => 'Berita',
            'isi' => 'Isi berita terjadwal.',
            'status' => 'scheduled',
        ])->assertSessionHasErrors('published_at');

        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Berita Terjadwal Masa Lalu',
            'kategori' => 'Berita',
            'isi' => 'Isi berita terjadwal.',
            'status' => 'scheduled',
            'published_at' => now()->subMinutes(10)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('published_at');

        // Buat berita terjadwal +2 jam ke depan
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Berita Terjadwal Otomatis',
            'kategori' => 'Pengumuman',
            'ringkasan' => 'Ringkasan pengumuman terjadwal.',
            'isi' => 'Berita ini baru boleh tampil setelah jadwal tercapai.',
            'status' => 'scheduled',
            'published_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $scheduled = Berita::orderByDesc('id')->first();
        $this->assertNotNull($scheduled);
        $this->assertEquals('published', $scheduled->status);
        $this->assertTrue($scheduled->isScheduled());
        $this->assertFalse($scheduled->isLive());

        // Halaman admin menampilkan badge Terjadwal
        $this->actingAs($admin)->get('/admin/berita')
            ->assertStatus(200)
            ->assertSee('Terjadwal');

        $hashBefore = $this->getJson('/api/check-update')->json('hash');

        // Sebelum waktu terbit tiba -> tersembunyi di publik & 404 pada detail/like
        $this->get('/')->assertStatus(200)->assertDontSee('Berita Terjadwal Otomatis');
        $this->get('/berita')->assertStatus(200)->assertDontSee('Berita Terjadwal Otomatis');
        $this->get('/berita/' . $scheduled->slug)->assertStatus(404);
        $this->postJson('/berita/' . $scheduled->slug . '/like')->assertStatus(404);

        // Maju waktu 3 jam -> otomatis tampil ke publik, bisa di-like, dan hash check-update berubah
        $this->travel(3)->hours();
        $this->get('/')->assertStatus(200)->assertSee('Berita Terjadwal Otomatis');
        $this->get('/berita')->assertStatus(200)->assertSee('Berita Terjadwal Otomatis');
        $this->get('/berita/' . $scheduled->slug)->assertStatus(200)->assertSee('Berita Terjadwal Otomatis');
        $this->postJson('/berita/' . $scheduled->slug . '/like')->assertStatus(200)->assertJson([
            'success' => true,
            'liked' => true,
            'likes_count' => 1,
        ]);
        $hashAfter = $this->getJson('/api/check-update')->json('hash');
        $this->assertNotEquals($hashBefore, $hashAfter);
        $this->travelBack();

        // Terbitkan sekarang (publish-now) untuk berita terjadwal kedua + edit kembali ke terjadwal
        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Berita Terbit Instan',
            'kategori' => 'Liputan',
            'isi' => 'Siap diterbitkan kapan saja.',
            'status' => 'scheduled',
            'published_at' => now()->addHours(3)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $second = Berita::orderByDesc('id')->first();
        $this->get('/berita/' . $second->slug)->assertStatus(404);

        $this->actingAs($admin)->post('/admin/berita/' . $second->id . '/publish-now')
            ->assertSessionHas('success');
        $this->assertTrue($second->fresh()->isLive());
        $this->get('/berita/' . $second->slug)->assertStatus(200);

        // Kembalikan lagi ke status terjadwal via edit -> publik kembali 404
        $this->actingAs($admin)->put('/admin/berita/' . $second->id, [
            'judul' => 'Berita Terbit Instan',
            'kategori' => 'Liputan',
            'isi' => 'Dijadwalkan ulang 5 jam lagi.',
            'status' => 'scheduled',
            'published_at' => now()->addHours(5)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');
        $this->get('/berita/' . $second->fresh()->slug)->assertStatus(404);
    }

    public function test_admin_can_preview_and_publish_plain_text_with_safe_links(): void
    {
        $input = [
            'judul' => 'Berita dengan tautan',
            'kategori' => 'Berita',
            'isi' => "Lihat [Klasemen](/klasemen), [Nama Tim](/tim/1), dan [Laga](/pertandingan/1).\n"
                . '[Tautan lain](https://example.org/jadwal) [Bahaya](javascript:alert) [Situs lain](//example.org) <b>Teks biasa</b>',
            'status' => 'draft',
        ];

        $this->get('/admin/berita/tulis')->assertRedirect('/login');
        $this->post('/admin/berita/pratinjau', $input)->assertRedirect('/login');

        $this->actingAs($this->createAdmin())->get('/admin/berita/tulis')
            ->assertOk()
            ->assertSee('value="draft" selected', false)
            ->assertSee('id="createBeritaPasteZone"', false)
            ->assertSee('Sisipkan tautan');

        $this->post('/admin/berita/pratinjau', $input + [
            'gambar' => UploadedFile::fake()->image('pratinjau.png', 20, 20),
        ])->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee('data:image/png;base64,', false)
            ->assertSee('href="/tim/1">Nama Tim</a>', false);
        $this->assertDatabaseCount('beritas', 0);

        $this->post('/admin/berita', $input)->assertRedirect(route('admin.berita.index'));
        $berita = Berita::firstOrFail();
        $this->assertStringStartsWith('Lihat Klasemen, Nama Tim, dan Laga.', $berita->excerpt);
        $this->get('/admin/berita/' . $berita->id . '/edit')
            ->assertOk()
            ->assertSee('id="createBeritaPasteZone"', false)
            ->assertSee('Berita dengan tautan');
        $this->put('/admin/berita/pratinjau/' . $berita->id, array_replace($input, ['judul' => 'Judul belum disimpan']))
            ->assertOk()->assertSee('Judul belum disimpan');
        $this->assertSame('Berita dengan tautan', $berita->fresh()->judul);
        $this->get('/berita/' . $berita->slug)->assertNotFound();

        $this->put('/admin/berita/' . $berita->id, array_replace($input, ['status' => 'published']))
            ->assertRedirect(route('admin.berita.index'));
        $this->get('/berita/' . $berita->slug)
            ->assertOk()
            ->assertSee('href="/klasemen">Klasemen</a>', false)
            ->assertSee('href="/pertandingan/1">Laga</a>', false)
            ->assertSee('href="https://example.org/jadwal">Tautan lain</a>', false)
            ->assertDontSee('href="javascript:', false)
            ->assertDontSee('href="//example.org', false)
            ->assertSee('&lt;b&gt;Teks biasa&lt;/b&gt;', false);
    }

    public function test_news_formatting_is_shared_between_preview_and_published_article(): void
    {
        $input = [
            'judul' => 'Catatan Turnamen',
            'kategori' => 'Berita',
            'status' => 'published',
            'isi' => "## Pekan Pertama\n\n**Tebal**, *Miring*, ~~Coret~~\nBaris berikutnya\n\n"
                . "- Tim A\n- Tim B\n\n1. Laga awal\n2. Laga akhir\n\n> Kutipan pemain\n\n"
                . "[**Lihat klasemen**](/klasemen)\n\n![Foto](https://example.org/sampul.png)",
        ];
        $this->actingAs($this->createAdmin())->get('/admin/berita/tulis')
            ->assertOk()
            ->assertSee('Huruf besar')
            ->assertSee('suneditor.min.css')
            ->assertSee('suneditor.min.js');

        $preview = $this->post('/admin/berita/pratinjau', $input)->assertOk();
        $this->post('/admin/berita', $input)->assertRedirect(route('admin.berita.index'));
        $article = $this->get('/berita/catatan-turnamen')->assertOk();

        foreach ([$preview, $article] as $response) {
            $response->assertSee('<h2>Pekan Pertama</h2>', false)
                ->assertSee('<strong>Tebal</strong>', false)
                ->assertSee('<em>Miring</em>', false)
                ->assertSee('<del>Coret</del>', false)
                ->assertSee("<br>\nBaris berikutnya", false)
                ->assertSee("<ul>\n<li>Tim A</li>", false)
                ->assertSee("<ol>\n<li>Laga awal</li>", false)
                ->assertSee("<blockquote>\n<p>Kutipan pemain</p>", false)
                ->assertSee('href="/klasemen"><strong>Lihat klasemen</strong></a>', false)
                ->assertDontSee('src="https://example.org/sampul.png"', false);
        }
        $this->assertStringStartsWith('Pekan Pertama Tebal, Miring, Coret', Berita::firstOrFail()->excerpt);
    }

    public function test_visual_news_editor_sanitizes_and_preserves_supported_formats(): void
    {
        $input = [
            'judul' => 'Berita Editor Visual',
            'kategori' => 'Berita',
            'status' => 'published',
            'format_isi' => 'html',
            'isi' => '<h2>Subjudul</h2><p><strong>Tebal</strong> <em>Miring</em> <u>Garis bawah</u>'
                . ' <s>Coret</s> <a href="/tim/3">Nama Tim</a> <a href="/pertandingan/7">Laga</a></p>'
                . '<ul><li>Tim A<ul><li>Tim B</li></ul></li></ul>'
                . '<blockquote>Kutipan</blockquote><pre>Kode</pre>'
                . '<p onclick="invalid()">Aman <a href="javascript:invalid()">Tautan</a></p>'
                . '<script>invalid()</script><img src="https://example.org/foto.jpg" alt="Foto laga">'
                . '<img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7">'
                . '<p style="text-align: center; color: rgb(120, 0, 0); position: fixed; background-image: url(https://example.org/asset)">Teks berwarna</p>'
                . '<table><tbody><tr><td colspan="2">Tim juara</td></tr></tbody></table><hr>',
        ];
        $this->actingAs($this->createAdmin());
        $preview = $this->post('/admin/berita/pratinjau', $input)->assertOk();
        $this->assertDatabaseCount('beritas', 0);
        $this->post('/admin/berita', $input)->assertRedirect(route('admin.berita.index'));
        $berita = Berita::firstOrFail();
        $article = $this->get('/berita/' . $berita->slug)->assertOk();

        foreach ([$preview, $article] as $response) {
            $response->assertSee('<h2>Subjudul</h2>', false)
                ->assertSee('<strong>Tebal</strong>', false)
                ->assertSee('<em>Miring</em>', false)
                ->assertSee('<u>Garis bawah</u>', false)
                ->assertSee('href="/tim/3">Nama Tim</a>', false)
                ->assertSee('href="/pertandingan/7">Laga</a>', false)
                ->assertSee('<ul><li>Tim A<ul><li>Tim B</li></ul></li></ul>', false)
                ->assertSee('<pre>Kode</pre>', false)
                ->assertDontSee('invalid()')
                ->assertSee('src="https://example.org/foto.jpg" alt="Foto laga" loading="lazy"', false)
                ->assertSee('<p style="text-align: center; color: rgb(120, 0, 0)">Teks berwarna</p>', false)
                ->assertSee('<td colspan="2">Tim juara</td>', false)
                ->assertDontSee('background-image: url(https://example.org/asset)', false)
                ->assertDontSee('src="data:image/gif', false);
        }

        $this->assertSame('html', $berita->format_isi);
        $this->assertStringNotContainsString('invalid()', $berita->isi);
        $this->assertStringStartsWith('Subjudul Tebal Miring Garis bawah', $berita->excerpt);
        $this->get(route('admin.berita.edit', $berita))->assertOk()
            ->assertSee('id="berita-isi"', false)
            ->assertSee('name="format_isi" value="html"', false);
        $this->put(route('admin.berita.update', $berita), array_replace($input, ['isi' => '<p><br></p>']))
            ->assertSessionHasErrors('isi');
    }

    public function test_inline_images_require_admin_and_a_supported_image(): void
    {
        $route = route('admin.berita.media');
        $this->post($route)->assertRedirect('/login');
        $this->actingAs($this->createAdmin())->postJson($route, [
            'file-0' => UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file-0');

        $response = $this->post($route, ['file-0' => UploadedFile::fake()->image('foto-laga.png', 30, 30)]);
        $response->assertOk()->assertJsonStructure(['result' => [['url', 'name', 'size']]]);
        $url = $response->json('result.0.url');
        $this->assertStringStartsWith('/uploads/berita/media/inline_', $url);
        $path = public_path(ltrim($url, '/'));
        try {
            $this->assertFileExists($path);
            $this->post(route('admin.berita.store'), [
                'judul' => 'Foto Laga',
                'kategori' => 'Liputan',
                'isi' => '<p><img src="' . $url . '" alt="Foto laga"></p>',
                'format_isi' => 'html',
                'status' => 'published',
            ])->assertRedirect(route('admin.berita.index'));
            $this->get('/berita/foto-laga')->assertOk()->assertSee($url, false);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_visual_news_editor_preserves_image_alignment_and_rejects_unsafe_classes(): void
    {
        $this->actingAs($this->createAdmin());

        $html = '<div class="se-component se-image-container __se__float-left fixed inset-0">'
            . '<figure style="width: 276px;"><img src="https://example.org/kiri.png" alt="Kiri" data-align="left" data-proportion="true" style="width: 276px; height: 360px;"><figcaption>Klasemen Kiri</figcaption></figure></div>'
            . '<div class="se-component se-image-container __se__float-center" style="min-width: 100%">'
            . '<figure style="width: 100%;"><img src="https://example.org/tengah.png" alt="Tengah" data-align="center" data-proportion="false" style="width: 100%; height: auto;"></figure></div>'
            . '<div class="se-component se-image-container __se__float-right" style="min-width: 9999px">'
            . '<figure style="width: 200px;"><img src="https://example.org/kanan.png" alt="Kanan" data-align="right" style="width: 200px; height: 150px;"></figure></div>'
            . '<p class="text-red-500">Paragraf berita <img src="https://example.org/bad.png" alt="Bad" data-align="javascript:alert(1)" data-proportion="invalid"></p>'
            . '<div><figure style="width: 232px"><img src="https://example.org/lama.png" alt="Lama" style="width: 232px; height: 303px" loading="lazy"></figure></div>';

        $input = [
            'judul' => 'Berita Alignment Gambar',
            'kategori' => 'Berita',
            'status' => 'published',
            'format_isi' => 'html',
            'isi' => $html,
        ];

        $preview = $this->post('/admin/berita/pratinjau', $input)->assertOk();
        $this->post('/admin/berita', $input)->assertRedirect(route('admin.berita.index'));
        $berita = Berita::firstOrFail();

        $this->assertStringContainsString('class="se-component se-image-container __se__float-left"', $berita->isi);
        $this->assertStringContainsString('data-align="left"', $berita->isi);
        $this->assertStringContainsString('data-proportion="true"', $berita->isi);
        $this->assertStringContainsString('__se__float-center', $berita->isi);
        $this->assertStringContainsString('min-width: 100%', $berita->isi);
        $this->assertStringContainsString('data-align="center"', $berita->isi);
        $this->assertStringContainsString('__se__float-right', $berita->isi);
        $this->assertStringContainsString('data-align="right"', $berita->isi);
        $this->assertStringContainsString('src="https://example.org/lama.png"', $berita->isi);
        $this->assertStringNotContainsString('min-width: 9999px', $berita->isi);
        $this->assertStringNotContainsString('fixed inset-0', $berita->isi);
        $this->assertStringNotContainsString('text-red-500', $berita->isi);
        $this->assertStringNotContainsString('javascript:alert', $berita->isi);

        $edit = $this->get(route('admin.berita.edit', $berita))->assertOk();
        $article = $this->get('/berita/' . $berita->slug)->assertOk();

        foreach ([$preview, $article] as $response) {
            $response->assertSee('se-component se-image-container __se__float-left', false)
                ->assertSee('data-align="left"', false)
                ->assertSee('__se__float-center', false)
                ->assertSee('__se__float-right', false)
                ->assertSee('https://example.org/lama.png', false)
                ->assertDontSee('fixed inset-0', false)
                ->assertDontSee('javascript:alert', false);
        }

        // Pada form edit, isi di-render dalam <textarea> (ter-escape HTML) sebelum dimuat SunEditor.
        $edit->assertSee('se-component se-image-container __se__float-left')
            ->assertSee('data-align="left"')
            ->assertSee('data-proportion="true"')
            ->assertSee('__se__float-center')
            ->assertSee('__se__float-right')
            ->assertDontSee('fixed inset-0')
            ->assertDontSee('javascript:alert');
    }

    public function test_multi_emoji_reactions_switch_toggle_and_reject_invalid_reaction(): void
    {
        $admin = $this->createAdmin();
        $liga = Liga::current();

        $berita = Berita::create([
            'liga_id' => $liga->id,
            'judul' => 'Laga Seru Penuh Kejutan',
            'slug' => 'laga-seru-penuh-kejutan',
            'kategori' => 'Liputan',
            'isi' => 'Artikel dengan reaksi multi emoji.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        // Halaman detail menampilkan seluruh emoji positif & tanpa Dislike
        $detail = $this->get('/berita/' . $berita->slug);
        $detail->assertStatus(200);
        $detail->assertSee('❤️');
        $detail->assertSee('😊');
        $detail->assertSee('😂');
        $detail->assertSee('🔥');
        $detail->assertSee('👏');
        $detail->assertDontSee('Dislike');

        // Kirim reaksi tertawa (haha)
        $res1 = $this->postJson('/berita/' . $berita->slug . '/like', ['reaction' => 'haha']);
        $res1->assertStatus(200)->assertJson([
            'success' => true,
            'liked' => true,
            'user_reaction' => 'haha',
            'likes_count' => 1,
            'reaction_counts' => [
                'love' => 0,
                'smile' => 0,
                'haha' => 1,
                'fire' => 0,
                'clap' => 0,
            ],
        ]);

        // Pindah reaksi dari haha ke senyum (smile) -> total tetap 1
        $res2 = $this->postJson('/berita/' . $berita->slug . '/like', ['reaction' => 'smile']);
        $res2->assertStatus(200)->assertJson([
            'success' => true,
            'liked' => true,
            'user_reaction' => 'smile',
            'likes_count' => 1,
            'reaction_counts' => [
                'love' => 0,
                'smile' => 1,
                'haha' => 0,
                'fire' => 0,
                'clap' => 0,
            ],
        ]);

        // Klik reaksi smile lagi -> batal (toggle off)
        $res3 = $this->postJson('/berita/' . $berita->slug . '/like', ['reaction' => 'smile']);
        $res3->assertStatus(200)->assertJson([
            'success' => true,
            'liked' => false,
            'user_reaction' => null,
            'likes_count' => 0,
            'reaction_counts' => [
                'love' => 0,
                'smile' => 0,
                'haha' => 0,
                'fire' => 0,
                'clap' => 0,
            ],
        ]);
        $this->assertEquals(0, $berita->fresh()->likes_count);

        // Reaksi tidak valid (termasuk dislike) ditolak dengan 422
        $this->postJson('/berita/' . $berita->slug . '/like', ['reaction' => 'dislike'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_berita_detail_displays_trending_today_section_ranked_by_engagement(): void
    {
        $admin = $this->createAdmin();
        $liga = Liga::current();

        $lowToday = Berita::create([
            'liga_id' => $liga->id,
            'user_id' => $admin->id,
            'judul' => 'Berita Hari Ini Biasa',
            'slug' => 'berita-hari-ini-biasa',
            'kategori' => 'Berita',
            'isi' => 'Konten biasa.',
            'status' => 'published',
            'published_at' => now()->subMinutes(10),
            'views_count' => 2,
            'likes_count' => 0,
        ]);

        Berita::create([
            'liga_id' => $liga->id,
            'user_id' => $admin->id,
            'judul' => 'Berita Viral Hari Ini',
            'slug' => 'berita-viral-hari-ini',
            'kategori' => 'Rekap Laga',
            'isi' => 'Konten paling ramai dibaca hari ini.',
            'status' => 'published',
            'published_at' => now()->subMinutes(5),
            'views_count' => 80,
            'likes_count' => 15,
        ]);

        $res = $this->get('/berita/' . $lowToday->slug);
        $res->assertStatus(200);
        $res->assertSee('Berita Trending Hari Ini');
        $res->assertSeeInOrder(['Berita Trending Hari Ini', 'Berita Viral Hari Ini', 'Berita Hari Ini Biasa']);
    }

    public function test_triple_dash_separator_renders_as_full_width_horizontal_rule(): void
    {
        $admin = $this->createAdmin();
        $liga = Liga::current();

        $htmlBerita = Berita::create([
            'liga_id' => $liga->id,
            'user_id' => $admin->id,
            'judul' => 'Berita Dengan Pemisah Garis',
            'slug' => 'berita-dengan-pemisah-garis',
            'kategori' => 'Rekap Laga',
            'format_isi' => 'html',
            'isi' => '<p>Paragraf satu.<br /><br />---<br />Sumber: AI.</p><p>---</p><p>Skor --- tetap teks biasa.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/berita/' . $htmlBerita->slug)
            ->assertOk()
            ->assertSee('<hr>', false)
            ->assertSee('Sumber: AI.')
            ->assertSee('Skor --- tetap teks biasa.')
            ->assertDontSee('<p>---</p>', false)
            ->assertDontSee('<br />---<br />', false);

        $textBerita = Berita::create([
            'liga_id' => $liga->id,
            'user_id' => $admin->id,
            'judul' => 'Berita Teks Polos Pemisah',
            'slug' => 'berita-teks-polos-pemisah',
            'kategori' => 'Berita',
            'format_isi' => 'text',
            'isi' => "Isi berita.\n\n---\n\nSumber: Redaksi.",
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/berita/' . $textBerita->slug)
            ->assertOk()
            ->assertSee('<hr />', false)
            ->assertSee('Sumber: Redaksi.');
    }

    public function test_crimson_editorial_style_is_applied_consistently_across_berita_views(): void
    {
        $admin = $this->createAdmin();
        $liga = Liga::current();

        $berita = Berita::create([
            'liga_id' => $liga->id,
            'user_id' => $admin->id,
            'judul' => 'Konsistensi Gaya Editorial Crimson',
            'slug' => 'konsistensi-gaya-editorial-crimson',
            'kategori' => 'Rekap Laga',
            'ringkasan' => 'Ringkasan editorial yang muncul di standfirst.',
            'isi' => 'Paragraf singkat untuk menguji estimasi menit baca dan tampilan konsisten.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('#5a050c', false)
            ->assertSee('font-editorial', false)
            ->assertSee('1 mnt');

        $this->get('/berita')
            ->assertOk()
            ->assertSee('#5a050c', false)
            ->assertSee('font-editorial', false)
            ->assertSee('1 mnt');

        $this->get('/berita/' . $berita->slug)
            ->assertOk()
            ->assertSee('#5a050c', false)
            ->assertSee('font-editorial', false)
            ->assertSee('1 menit baca')
            ->assertSee('Ringkasan editorial yang muncul di standfirst.');
    }
}
