# Hasil Review UI/UX Pro Max — Portal Liga Dam Batu

**Tanggal Audit:** 29 November 2026  
**Status Perbaikan:** Tahap 1 & Tahap 2 (Aksesibilitas Keyboard, Focus Ring, Skip-Link, `scroll-padding`, `prefers-reduced-motion`, Tombol Jeda Running Text, `role="dialog" aria-modal="true"` pada 17 modal, `rel="noopener noreferrer"` pada seluruh link `_blank`, `<h1>` Detail Pertandingan, `type="button"` History, dan `loading="lazy"` Berita) **telah diterapkan & diverifikasi**.  
**Metode:** Audit menyeluruh berbasis standar `ui-ux-pro-max` (WCAG 2.2 AA, Mobile-First Responsive, Dark Mode Contrast Parity, Keyboard & Screen Reader Accessibility, dan Performa Frontend) terhadap seluruh **46 file Blade** (2 layout, 14 halaman publik, 17 halaman admin, 13 partial) serta aset CSS/JS utama.

---

## 1. Ringkasan Eksekutif

Secara keseluruhan, portal **Liga Dam Batu** sudah memiliki fondasi UI/UX modern yang sangat baik: dukungan **Dark Mode** yang sudah dipoles hingga alert/tabel, **Mobile Bottom Navigation Bar**, **Arena 5 Game 3D** dengan panduan bermain dan tombol keluar layar penuh, serta fitur interaktif seperti **Perbandingan Tim (H2H)**, **Polling**, dan **Reaksi Berita**.

Namun, audit menemukan beberapa celah penting pada **aksesibilitas keyboard & modal**, **dukungan `prefers-reduced-motion`**, **keamanan link `target="_blank"`**, **konsistensi Dark Mode eksplisit di sebagian view admin/publik**, serta **performa produksi (Tailwind CDN)**.

| Dimensi Evaluasi | Skor | Status | Catatan Singkat |
| :--- | :---: | :---: | :--- |
| **Visual & Hierarki Informasi** | 8.8 / 10 | Sangat Baik | Kartu bersih, tipografi jelas, micro-interactions rapi |
| **Responsif Mobile (< 768px)** | 8.2 / 10 | Baik | Bottom nav + safe-area sudah ada; cek scroll tabel & sticky offset |
| **Dark Mode Consistency** | 8.4 / 10 | Baik | Global CSS sudah solid, beberapa halaman masih minim kelas `dark:` eksplisit |
| **Aksesibilitas (Keyboard & ARIA)** | 6.2 / 10 | Perlu Perbaikan | Fokus ring terhapus di 5 tombol, 15+ modal tanpa `role="dialog"`, belum ada skip-link |
| **Motion & Preferensi Pengguna** | 5.5 / 10 | Perlu Perbaikan | Belum ada `@media (prefers-reduced-motion: reduce)` di `style.css` |
| **Keamanan & Best Practice HTML** | 7.5 / 10 | Cukup Baik | 23 link `target="_blank"` tanpa `rel="noopener noreferrer"`, 1 `<img>` tanpa `alt` |
| **Performa Frontend** | 7.0 / 10 | Cukup Baik | Masih memuat `cdn.tailwindcss.com` (runtime compiler) alih-alih Vite build |

---

## 2. Temuan Prioritas Tinggi (P0 & P1)

### P0-1. Fokus Keyboard Hilang (`focus:outline-none` Tanpa Pengganti) & Belum Ada `scroll-padding`
- **Standar `ui-ux-pro-max` (High / WCAG 2.2 AA):** Jangan menghapus outline fokus tanpa menggantinya dengan `focus-visible:ring-2`. Elemen fokus juga tidak boleh tertutup sticky navbar atau bottom bar (*Focus Not Obscured*).
- **Lokasi Terdampak:**
  - `resources/views/layouts/app.blade.php` (baris 256, 262, 265 — tombol FCM bell, toggle tema, dan hamburger mobile)
  - `resources/views/layouts/admin.blade.php` (baris 225, 228 — tombol toggle tema dan hamburger mobile)
  - `resources/views/admin/berita.blade.php` (2 elemen dengan `focus:outline-none`)
- **Rekomendasi:**
  - Ganti `focus:outline-none` menjadi `focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900`.
  - Tambahkan pada `html` di `public/assets/css/style.css`:
    ```css
    html {
        scroll-padding-top: 5rem;    /* offset sticky navbar 64px */
        scroll-padding-bottom: 5rem; /* offset mobile bottom nav 64px */
    }
    ```
  - Tambahkan **Skip to Main Content** (`<a href="#main-content" class="sr-only focus:not-sr-only ...">Langsung ke konten utama</a>`) di `layouts/app.blade.php` dan `layouts/admin.blade.php`.

