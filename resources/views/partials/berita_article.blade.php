@php
    $plainBody = method_exists($berita, 'bodyText') ? (string) $berita->bodyText() : trim(strip_tags((string) ($berita->isi ?? '')));
    $wordCount = str_word_count($plainBody);
    $readMinutes = max(1, (int) ceil($wordCount / 200));
    $displayDate = $berita->published_at ?? $berita->created_at ?? now();
    $authorName = $berita->author?->name ?? 'Redaksi';
    $authorInitial = mb_strtoupper(mb_substr(trim($authorName) ?: 'R', 0, 1));

    $badgeTheme = match ($berita->kategori) {
        'Rekap Laga' => [
            'wrap' => 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200/80 dark:border-rose-800/70',
            'dot' => 'bg-rose-500',
        ],
        'Liputan' => [
            'wrap' => 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border-indigo-200/80 dark:border-indigo-800/70',
            'dot' => 'bg-indigo-500',
        ],
        'Pengumuman' => [
            'wrap' => 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-200/80 dark:border-amber-800/70',
            'dot' => 'bg-amber-500',
        ],
        default => [
            'wrap' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-800/70',
            'dot' => 'bg-emerald-500',
        ],
    };
@endphp

<div class="p-6 sm:p-9 lg:p-10">
    <!-- Top Meta Badges -->
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ $badgeTheme['wrap'] }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $badgeTheme['dot'] }}" aria-hidden="true"></span>
                {{ $berita->kategori }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                <i class="bi bi-clock" aria-hidden="true"></i> {{ $readMinutes }} menit baca
            </span>
        </div>

        @unless ($isPreview)
            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                <i class="bi bi-eye text-indigo-500 dark:text-indigo-400" aria-hidden="true"></i>
                <span class="tabular-nums font-semibold text-slate-700 dark:text-slate-200">{{ number_format($berita->views_count) }}</span> dibaca
            </span>
        @endunless
    </div>

    <!-- Headline -->
    <h1 class="text-2xl sm:text-[2rem] lg:text-[2.15rem] font-extrabold text-slate-900 dark:text-white tracking-tight leading-[1.22] mb-5">
        {{ $berita->judul }}
    </h1>

    <!-- Author & Published Timestamp Strip -->
    <div class="flex flex-wrap items-center justify-between gap-3 pb-6 mb-6 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-indigo-600 to-violet-600 text-white text-xs font-bold flex items-center justify-center shadow-xs shrink-0" aria-hidden="true">
                {{ $authorInitial }}
            </div>
            <div>
                <div class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $authorName }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400">Redaksi {{ $liga->nama_liga ?? 'Liga Dam Batu' }}</div>
            </div>
        </div>

        <div class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
            <i class="bi bi-calendar3 text-indigo-500 dark:text-indigo-400" aria-hidden="true"></i>
            <time datetime="{{ $displayDate->toIso8601String() }}">{{ $displayDate->format('d M Y, H:i') }} WIB</time>
        </div>
    </div>

    <!-- Cover Image -->
    @if (!empty($coverUrl))
        <figure class="mb-7 rounded-2xl overflow-hidden border border-slate-200/80 dark:border-slate-800 bg-slate-100 dark:bg-slate-800/60 shadow-xs">
            <img src="{{ $coverUrl }}" alt="{{ $berita->judul }}" class="w-full max-h-[460px] object-cover">
        </figure>
    @endif

    <!-- Standfirst / Ringkasan -->
    @if (!empty($berita->ringkasan))
        <div class="border-l-4 border-indigo-500 dark:border-indigo-400 bg-gradient-to-r from-indigo-50/75 to-slate-50/40 dark:from-indigo-950/40 dark:to-slate-800/40 px-5 py-4 rounded-r-2xl text-[15px] sm:text-base text-slate-700 dark:text-slate-200 leading-relaxed font-medium mb-7">
            {{ $berita->ringkasan }}
        </div>
    @endif

    <!-- Article Body -->
    <div id="berita-article-body" class="berita-body font-scale-md text-slate-800 dark:text-slate-200">
        {!! $berita->renderBody() !!}
    </div>
</div>
