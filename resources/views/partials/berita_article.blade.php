@php
    $plainBody = method_exists($berita, 'bodyText') ? (string) $berita->bodyText() : trim(strip_tags((string) ($berita->isi ?? '')));
    $wordCount = str_word_count($plainBody);
    $readMinutes = max(1, (int) ceil($wordCount / 200));
    $displayDate = $berita->published_at ?? $berita->created_at ?? now();
    $authorName = $berita->author?->name ?? 'Redaksi';
    $authorInitial = mb_strtoupper(mb_substr(trim($authorName) ?: 'R', 0, 1));

    $badgeTheme = match ($berita->kategori) {
        'Rekap Laga' => 'bg-amber-400 text-[#450a0a] border-amber-300/80',
        'Liputan' => 'bg-rose-500/90 text-white border-rose-300/50',
        'Pengumuman' => 'bg-white text-[#7a0b15] border-white/80',
        default => 'bg-emerald-400 text-slate-950 border-emerald-200/80',
    };
@endphp

<!-- Editorial Crimson Magazine Masthead -->
<header class="relative overflow-hidden bg-gradient-to-br from-[#5a050c] via-[#880d1a] to-[#3b040a] text-white">
    <div class="h-1 w-full bg-gradient-to-r from-red-600 via-amber-400 to-red-600" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-20 w-64 h-64 rounded-full bg-rose-500/15 blur-2xl" aria-hidden="true"></div>

    <div class="relative px-6 pt-7 sm:px-10 sm:pt-9 {{ !empty($coverUrl) ? 'pb-12 sm:pb-14' : 'pb-7 sm:pb-9' }}">
        <div class="flex flex-wrap items-center justify-between gap-2.5 mb-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider border shadow-xs {{ $badgeTheme }}">
                    {{ $berita->kategori }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-white/10 border border-white/15 text-rose-100">
                    <i class="bi bi-clock" aria-hidden="true"></i> {{ $readMinutes }} menit baca
                </span>
            </div>

            @unless ($isPreview)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-black/20 border border-white/10 text-rose-100">
                    <i class="bi bi-eye text-amber-300" aria-hidden="true"></i>
                    <span class="tabular-nums font-bold text-white">{{ number_format($berita->views_count) }}</span> dibaca
                </span>
            @endunless
        </div>

        <h1 class="font-editorial text-2xl sm:text-[2.1rem] lg:text-[2.3rem] font-bold text-white tracking-tight leading-[1.18] mb-6">
            {{ $berita->judul }}
        </h1>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-white/15">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-amber-400 text-[#450a0a] text-xs font-black flex items-center justify-center shadow-xs shrink-0" aria-hidden="true">
                    {{ $authorInitial }}
                </div>
                <div>
                    <div class="text-xs font-bold text-white">{{ $authorName }}</div>
                    <div class="text-[11px] text-rose-200/90">Redaksi {{ $liga->nama_liga ?? 'Liga Dam Batu' }}</div>
                </div>
            </div>

            <div class="inline-flex items-center gap-1.5 text-xs font-medium text-rose-100">
                <i class="bi bi-calendar3 text-amber-300" aria-hidden="true"></i>
                <time datetime="{{ $displayDate->toIso8601String() }}">{{ $displayDate->format('d M Y, H:i') }} WIB</time>
            </div>
        </div>
    </div>
</header>

<!-- Cover Image overlapping masthead -->
@if (!empty($coverUrl))
    <figure class="-mt-6 sm:-mt-8 mx-5 sm:mx-9 relative z-10 rounded-2xl overflow-hidden shadow-lg ring-4 ring-white dark:ring-slate-900 bg-slate-100 dark:bg-slate-800">
        <img src="{{ $coverUrl }}" alt="{{ $berita->judul }}" class="w-full max-h-[460px] object-cover">
    </figure>
@endif

<!-- Editorial Paper Reading Area -->
<div class="px-6 py-7 sm:px-10 sm:py-9 bg-[#fffdfa] dark:bg-slate-900">
    @if (!empty($berita->ringkasan))
        <div class="border-l-4 border-[#990d1b] dark:border-rose-500 bg-rose-50/50 dark:bg-rose-950/25 px-5 py-4 rounded-r-2xl text-base sm:text-[17px] text-slate-800 dark:text-slate-200 leading-relaxed font-medium mb-7">
            {{ $berita->ringkasan }}
        </div>
    @endif

    <div id="berita-article-body" class="berita-body font-scale-md">
        {!! $berita->renderBody() !!}
    </div>
</div>
