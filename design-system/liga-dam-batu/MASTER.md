# Liga Dam Batu — Design System Master (`Deep Crimson & Gold Esports Editorial`)

Design system resmi untuk seluruh tampilan publik aplikasi **Liga Dam Batu**, menyelaraskan identitas visual portal web dengan poster Klasemen, Rekap Harian, dan Hasil Pertandingan PNG.

## 1. Palet Warna & Token CSS

| Token | Hex | Peran |
| :--- | :--- | :--- |
| `--brand-crimson-950` | `#3b040a` | Dasar gradien masthead & hero |
| `--brand-crimson-900` | `#5a050c` | Masthead utama, score badge, header gelap |
| `--brand-crimson-800` | `#7a0b15` | Header tabel (`<thead>`), hover CTA |
| `--brand-crimson-700` | `#880d1a` | Tengah gradien masthead & card header |
| `--brand-crimson-600` | `#990d1b` | Aksi utama (CTA), link editorial, fokus input, marker list |
| `--brand-crimson-500` | `#dc2626` | Garis aksen atas gradien |
| `--brand-gold-400` | `#facc15` | Aksen juara, header kolom PTS, CTA kontras tinggi di atas Crimson |
| `--brand-gold-500` | `#f59e0b` | Garis progress & transisi aksen emas-merah |
| `--surface-paper` | `#fffdfa` | Permukaan kertas editorial hangat untuk kartu & baca artikel |
| `--surface-public-bg` | `#f6f4f2` | Latar belakang halaman publik (light mode) |

### Warna Semantik (Tetap Dipertahankan)
- **Menang / Selesai**: Emerald (`#059669` / `emerald-50` / `emerald-700`)
- **Berlangsung / Juara / Trophy**: Amber (`#f59e0b` / `amber-50` / `amber-400`)
- **Kalah / Selisih Negatif**: Rose (`#e11d48`)

## 2. Tipografi & Hierarki
- **UI & Tabel Angka**: `'Inter'`, tabular-nums / monospace untuk skor, jam, dan metrik (`MP`, `W`, `L`, `Δ`, `PTS`).
- **Editorial Headline (`.font-editorial`)**: `'Plus Jakarta Sans', 'Inter', sans-serif` (bold/extrabold, `letter-spacing: -0.02em`) untuk judul utama masthead dan kartu berita tanpa kesan kaku serif.
- **Konten Artikel (`.berita-body`)**: ukuran default `1.03125rem` (`16.5px`), `line-height: 1.82`, mendukung skala `A- / A / A+` (`.font-scale-sm|md|lg`).

## 3. Komponen Konsisten Halaman Publik
1. **Navigasi & Ticker**: Garis aksen 3px (`red-600 -> amber-400 -> red-600`) di atas navbar; tab aktif bernuansa `rose-50 / #990d1b` (dark: `rose-950/60 / rose-300`); running text ticker dengan label Deep Crimson + indikator emas.
2. **Masthead Halaman (`.crimson-masthead`)**: Header bergradien Deep Crimson (`from-[#5a050c] via-[#880d1a] to-[#3b040a]`), garis aksen atas 4px, badge pill kategori/musim kontras tinggi, judul `.font-editorial`, dan tombol aksi glass/emas.
3. **Header Tabel (`.crimson-table-head`)**: `bg-[#7a0b15] text-white` pada `klasemen` dan `match_table`, dengan kolom `PTS` bergradien emas pada halaman klasemen.
4. **Aksesibilitas & Dark Mode**: Kontras teks minimal `4.5:1` di kedua mode, ring fokus crimson, target sentuh minimal nyaman di mobile bottom nav, serta menghormati `prefers-reduced-motion`.
