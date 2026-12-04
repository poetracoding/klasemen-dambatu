@extends('layouts.app')

@section('title', $berita->judul)
@section('meta_type', 'article')
@section('meta_title', $berita->judul . ' — ' . ($liga->nama_liga ?? 'Liga Dam Batu'))
@section('meta_description', trim((string) ($berita->ringkasan ?: \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $berita->bodyText()), 160))))
@if ($berita->gambar_url)
    @section('meta_image', url($berita->gambar_url))
@endif

@section('content')
<!-- Reading Progress Bar (Crimson-Gold) -->
<div aria-hidden="true" class="fixed top-16 inset-x-0 z-40 h-[3px] bg-transparent pointer-events-none">
    <div id="berita-reading-progress" class="h-full w-0 bg-gradient-to-r from-[#dc2626] via-[#f59e0b] to-[#990d1b] transition-[width] duration-75"></div>
</div>

<!-- Top Bar: Back + Breadcrumb + Text Size -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2 min-w-0">
        <a href="{{ route('berita.index') }}"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-[#990d1b] dark:text-rose-300 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-rose-300 dark:hover:border-rose-700 shadow-2xs transition-colors cursor-pointer">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Daftar Berita
        </a>
        <nav aria-label="Breadcrumb" class="hidden sm:flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 ml-1">
            <a href="{{ route('home') }}" class="hover:text-[#990d1b] dark:hover:text-rose-400 transition-colors">Dashboard</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('berita.index') }}" class="hover:text-[#990d1b] dark:hover:text-rose-400 transition-colors">Berita</a>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-slate-700 dark:text-slate-300 truncate max-w-[160px]">{{ $berita->kategori }}</span>
        </nav>
    </div>

    <div class="flex items-center gap-2">
        <div role="group" aria-label="Ukuran teks baca"
            class="inline-flex items-center rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-0.5 shadow-2xs">
            <button type="button" data-font-scale="sm" aria-pressed="false" title="Ukuran teks kecil"
                class="font-scale-btn px-2.5 py-1 rounded-lg text-[11px] font-bold text-slate-600 dark:text-slate-300 hover:text-[#990d1b] dark:hover:text-rose-300 transition-colors cursor-pointer">
                A-
            </button>
            <button type="button" data-font-scale="md" aria-pressed="true" title="Ukuran teks normal"
                class="font-scale-btn px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 dark:bg-rose-950/60 text-[#990d1b] dark:text-rose-300 transition-colors cursor-pointer">
                A
            </button>
            <button type="button" data-font-scale="lg" aria-pressed="false" title="Ukuran teks besar"
                class="font-scale-btn px-2.5 py-1 rounded-lg text-xs font-bold text-slate-600 dark:text-slate-300 hover:text-[#990d1b] dark:hover:text-rose-300 transition-colors cursor-pointer">
                A+
            </button>
        </div>
        <a href="{{ route('home') }}" class="sm:hidden text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 transition-colors">
            Dashboard
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <!-- Artikel Utama -->
    <article id="berita-main-article" class="lg:col-span-8 bg-[#fffdfa] dark:bg-slate-900 rounded-3xl border border-stone-200/90 dark:border-slate-800 shadow-xs overflow-hidden">
        @include('partials.berita_article', ['coverUrl' => $berita->gambar_url, 'isPreview' => false])

        <!-- Panel Reaksi & Bagikan -->
        <div class="px-6 py-5 sm:px-10 sm:py-6 bg-stone-50/90 dark:bg-slate-800/40 border-t border-stone-200/70 dark:border-slate-800">
            <div class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-3">
                Bagaimana reaksi Anda terhadap berita ini?
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4">
                @include('partials.berita_reactions', [
                    'berita' => $berita,
                    'counts' => $reactionCounts ?? \App\Models\BeritaLike::emptyCounts(),
                    'userReaction' => $userReaction ?? null,
                    'compact' => false,
                ])

                <div class="flex flex-wrap items-center gap-2">
                    <a href="https://wa.me/?text={{ urlencode($berita->judul . ' - ' . route('berita.show', $berita->slug)) }}"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 border border-emerald-200 dark:border-emerald-800 transition-colors">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i> Bagikan WA
                    </a>
                    <button type="button" onclick="copyBeritaUrl(this)" data-copy-url="{{ route('berita.show', $berita->slug) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition-colors cursor-pointer">
                        <i class="bi bi-link-45deg" aria-hidden="true"></i> <span>Salin Link</span>
                    </button>
                </div>
            </div>
        </div>
    </article>

    <!-- Sidebar Editorial Sticky -->
    <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-5">
        <!-- Berita Trending Hari Ini -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-stone-200/90 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-gradient-to-r from-[#5a050c] to-[#880d1a] flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <i class="bi bi-fire text-amber-300" aria-hidden="true"></i> Berita Trending Hari Ini
                </h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-400 text-[#450a0a]">
                    {{ !empty($trendingIsToday) ? 'Hari Ini' : 'Populer' }}
                </span>
            </div>

            <div class="p-5 sm:p-6">
                @if (!isset($beritaTrendingHariIni) || $beritaTrendingHariIni->isEmpty())
                    <div class="text-xs text-slate-400 py-4 text-center">Belum ada berita trending hari ini.</div>
                @else
                    <div class="divide-y divide-stone-100 dark:divide-slate-800">
                        @foreach ($beritaTrendingHariIni as $idx => $trendItem)
                            @php
                                $rank = $idx + 1;
                                $isCurrent = $trendItem->id === $berita->id;
                                $rankClass = match ($rank) {
                                    1 => 'bg-gradient-to-br from-amber-400 to-amber-500 text-[#450a0a] shadow-xs',
                                    2 => 'bg-rose-100 dark:bg-rose-500/25 text-[#990d1b] dark:text-rose-300',
                                    3 => 'bg-stone-200 dark:bg-slate-700 text-stone-800 dark:text-slate-200',
                                    default => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300',
                                };
                            @endphp
                            <a href="{{ route('berita.show', $trendItem->slug) }}"
                               class="flex items-start gap-3 group py-2.5 first:pt-0 last:pb-0 px-2 -mx-2 rounded-xl transition-colors {{ $isCurrent ? 'bg-rose-50/70 dark:bg-rose-950/30' : 'hover:bg-stone-50 dark:hover:bg-slate-800/60' }}">
                                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black shrink-0 mt-0.5 {{ $rankClass }}">
                                    {{ $rank }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] font-bold text-[#990d1b] dark:text-rose-400">
                                        {{ $trendItem->kategori }}
                                    </div>
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-[#990d1b] dark:group-hover:text-rose-300 transition-colors line-clamp-2 leading-snug">
                                        {{ $trendItem->judul }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 font-mono flex items-center gap-2">
                                        <span><i class="bi bi-eye" aria-hidden="true"></i> {{ (int) $trendItem->views_count }}</span>
                                        <span>&middot;</span>
                                        <span><i class="bi bi-heart-fill text-rose-500" aria-hidden="true"></i> {{ (int) $trendItem->likes_count }}</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Berita Lainnya -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-stone-200/90 dark:border-slate-800 shadow-xs p-5 sm:p-6">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-stone-100 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="bi bi-newspaper text-[#990d1b] dark:text-rose-400" aria-hidden="true"></i> Berita Lainnya
                </h2>
                <a href="{{ route('berita.index') }}" class="text-xs font-semibold text-[#990d1b] dark:text-rose-400 hover:underline">Semua &rarr;</a>
            </div>

            @if ($beritaTerkait->isEmpty())
                <div class="text-xs text-slate-400 py-4 text-center">Belum ada berita lainnya.</div>
            @else
                <div class="divide-y divide-stone-100 dark:divide-slate-800">
                    @foreach ($beritaTerkait as $item)
                        <a href="{{ route('berita.show', $item->slug) }}" class="flex items-start gap-3 group py-2.5 first:pt-0 last:pb-0 rounded-xl px-1.5 -mx-1.5 hover:bg-stone-50 dark:hover:bg-slate-800/60 transition-colors">
                            @if ($item->gambar_url)
                                <img src="{{ $item->gambar_url }}" alt="{{ $item->judul }}" class="w-16 h-14 rounded-xl object-cover border border-stone-200 dark:border-slate-700 shrink-0">
                            @else
                                <div class="w-16 h-14 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-[#990d1b] dark:text-rose-300 border border-rose-100 dark:border-rose-900/60 flex items-center justify-center shrink-0">
                                    <i class="bi bi-newspaper" aria-hidden="true"></i>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-[#990d1b] dark:text-rose-400">{{ $item->kategori }}</div>
                                <div class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-[#990d1b] dark:group-hover:text-rose-300 transition-colors line-clamp-2 leading-snug">
                                    {{ $item->judul }}
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 font-mono">
                                    {{ ($item->published_at ?? $item->created_at)->format('d/m/Y') }} &middot; {{ $item->likes_count }} suka
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Portal Liga (Crimson Card) -->
        <div class="bg-gradient-to-br from-[#5a050c] via-[#880d1a] to-[#3b040a] rounded-3xl p-5 text-white shadow-xs border border-rose-900/60">
            <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-300 mb-1">Portal Liga</div>
            <p class="text-xs text-rose-100/90 leading-relaxed mb-3.5">Pantau klasemen terbaru dan jadwal tanding hari ini secara langsung.</p>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('klasemen') }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-amber-400 text-[#450a0a] hover:bg-amber-300 transition-colors">
                    <i class="bi bi-list-ol" aria-hidden="true"></i> Klasemen
                </a>
                <a href="{{ route('jadwal.hari') }}" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-colors">
                    <i class="bi bi-calendar-day" aria-hidden="true"></i> Jadwal
                </a>
            </div>
        </div>
    </aside>
</div>
@endsection

@section('scripts')
@include('partials.berita_like_script')
<script>
function copyBeritaUrl(btn) {
    const url = btn.getAttribute('data-copy-url');
    if (!url) return;
    const markCopied = function () {
        const span = btn.querySelector('span');
        if (span) {
            span.textContent = 'Tersalin!';
            setTimeout(function () { span.textContent = 'Salin Link'; }, 2000);
        }
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(markCopied);
        return;
    }
    const ta = document.createElement('textarea');
    ta.value = url;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
        document.execCommand('copy');
        markCopied();
    } catch (e) {}
    ta.remove();
}

(function () {
    const progressEl = document.getElementById('berita-reading-progress');
    const articleEl = document.getElementById('berita-main-article');
    if (progressEl && articleEl) {
        let ticking = false;
        const updateProgress = function () {
            ticking = false;
            const rect = articleEl.getBoundingClientRect();
            const total = Math.max(1, articleEl.offsetHeight - window.innerHeight * 0.55);
            const passed = Math.min(total, Math.max(0, 88 - rect.top));
            progressEl.style.width = ((passed / total) * 100).toFixed(1) + '%';
        };
        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(updateProgress);
            }
        }, { passive: true });
        updateProgress();
    }

    const bodyEl = document.getElementById('berita-article-body');
    const scaleBtns = document.querySelectorAll('[data-font-scale]');
    if (bodyEl && scaleBtns.length) {
        const activeClasses = ['bg-rose-50', 'dark:bg-rose-950/60', 'text-[#990d1b]', 'dark:text-rose-300'];
        const idleClasses = ['text-slate-600', 'dark:text-slate-300'];

        const applyScale = function (scale) {
            const safeScale = ['sm', 'md', 'lg'].includes(scale) ? scale : 'md';
            bodyEl.classList.remove('font-scale-sm', 'font-scale-md', 'font-scale-lg');
            bodyEl.classList.add('font-scale-' + safeScale);
            scaleBtns.forEach(function (btn) {
                const isActive = btn.dataset.fontScale === safeScale;
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                activeClasses.forEach(function (c) { btn.classList.toggle(c, isActive); });
                idleClasses.forEach(function (c) { btn.classList.toggle(c, !isActive); });
            });
            try {
                localStorage.setItem('berita_font_scale', safeScale);
            } catch (e) {}
        };

        let savedScale = 'md';
        try {
            savedScale = localStorage.getItem('berita_font_scale') || 'md';
        } catch (e) {}
        applyScale(savedScale);

        scaleBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyScale(btn.dataset.fontScale);
            });
        });
    }
})();
</script>
@endsection
