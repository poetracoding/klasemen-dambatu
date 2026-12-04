@extends('layouts.app')

@section('title', 'Berita & Liputan Turnamen')

@section('content')
<!-- Crimson Editorial Masthead Banner -->
<div class="mb-6 rounded-3xl overflow-hidden bg-gradient-to-br from-[#5a050c] via-[#880d1a] to-[#3b040a] text-white shadow-xs relative">
    <div class="h-1 w-full bg-gradient-to-r from-red-600 via-amber-400 to-red-600" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>
    <div class="relative px-6 py-6 sm:px-8 sm:py-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-amber-400 text-[#450a0a] mb-2.5">
                <i class="bi bi-newspaper" aria-hidden="true"></i> Portal Berita
            </div>
            <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-white tracking-tight">
                Berita &amp; Liputan
            </h1>
            <p class="text-xs sm:text-sm text-rose-100/90 mt-1">
                Kabar terbaru, rekap pertandingan, dan pengumuman resmi {{ $liga->nama_liga }}.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 self-start sm:self-center px-3.5 py-2 rounded-2xl bg-black/20 border border-white/15 text-xs font-semibold text-rose-100 shrink-0">
            <i class="bi bi-collection text-amber-300" aria-hidden="true"></i>
            <span class="tabular-nums font-bold text-white">{{ number_format($beritas->total()) }}</span> artikel
        </div>
    </div>
</div>

@include('partials.fcm_nudge_card')

<!-- Filter Bar -->
<div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-stone-200/90 dark:border-slate-800 shadow-xs mb-8">
    <form class="grid grid-cols-1 sm:grid-cols-12 gap-3" method="get" action="{{ route('berita.index') }}">
        <div class="sm:col-span-4">
            <label for="beritaFilterKategori" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Kategori</label>
            <select id="beritaFilterKategori" name="kategori" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 px-3 text-slate-800 dark:text-slate-100 form-input-focus">
                <option value="">Semua Kategori</option>
                @foreach (\App\Models\Berita::KATEGORI_LIST as $kat)
                    <option value="{{ $kat }}" {{ $kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-6">
            <label for="beritaFilterSearch" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Cari Berita</label>
            <div class="relative">
                <i class="bi bi-search absolute left-3.5 top-2.5 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="beritaFilterSearch" type="search" name="q" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 py-2 pl-9 pr-3 text-slate-800 dark:text-slate-100 placeholder-slate-400 form-input-focus" placeholder="Ketik judul atau kata kunci..." value="{{ $qSearch }}">
            </div>
        </div>
        <div class="sm:col-span-2 flex items-end gap-1.5">
            <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-4 rounded-xl text-sm font-semibold text-white bg-[#990d1b] hover:bg-[#7a0b15] transition-colors shadow-xs cursor-pointer">
                <i class="bi bi-funnel" aria-hidden="true"></i> Cari
            </button>
            @if ($kategori !== '' || $qSearch !== '')
                <a href="{{ route('berita.index') }}" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors" title="Reset">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
            @endif
        </div>
    </form>
</div>

@if ($beritas->isEmpty())
    <div class="rounded-3xl border border-dashed border-stone-200 dark:border-slate-800 bg-[#fffdfa] dark:bg-slate-900 p-12 text-center text-sm text-slate-500 dark:text-slate-400 shadow-xs">
        <i class="bi bi-newspaper text-4xl text-rose-400 dark:text-rose-500/70 mb-3 block" aria-hidden="true"></i>
        Belum ada berita yang diterbitkan.
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        @foreach ($beritas as $b)
            @php
                $bCounts = $reactionCountsMap[$b->id] ?? \App\Models\BeritaLike::emptyCounts();
                $bUserReaction = $visitorReactions[$b->id] ?? null;
                $readMins = $b->readingMinutes();
            @endphp
            <article class="bg-[#fffdfa] dark:bg-slate-900 rounded-3xl border border-stone-200/90 dark:border-slate-800 shadow-xs overflow-hidden flex flex-col hover:border-rose-300 dark:hover:border-rose-700 transition-all">
                <a href="{{ route('berita.show', $b->slug) }}" class="block h-44 bg-slate-100 dark:bg-slate-800 overflow-hidden relative group">
                    @if ($b->gambar_url)
                        <img loading="lazy" src="{{ $b->gambar_url }}" alt="{{ $b->judul }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-[#5a050c]/15 via-rose-500/10 to-amber-400/15 dark:from-[#5a050c]/50 dark:via-rose-950/60 dark:to-slate-900 flex items-center justify-center text-[#990d1b] dark:text-rose-300">
                            <i class="bi bi-newspaper text-4xl" aria-hidden="true"></i>
                        </div>
                    @endif
                    <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide border shadow-2xs {{ $b->kategoriBadgeClasses(true) }}">
                        {{ $b->kategori }}
                    </span>
                    <span class="absolute top-3 right-3 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-950/75 text-white backdrop-blur-xs">
                        <i class="bi bi-clock mr-0.5" aria-hidden="true"></i> {{ $readMins }} mnt
                    </span>
                </a>

                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 mb-2">
                            <span><i class="bi bi-calendar3 text-[#990d1b] dark:text-rose-400 mr-1" aria-hidden="true"></i>{{ ($b->published_at ?? $b->created_at)->format('d M Y') }}</span>
                            <span>&middot;</span>
                            <span><i class="bi bi-eye mr-1" aria-hidden="true"></i>{{ number_format($b->views_count) }} dibaca</span>
                        </div>
                        <h2 class="font-editorial text-lg font-bold text-slate-900 dark:text-white leading-snug mb-2 line-clamp-2">
                            <a href="{{ route('berita.show', $b->slug) }}" class="hover:text-[#990d1b] dark:hover:text-rose-300 transition-colors">
                                {{ $b->judul }}
                            </a>
                        </h2>
                        <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-3">{{ $b->excerpt }}</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-4 mt-4 border-t border-stone-100 dark:border-slate-800">
                        @include('partials.berita_reactions', [
                            'berita' => $b,
                            'counts' => $bCounts,
                            'userReaction' => $bUserReaction,
                            'compact' => true,
                        ])

                        <a href="{{ route('berita.show', $b->slug) }}" class="text-xs font-bold text-[#990d1b] dark:text-rose-400 hover:text-[#7a0b15] dark:hover:text-rose-300 inline-flex items-center gap-1 ml-auto">
                            Baca Selengkapnya <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $beritas->links() }}
    </div>
@endif
@endsection

@section('scripts')
    @include('partials.berita_like_script')
@endsection