### P0-2. Seluruh Modal Belum Menggunakan Semantik Dialog (`role="dialog"`, `aria-modal="true"`)
- **Standar `ui-ux-pro-max` (High):** Modal harus mendeklarasikan `role="dialog"`, `aria-modal="true"`, `aria-labelledby`, serta mengembalikan fokus saat ditutup agar pengguna keyboard dan screen reader tidak terjebak di belakang overlay.
- **Lokasi Terdampak (15 modal):**
  - **Game Publik:** `#roundEndModal`, `#rulesModal` (`game.blade.php`), `#chessResultModal`, `#chessRulesModal` (`admin/catur.blade.php`), `#flappyRulesModal` (`admin/flappy_bird.blade.php`), `#ludoWinModal`, `#ludoRulesModal` (`admin/ludo_queen.blade.php`), `#monoShmModal`, `#monoAuctionModal`, `#monoTradeModal`, `#monoCardModal`, `#monoEndModal`, `#monoRulesModal` (`admin/monopoli.blade.php`).
  - **Admin CRUD:** `#editModal` (`admin/tim.blade.php`), `#slotModal` (`admin/jadwal.blade.php`), `#editPosterModal` (`admin/poster.blade.php`), `#editBeritaModal` (`admin/berita.blade.php`).
- **Rekomendasi:** Tambahkan atribut `role="dialog" aria-modal="true" aria-labelledby="..."` pada container tiap modal dan pastikan tombol `Escape` menutup modal aktif.

### P0-3. Belum Mendukung `@media (prefers-reduced-motion: reduce)`
- **Standar `ui-ux-pro-max` (High):** Pengguna dengan sensitivitas vestibular harus dihormati preferensi OS-nya.
- **Lokasi Terdampak:** `public/assets/css/style.css` (animasi `.animate-marquee-scroll` pada running text, `.ldb-fade-in`, `.animate-pulse`, serta animasi kocok/lempar batu 3D di `game.blade.php` dan `champion_confetti.blade.php`).
- **Rekomendasi:**
  - Tambahkan blok `@media (prefers-reduced-motion: reduce)` di `public/assets/css/style.css` untuk menghentikan/memperlambat animasi marquee, pulse, dan transisi.
  - Sediakan tombol **Jeda / Putar** pada *Running Text Ticker* (`partials/running_text.blade.php`) agar sesuai kriteria WCAG untuk konten auto-scroll.

### P1-1. 23 Tautan `target="_blank"` Tanpa `rel="noopener noreferrer"`
- **Dampak:** Celah keamanan *reverse tabnabbing* dan pemborosan proses memori browser pada tab baru.
- **Lokasi Terdampak:**
  - Publik: `dashboard.blade.php` (baris 35, 92, 425, 656), `jadwal.blade.php` (baris 25), `jadwal_hari.blade.php` (baris 25), `klasemen.blade.php` (baris 18).
  - Admin: `admin/dashboard.blade.php` (201, 204), `admin/jadwal.blade.php` (30, 36), `admin/berita.blade.php` (38, 201, 223), `admin/poster.blade.php` (22, 125), `admin/pengaturan.blade.php` (98), `admin/report.blade.php` (33), `admin/tim.blade.php` (14), `admin/tren_tim.blade.php` (107).
- **Rekomendasi:** Tambahkan `rel="noopener noreferrer"` pada seluruh tautan `target="_blank"`.

### P1-2. Temuan Semantik HTML & Gambar
- **Gambar tanpa `alt`:** `resources/views/dashboard.blade.php:690` (`<img id="modalPeraturanImg" ...>`) belum memiliki atribut `alt`.
- **Halaman tanpa `<h1>`:** `resources/views/pertandingan_detail.blade.php` tidak memiliki heading `<h1>` utama (mengganggu struktur dokumen & SEO).
- **Tombol tanpa `type`:** `resources/views/history.blade.php` memiliki 1 `<button>` tanpa `type="button"` / `type="submit"`.
- **Ikon dekoratif tanpa `aria-hidden="true"`:** Mayoritas ikon `<i class="bi ...">` di sebelah teks belum diberi `aria-hidden="true"`, sehingga screen reader dapat membacakan karakter kosong/simbol yang tidak relevan.

### P1-3. Performa Produksi — Tailwind Play CDN (`cdn.tailwindcss.com`)
- **Lokasi Terdampak:** `resources/views/layouts/app.blade.php:23`, `resources/views/layouts/admin.blade.php:8`, `resources/views/admin/login.blade.php:8`.
- **Dampak:** Tailwind Play CDN mengompilasi CSS di sisi browser (JS runtime ~100KB+), menyebabkan potensi *FOUC* (flash of unstyled content), ketergantungan pada CDN eksternal, dan skor Lighthouse Performance lebih rendah di HP kelas menengah.
- **Rekomendasi:** Migrasi ke build statis **Vite + Tailwind CSS** (`npm run build`) agar CSS terkompresi, mendukung *caching* jangka panjang, dan jauh lebih cepat di jaringan seluler.

