        @if ($coverUrl)
            <div class="bg-slate-100 border-b border-slate-100">
                <img src="{{ $coverUrl }}" alt="{{ $berita->judul }}" class="w-full max-h-[460px] object-cover">
            </div>
        @endif

        <div class="p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mb-3">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $berita->kategori }}
                </span>
                <span>&middot;</span>
                <span><i class="bi bi-calendar3 mr-1"></i>{{ ($berita->published_at ?? $berita->created_at)->format('d M Y, H:i') }} WIB</span>
                @if ($berita->author)
                    <span>&middot;</span>
                    <span><i class="bi bi-person mr-1"></i>{{ $berita->author->name }}</span>
                @endif
                @unless ($isPreview)
                    <span>&middot;</span>
                    <span><i class="bi bi-eye mr-1"></i>{{ number_format($berita->views_count) }} dibaca</span>
                @endunless
            </div>

            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight mb-5">
                {{ $berita->judul }}
            </h1>

            @if (!empty($berita->ringkasan))
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 text-sm text-slate-600 italic mb-6">
                    {{ $berita->ringkasan }}
                </div>
            @endif

            <div class="berita-body text-sm sm:text-base text-slate-700 leading-relaxed">
                {!! $berita->renderBody() !!}
            </div>
        </div>
