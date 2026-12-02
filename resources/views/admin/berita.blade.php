@extends('layouts.admin')

@section('title', 'Kelola Berita Turnamen')

@section('content')
@php
    $pubCount = $beritas->filter(fn ($b) => $b->isLive())->count();
    $scheduledCount = $beritas->filter(fn ($b) => $b->isScheduled())->count();
    $draftCount = $beritas->where('status', 'draft')->count();
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
            <i class="bi bi-newspaper text-indigo-600"></i>
            <span>Kelola Berita</span>
        </h1>
        <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
            {{ $beritas->count() }} Artikel
        </span>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            {{ $pubCount }} Terbit
        </span>
        @if ($scheduledCount > 0)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200">
                <i class="bi bi-clock-fill text-[10px]"></i>
                {{ $scheduledCount }} Terjadwal
            </span>
        @endif
        @if ($draftCount > 0)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                {{ $draftCount }} Draft
            </span>
        @endif
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.berita.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
            <i class="bi bi-pencil-square" aria-hidden="true"></i> Tulis Berita
        </a>
        <a href="{{ route('berita.index') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors shadow-xs">
            <i class="bi bi-box-arrow-up-right"></i> Lihat Halaman Berita
        </a>
    </div>
</div>

    <!-- Tabel Daftar Berita -->
    <div>
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Berita &amp; Liputan</h2>
                    <p class="text-xs text-slate-400 mt-0.5">URL artikel otomatis dibuat dengan slug yang rapi dan unik.</p>
                </div>
                <span class="text-xs text-slate-400">Total: {{ $beritas->count() }}</span>
            </div>

            @if ($beritas->isEmpty())
                <div class="p-12 text-center text-slate-400 text-sm">
                    <i class="bi bi-newspaper text-4xl text-slate-300 mb-2 block"></i>
                    Belum ada berita yang ditulis. Klik Tulis Berita untuk mulai.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($beritas as $b)
                        <div class="p-5 hover:bg-slate-50/60 transition-colors {{ $b->status === 'draft' ? 'opacity-75' : '' }}">
                            <div class="flex items-start gap-4">
                                @if ($b->gambar_url)
                                    <img src="{{ $b->gambar_url }}" alt="{{ $b->judul }}" class="w-20 h-16 rounded-xl object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-20 h-16 rounded-xl bg-indigo-50 text-indigo-400 border border-indigo-100 flex items-center justify-center shrink-0">
                                        <i class="bi bi-newspaper text-xl"></i>
                                    </div>
                                @endif

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                            {{ $b->kategori }}
                                        </span>
                                        <form action="{{ route('admin.berita.toggle', $b->id) }}" method="POST" class="inline">
                                            @csrf
                                            @if ($b->isLive())
                                                <button type="submit" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors cursor-pointer" title="Klik untuk ubah ke Draft">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Terbit
                                                </button>
                                            @elseif ($b->isScheduled())
                                                <button type="submit" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100 transition-colors cursor-pointer" title="Klik untuk ubah ke Draft">
                                                    <i class="bi bi-clock-fill text-[10px]"></i> Terjadwal
                                                </button>
                                            @else
                                                <button type="submit" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition-colors cursor-pointer" title="Klik untuk Publikasikan">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Draft
                                                </button>
                                            @endif
                                        </form>
                                        @if ($b->isScheduled())
                                            <span class="text-[11px] text-sky-600 font-semibold font-mono">
                                                Jadwal: {{ $b->published_at->format('d/m/Y H:i') }} WIB
                                            </span>
                                        @else
                                            <span class="text-[11px] text-slate-400 font-mono">
                                                {{ ($b->published_at ?? $b->created_at)->format('d/m/Y H:i') }} WIB
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="font-bold text-slate-900 text-sm leading-snug">
                                        @if ($b->isLive())
                                            <a href="{{ route('berita.show', $b->slug) }}" target="_blank" class="hover:text-indigo-600 transition-colors">
                                                {{ $b->judul }}
                                            </a>
                                        @else
                                            {{ $b->judul }}
                                        @endif
                                    </h3>

                                    <div class="text-[11px] text-slate-400 font-mono truncate mt-0.5">
                                        /berita/{{ $b->slug }}
                                    </div>

                                    <p class="text-xs text-slate-500 mt-1.5 line-clamp-2">{{ $b->excerpt }}</p>

                                    <div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-2.5 border-t border-slate-100">
                                        <div class="flex items-center gap-3 text-xs text-slate-500 font-mono">
                                            <span title="Jumlah dibaca"><i class="bi bi-eye text-indigo-500 mr-1"></i>{{ number_format($b->views_count) }}</span>
                                            <span title="Jumlah disukai"><i class="bi bi-heart-fill text-rose-500 mr-1"></i>{{ number_format($b->likes_count) }}</span>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1">
                                            @if ($b->isLive())
                                                <button type="button" data-copy-berita-url="{{ route('berita.show', $b->slug) }}"
                                                    class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-indigo-600 transition-colors cursor-pointer">
                                                    <i class="bi bi-link-45deg" aria-hidden="true"></i>
                                                    <span>Salin Tautan</span>
                                                </button>
                                                <a href="{{ route('berita.show', $b->slug) }}" target="_blank" class="inline-flex items-center p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-slate-100 transition-colors" title="Buka Berita">
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            @elseif ($b->isScheduled())
                                                <form action="{{ route('admin.berita.publish_now', $b->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center p-1.5 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 transition-colors cursor-pointer" title="Terbitkan Sekarang">
                                                        <i class="bi bi-send-check"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            <a href="{{ route('admin.berita.edit', $b->id) }}"
                                                class="inline-flex items-center p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-slate-100 transition-colors" aria-label="Edit {{ $b->judul }}" title="Edit Berita">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </a>

                                            <form action="{{ route('admin.berita.destroy', $b->id) }}" method="POST" class="inline form-delete" data-confirm="Yakin ingin menghapus berita ini secara permanen?" data-confirm-title="Hapus Berita?" data-confirm-btn="Ya, Hapus">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus Berita">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
<p id="berita-copy-status" role="status" class="sr-only"></p>
@endsection

@section('scripts')
<script>
    const beritaCopyStatus = document.getElementById('berita-copy-status');

    document.querySelectorAll('[data-copy-berita-url]').forEach((button) => {
        const label = button.querySelector('span');
        let resetLabel;

        button.addEventListener('click', async () => {
            const url = button.dataset.copyBeritaUrl;

            try {
                if (navigator.clipboard) {
                    await navigator.clipboard.writeText(url);
                } else {
                    const input = document.createElement('textarea');
                    input.value = url;
                    input.className = 'sr-only';
                    input.readOnly = true;
                    document.body.append(input);
                    input.select();

                    try {
                        if (!document.execCommand('copy')) throw new Error('Copy failed');
                    } finally {
                        input.remove();
                        button.focus();
                    }
                }
            } catch {
                window.prompt('Salin tautan berita secara manual:', url);
                return;
            }

            label.textContent = 'Tersalin!';
            beritaCopyStatus.textContent = 'Tautan berita tersalin.';
            clearTimeout(resetLabel);
            resetLabel = setTimeout(() => {
                label.textContent = 'Salin Tautan';
                beritaCopyStatus.textContent = '';
            }, 2000);
        });
    });

    @if (session()->has('berita_saved_draft'))
        try {
            localStorage.removeItem(@js('dambatu:berita:' . auth()->id() . ':' . session('berita_saved_draft')));
        } catch {
            // Browser storage is optional.
        }
    @endif
</script>
@endsection