---

## 3. Audit Terperinci per Kelompok Halaman

### A. Halaman Publik (14 Halaman)

| Halaman | Mobile | Dark Mode | A11y | Temuan & Saran Spesifik |
| :--- | :---: | :---: | :---: | :--- |
| **`dashboard.blade.php`** | Baik | Baik | Cukup | File sangat besar (969 baris) dengan 15 inline `onclick`; tambahkan `alt` pada `#modalPeraturanImg` (L690), `rel="noopener noreferrer"` pada 4 link `_blank`, dan bungkus tabel mini klasemen dengan `overflow-x-auto`. |
| **`klasemen.blade.php`** | Baik | Sangat Baik | Baik | Kontras Juara #1 di mode gelap sudah bagus. Tambahkan `rel="noopener noreferrer"` pada tombol Cetak PDF (L18). |
| **`perbandingan.blade.php`** | Sangat Baik | Sangat Baik | Baik | Sudah responsif dan kontras di kedua mode. Pertimbangkan menambahkan tombol *quick-compare* (mis. #1 vs #2) dan `aria-label` pada progress bar peluang menang. |
| **`jadwal.blade.php` & `jadwal_hari.blade.php`** | Baik | Baik | Cukup | Tambahkan `rel="noopener noreferrer"` pada tombol PDF dan atribut `for`/`id` pada label filter. |
| **`history.blade.php`** | Baik | Baik | Cukup | Tambahkan `type="button"` pada tombol tanpa atribut `type`. |
| **`pertandingan_detail.blade.php`** | Baik | Baik | Perlu `<h1>` | Tambahkan heading `<h1>` untuk judul duel kedua tim agar struktur heading rapi. |
| **`tim_detail.blade.php`** | Baik | Baik | Baik | Sudah rapi; pertimbangkan menambahkan warna `dark:` eksplisit pada kartu profil agar tidak bergantung penuh pada override `style.css`. |
| **`berita.blade.php` & `berita_detail.blade.php`** | Baik | Cukup | Cukup | `berita.blade.php` belum memakai kelas `dark:` eksplisit (masih mengandalkan override global `style.css`). Tambahkan `loading="lazy"` pada gambar daftar berita. |
| **`tentang.blade.php`** | Sangat Baik | Sangat Baik | Baik | Struktur hero, ringkasan, dan dark mode sudah sangat konsisten. |
| **`games_hub.blade.php`** | Sangat Baik | Sangat Baik | Baik | Kartu statistik personal & lencana sudah rapi, aman (DOM `textContent`), dan responsif. |

### B. Arena 5 Game Publik

| Halaman Game | Mobile | Dark Mode | A11y | Temuan & Saran Spesifik |
| :--- | :---: | :---: | :---: | :--- |
| **`game.blade.php` (Dam Batu 3D)** | Sangat Baik | Sangat Baik | Baik | Sudah ada `aria-label` pada batu domino, panduan bermain, tombol keluar fullscreen, dan reveal kartu akhir ronde. Tambahkan `role="dialog" aria-modal="true"` pada `#roundEndModal` dan `#rulesModal`. |
| **`admin/monopoli.blade.php`** | Baik | Sangat Baik | Cukup | Sticky quick-action bar mobile sangat membantu; 6 modal perlu `role="dialog" aria-modal="true"`. |
| **`admin/ludo_queen.blade.php`** | Baik | Sangat Baik | Cukup | Tambahkan `role="dialog"` pada `#ludoWinModal` & `#ludoRulesModal`, serta `aria-live="polite"` pada status giliran dadu. |
| **`admin/catur.blade.php`** | Baik | Sangat Baik | Cukup | Tambahkan `role="dialog"` pada `#chessResultModal` & `#chessRulesModal` dan dukungan navigasi papan via keyboard untuk aksesibilitas penuh. |
| **`admin/flappy_bird.blade.php`** | Sangat Baik | Sangat Baik | Cukup | Tambahkan `role="dialog"` pada `#flappyRulesModal` dan pastikan tombol tap mobile memiliki kontras jelas di tema langit siang/malam. |

### C. Panel Admin (12 Halaman Manajemen + Login)

| Halaman Admin | Mobile | Dark Mode | A11y | Temuan & Saran Spesifik |
| :--- | :---: | :---: | :---: | :--- |
| **`admin/dashboard.blade.php`** | Cukup | Baik | Cukup | Bungkus 2 tabel ringkasan dengan `overflow-x-auto` agar tidak melebar di layar 375px; tambahkan `rel="noopener noreferrer"` pada 2 link `_blank`. |
| **`admin/tim.blade.php`** | Baik | Baik | Cukup | `#editModal` perlu `role="dialog" aria-modal="true"`; lengkapi label `for`/`id` pada form input. |
| **`admin/jadwal.blade.php`** | Baik | Baik | Cukup | `#slotModal` perlu `role="dialog"`; tambahkan `rel="noopener noreferrer"` pada 2 link `_blank`. |
| **`admin/pertandingan.blade.php`** | Baik | Cukup | Cukup | Belum ada kelas `dark:` eksplisit; tambahkan `aria-label` pada input skor home/away di setiap baris agar jelas untuk screen reader. |
| **`admin/berita.blade.php` & `admin/poster.blade.php`** | Baik | Cukup | Cukup | Modal edit perlu `role="dialog"`; tambahkan `rel="noopener noreferrer"` pada link pratinjau `_blank`. |
| **`admin/pengaturan*.blade.php`** | Baik | Cukup | Cukup | `pengaturan.blade.php`, `pengaturan_backup.blade.php`, dan `pengaturan_password.blade.php` belum memiliki kelas `dark:` eksplisit (saat ini tertolong override `style.css`). Pastikan semua `<label>` memiliki `for` yang terhubung ke `id` input. |
| **`admin/analytics.blade.php`, `admin/report.blade.php`, `admin/tren_tim.blade.php`** | Baik | Baik | Cukup | Sudah menggunakan `overflow-x-auto` pada tabel; tambahkan `rel="noopener noreferrer"` pada link `_blank`. |
| **`admin/login.blade.php`** | Sangat Baik | Sangat Baik | Baik | Sudah mendukung password manager dan paste. Pertimbangkan tombol toggle *lihat/sembunyikan password* dengan `aria-label`. |

---

## 4. Hal-Hal yang Sudah Sangat Baik (Pertahankan)

1. **Mobile Bottom Navigation Bar (`layouts/app.blade.php`):** 5 menu utama tepat sesuai batas optimal navigasi mobile (3–5 item), lengkap dengan `safe-area-inset-bottom` dan `print:hidden`.
2. **Dark Mode Contrast Override (`public/assets/css/style.css`):** Override menyeluruh untuk seluruh alert pastel (`bg-*-50/100` & `text-*-900`) dan baris Juara #1 klasemen sudah sangat rapi dan terbaca.
3. **Panduan Bermain & Fullscreen Exit di 5 Game (`partials/game_ux_enhancements.blade.php` & `partials/game_fs_exit.blade.php`):** Memberikan orientasi langsung bagi pemain baru dan tombol keluar layar penuh yang mudah dijangkau di HP.
4. **Open Graph & SEO Meta (`partials/app_head_meta.blade.php`):** Pratinjau link WhatsApp sudah dinamis untuk beranda, detail berita, dan detail pertandingan.
5. **Keamanan Output:** Seluruh konten dinamis menggunakan Blade escaping (`{{ }}` / `nl2br(e())`) dan manipulasi DOM aman di `games_hub.blade.php`.

---

## 5. Rencana Perbaikan Bertahap (Rekomendasi Eksekusi)

### Tahap 1 — Quick Wins (Dampak Tinggi, Risiko Rendah)
1. Tambahkan `scroll-padding-top/bottom` dan `@media (prefers-reduced-motion: reduce)` di `public/assets/css/style.css`.
2. Tambahkan **Skip-to-Content link** dan ganti `focus:outline-none` dengan `focus-visible:ring-2` pada `layouts/app.blade.php` & `layouts/admin.blade.php`.
3. Tambahkan `rel="noopener noreferrer"` pada seluruh 23 tautan `target="_blank"`.
4. Perbaiki 3 temuan HTML cepat: `alt` di `dashboard.blade.php:690`, `<h1>` di `pertandingan_detail.blade.php`, dan `type="button"` di `history.blade.php`.
5. Tambahkan `overflow-x-auto` pada tabel di `dashboard.blade.php` dan `admin/dashboard.blade.php`.

### Tahap 2 — Penguatan Aksesibilitas Modal & Form
1. Tambahkan `role="dialog" aria-modal="true" aria-labelledby="..."` dan handler tombol `Escape` pada seluruh 15 modal (game & admin).
2. Tambahkan tombol Jeda/Putar pada *Running Text Ticker* (`partials/running_text.blade.php`).
3. Hubungkan seluruh `<label for="...">` dengan `id` input pada form pengaturan dan CRUD admin.

### Tahap 3 — Optimasi Performa Produksi
1. Ganti `cdn.tailwindcss.com` menjadi build produksi **Vite + Tailwind CSS** untuk menghilangkan compile runtime di browser dan mempercepat waktu muat mobile.
2. Tambahkan `loading="lazy"` pada gambar non-above-the-fold di daftar berita dan poster.
