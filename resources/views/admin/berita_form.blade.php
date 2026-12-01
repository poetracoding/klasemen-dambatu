@extends('layouts.admin')

@section('title', $berita->exists ? 'Edit Berita' : 'Tulis Berita')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/vendor/suneditor/suneditor.min.css') }}">
@endpush

@section('content')
@php
    $formStatus = old('status', $berita->exists ? $berita->form_status : 'draft');
    $storedBody = old('isi', $berita->isi);
    $body = is_string($storedBody) ? $storedBody : '';
    $bodyFormat = old('format_isi', $berita->format_isi) === 'html' ? 'html' : null;
    $editorBody = (new \App\Models\Berita(['isi' => $body, 'format_isi' => $bodyFormat]))->renderBody();
@endphp
<div class="mx-auto max-w-5xl">
    <a href="{{ route('admin.berita.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-700 hover:underline">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Daftar Berita
    </a>
    <h1 class="my-4 text-2xl font-extrabold text-slate-900">{{ $berita->exists ? 'Edit Berita' : 'Tulis Berita' }}</h1>
    <div class="rounded-3xl border border-slate-200 bg-white p-4 sm:p-6">
        <form action="{{ $berita->exists ? route('admin.berita.update', $berita->id) : route('admin.berita.store') }}" method="POST" enctype="multipart/form-data" rel="noopener" class="space-y-4">
            @csrf
            @if ($berita->exists)
                @method('PUT')
            @endif
            <div>
                <label for="berita-judul" class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Berita <span class="text-rose-500">*</span></label>
                <input type="text" id="berita-judul" name="judul" required maxlength="180" value="{{ old('judul', $berita->judul) }}"
                    class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-slate-800 form-input-focus placeholder-slate-400"
                    placeholder="contoh: Rekap Laga Sengit Pekan Pertama">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="berita-kategori" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-500">*</span></label>
                    <select id="berita-kategori" name="kategori" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 text-slate-800 form-input-focus">
                        @foreach (\App\Models\Berita::KATEGORI_LIST as $kat)
                            <option value="{{ $kat }}" {{ old('kategori', $berita->kategori) === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="createBeritaStatus" class="block text-xs font-semibold text-slate-700 mb-1.5">Status <span class="text-rose-500">*</span></label>
                    <select id="createBeritaStatus" name="status" class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3 text-slate-800 form-input-focus">
                        <option value="published" {{ $formStatus === 'published' ? 'selected' : '' }}>Publikasikan Sekarang</option>
                        <option value="scheduled" {{ $formStatus === 'scheduled' ? 'selected' : '' }}>Jadwalkan Terbit</option>
                        <option value="draft" {{ $formStatus === 'draft' ? 'selected' : '' }}>Simpan Draft</option>
                    </select>
                </div>
            </div>

            <div id="createBeritaScheduleWrap" class="{{ $formStatus === 'scheduled' ? '' : 'hidden' }} rounded-2xl border border-sky-200/80 bg-sky-50/60 p-3.5">
                <label for="createBeritaPublishedAt" class="block text-xs font-semibold text-sky-800 mb-1.5">
                    <i class="bi bi-calendar-event mr-1"></i>Jadwal Terbit (WIB) <span class="text-rose-500">*</span>
                </label>
                <input type="datetime-local" id="createBeritaPublishedAt" name="published_at" value="{{ old('published_at', $berita->published_at?->format('Y-m-d\TH:i')) }}"
                    class="w-full text-sm rounded-xl border border-sky-200 bg-white py-2 px-3 text-slate-800 form-input-focus">
                <p class="text-[11px] text-sky-700/80 mt-1.5">Berita otomatis tampil ke publik tepat saat jadwal tiba (WIB).</p>
            </div>

            <div>
                <label for="berita-ringkasan" class="block text-xs font-semibold text-slate-700 mb-1.5">Ringkasan Singkat <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input type="text" id="berita-ringkasan" name="ringkasan" maxlength="300" value="{{ old('ringkasan', $berita->ringkasan) }}"
                    class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-slate-800 form-input-focus placeholder-slate-400"
                    placeholder="Cuplikan singkat untuk kartu berita">
            </div>

            <div>
                <label id="berita-isi-label" for="berita-isi" class="block text-xs font-semibold text-slate-700 mb-1.5">Isi Berita <span class="text-rose-500">*</span></label>
                <textarea id="berita-isi" name="isi" rows="13" required maxlength="{{ $bodyFormat === 'html' ? 60000 : 20000 }}" aria-describedby="berita-format-hint"
                    class="w-full text-sm rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 px-3.5 text-slate-800 form-input-focus">{{ $body }}</textarea>
                <input id="berita-isi-format" type="hidden" name="format_isi" value="{{ $bodyFormat }}">
                <div id="berita-recovery" aria-live="polite" class="mt-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm text-indigo-800 dark:border-indigo-800 dark:bg-indigo-950 dark:text-indigo-200" hidden>
                    Ada salinan draf di browser ini.
                    <button type="button" id="berita-restore" class="ml-2 font-semibold underline">Pulihkan</button>
                    <button type="button" id="berita-dismiss-draft" class="ml-2 font-semibold underline">Abaikan</button>
                </div>
                <div id="berita-compose-tools" class="mt-2 flex-wrap gap-2" hidden>
                    <button type="button" id="berita-select-all" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold">Pilih semua</button>
                    <button type="button" id="berita-uppercase" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold">Huruf besar</button>
                </div>
                <div class="mt-2 flex flex-wrap items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <label for="berita-link" class="block text-xs font-semibold text-slate-700 mb-1.5">Sisipkan tautan</label>
                        <select id="berita-link" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                            <option value="">Pilih tujuan tautan</option>
                            <optgroup label="Halaman">
                                <option value="{{ route('klasemen', [], false) }}">Klasemen</option>
                                <option value="{{ route('jadwal', [], false) }}">Jadwal Liga</option>
                                <option value="{{ route('berita.index', [], false) }}">Daftar Berita</option>
                            </optgroup>
                            <optgroup label="Tim">
                                @foreach ($tims as $tim)
                                    <option value="{{ route('tim.detail', $tim->id, false) }}">{{ $tim->nama_tim }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Pertandingan">
                                @foreach ($matches as $match)
                                    <option value="{{ route('pertandingan.detail', $match->id, false) }}">Laga #{{ $match->nomor_pertandingan }} {{ $match->homeTeam?->nama_tim }} vs {{ $match->awayTeam?->nama_tim }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <button type="button" id="berita-insert-link" class="rounded-xl border border-indigo-200 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Sisipkan</button>
                </div>
                <p id="berita-format-hint" class="mt-1.5 text-xs text-slate-500">Gunakan toolbar untuk memformat tulisan, menyisipkan gambar dan tabel, atau mengedit HTML. Pilih Pratinjau untuk melihat artikel lengkap.</p>
                <p id="berita-format-status" role="status" class="mt-1 text-xs text-rose-600"></p>
                <p id="berita-draft-status" role="status" class="mt-1 text-xs text-slate-500"></p>
            </div>

            <div>
                <label for="beritaUploadInput" class="block text-xs font-semibold text-slate-700 mb-1.5">Gambar Sampul <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input type="file" id="beritaUploadInput" name="gambar" accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-200 rounded-xl bg-slate-50/50 p-1.5 cursor-pointer">
                <div id="createBeritaPasteZone" tabindex="0"
                    class="mt-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 hover:border-indigo-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none p-3 text-center transition-colors cursor-pointer">
                    <div class="text-xs font-medium text-slate-600 flex items-center justify-center gap-1.5">
                        <i class="bi bi-clipboard-check text-indigo-500"></i>
                        <span>Klik di sini lalu tekan <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono text-slate-700">Ctrl+V</kbd> untuk tempel screenshot, atau seret gambar</span>
                    </div>
                    <p id="createBeritaPasteStatus" class="hidden text-[11px] mt-1.5 font-medium"></p>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Format JPG, PNG, WEBP &middot; Maksimal 5MB.</p>
                <div id="beritaUploadPreviewWrap" class="{{ $berita->gambar_url ? '' : 'hidden' }} relative mt-2.5 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 h-32">
                    <img id="beritaUploadPreviewImg" src="{{ $berita->gambar_url }}" alt="Pratinjau sampul" class="w-full h-full object-cover">
                    <button type="button" id="createBeritaClearImgBtn"
                        class="hidden absolute top-2 right-2 w-7 h-7 rounded-lg bg-slate-900/75 hover:bg-rose-600 text-white flex items-center justify-center text-xs transition-colors cursor-pointer"
                        title="Hapus Gambar Terpilih">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-2 pt-2">
                <button type="submit" formaction="{{ route('admin.berita.preview', ['berita' => $berita->id]) }}" formtarget="_blank" formnovalidate class="rounded-xl border border-indigo-200 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                    Pratinjau
                </button>
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Simpan Berita
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/vendor/suneditor/suneditor.min.js') }}"></script>
<script>
const MAX_COVER_SIZE = 5 * 1024 * 1024;
const ALLOWED_COVER_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

function formatScreenshotTimestamp() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return d.getFullYear() +
        pad(d.getMonth() + 1) +
        pad(d.getDate()) + '_' +
        pad(d.getHours()) +
        pad(d.getMinutes()) +
        pad(d.getSeconds());
}

function setPasteStatus(statusEl, message, isError) {
    if (!statusEl) return;
    if (!message) {
        statusEl.textContent = '';
        statusEl.className = 'hidden text-[11px] mt-1 font-medium';
        return;
    }
    statusEl.textContent = message;
    statusEl.className = isError
        ? 'text-[11px] mt-1 font-semibold text-rose-600'
        : 'text-[11px] mt-1 font-semibold text-emerald-600';
}

function convertImageToPngFile(file) {
    return new Promise(function (resolve, reject) {
        const reader = new FileReader();
        reader.onload = function (ev) {
            const img = new Image();
            img.onload = function () {
                const canvas = document.createElement('canvas');
                canvas.width = img.naturalWidth || img.width;
                canvas.height = img.naturalHeight || img.height;
                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    reject(new Error('Canvas tidak tersedia'));
                    return;
                }
                ctx.drawImage(img, 0, 0);
                canvas.toBlob(function (blob) {
                    if (!blob) {
                        reject(new Error('Konversi gagal'));
                        return;
                    }
                    resolve(new File([blob], 'screenshot_' + formatScreenshotTimestamp() + '.png', {
                        type: 'image/png'
                    }));
                }, 'image/png');
            };
            img.onerror = function () {
                reject(new Error('Gambar tidak valid'));
            };
            img.src = ev.target.result;
        };
        reader.onerror = function () {
            reject(new Error('Gagal membaca gambar'));
        };
        reader.readAsDataURL(file);
    });
}

async function applyImageFileToInput(file, cfg, fromClipboardOrDrop) {
    if (!file || !file.type || !file.type.startsWith('image/')) {
        setPasteStatus(cfg.statusEl, 'File yang ditempel/diseret bukan gambar.', true);
        return;
    }

    let finalFile = file;
    if (!ALLOWED_COVER_MIMES.includes(finalFile.type)) {
        try {
            finalFile = await convertImageToPngFile(finalFile);
        } catch (e) {
            setPasteStatus(cfg.statusEl, 'Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.', true);
            return;
        }
    } else if (!finalFile.name || finalFile.name === 'image.png' || finalFile.name === 'blob') {
        const ext = finalFile.type === 'image/jpeg' ? 'jpg' : (finalFile.type === 'image/webp' ? 'webp' : 'png');
        finalFile = new File([finalFile], 'screenshot_' + formatScreenshotTimestamp() + '.' + ext, {
            type: finalFile.type
        });
    }

    if (finalFile.size > MAX_COVER_SIZE) {
        setPasteStatus(cfg.statusEl, 'Ukuran gambar melebihi batas maksimal 5MB.', true);
        return;
    }

    if (fromClipboardOrDrop) {
        try {
            const dt = new DataTransfer();
            dt.items.add(finalFile);
            cfg.inputEl.files = dt.files;
        } catch (err) {
            setPasteStatus(cfg.statusEl, 'Browser tidak mendukung tempel file ke input. Silakan pilih file manual.', true);
            return;
        }
    }

    const reader = new FileReader();
    reader.onload = function (e) {
        cfg.imgEl.src = e.target.result;
        cfg.wrapEl.classList.remove('hidden');
        if (cfg.clearBtnEl) cfg.clearBtnEl.classList.remove('hidden');
        if (fromClipboardOrDrop) {
            setPasteStatus(cfg.statusEl, 'Gambar siap diupload: ' + finalFile.name, false);
        } else {
            setPasteStatus(cfg.statusEl, '', false);
        }
    };
    reader.readAsDataURL(finalFile);
}

function bindImageZoneEvents(cfg) {
    if (!cfg.inputEl || !cfg.wrapEl || !cfg.imgEl) return;

    cfg.inputEl.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) {
            if (cfg.onReset) cfg.onReset();
            return;
        }
        applyImageFileToInput(file, cfg, false);
    });

    if (cfg.clearBtnEl) {
        cfg.clearBtnEl.addEventListener('click', function () {
            cfg.inputEl.value = '';
            setPasteStatus(cfg.statusEl, '', false);
            if (cfg.onReset) cfg.onReset();
        });
    }

    if (cfg.zoneEl) {
        ['dragenter', 'dragover'].forEach(function (evName) {
            cfg.zoneEl.addEventListener(evName, function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                cfg.zoneEl.classList.add('border-indigo-500', 'bg-indigo-50/70');
            });
        });

        ['dragleave', 'drop'].forEach(function (evName) {
            cfg.zoneEl.addEventListener(evName, function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                cfg.zoneEl.classList.remove('border-indigo-500', 'bg-indigo-50/70');
            });
        });

        cfg.zoneEl.addEventListener('drop', function (ev) {
            const files = ev.dataTransfer && ev.dataTransfer.files;
            if (files && files[0]) {
                applyImageFileToInput(files[0], cfg, true);
            }
        });
    }
}

function syncScheduleField(selectEl, wrapEl, inputEl, autoFillWhenEmpty) {
    if (!selectEl || !wrapEl || !inputEl) return;
    const isScheduled = selectEl.value === 'scheduled';
    wrapEl.classList.toggle('hidden', !isScheduled);
    inputEl.required = isScheduled;
    if (isScheduled && autoFillWhenEmpty && !inputEl.value) {
        const nextHour = new Date(Date.now() + 60 * 60 * 1000);
        inputEl.value = new Intl.DateTimeFormat('sv-SE', {
            timeZone: 'Asia/Jakarta', dateStyle: 'short', timeStyle: 'short'
        }).format(nextHour).replace(' ', 'T');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const createCoverCfg = {
        inputEl: document.getElementById('beritaUploadInput'),
        wrapEl: document.getElementById('beritaUploadPreviewWrap'),
        imgEl: document.getElementById('beritaUploadPreviewImg'),
        zoneEl: document.getElementById('createBeritaPasteZone'),
        statusEl: document.getElementById('createBeritaPasteStatus'),
        clearBtnEl: document.getElementById('createBeritaClearImgBtn'),
        onReset: function () {
            const wrapEl = document.getElementById('beritaUploadPreviewWrap');
            const imgEl = document.getElementById('beritaUploadPreviewImg');
            const clearBtn = document.getElementById('createBeritaClearImgBtn');
            const original = @json($berita->gambar_url);
            if (original) {
                imgEl.src = original;
            } else {
                imgEl.removeAttribute('src');
            }
            wrapEl.classList.toggle('hidden', !original);
            if (clearBtn) clearBtn.classList.add('hidden');
        }
    };
    bindImageZoneEvents(createCoverCfg);

    document.addEventListener('paste', function (e) {
        if (e.defaultPrevented || e.target.closest?.('.berita-suneditor')) return;
        const clipboard = e.clipboardData;
        if (!clipboard) return;

        let imageFile = null;
        const items = clipboard.items || [];
        for (let i = 0; i < items.length; i++) {
            if (items[i].type && items[i].type.startsWith('image/')) {
                imageFile = items[i].getAsFile();
                break;
            }
        }
        if (!imageFile && clipboard.files && clipboard.files.length > 0) {
            if (clipboard.files[0].type && clipboard.files[0].type.startsWith('image/')) {
                imageFile = clipboard.files[0];
            }
        }

        // Biarkan paste teks biasa berjalan normal
        if (!imageFile) return;

        e.preventDefault();
        applyImageFileToInput(imageFile, createCoverCfg, true);
    });

    const createStatus = document.getElementById('createBeritaStatus');
    const createWrap = document.getElementById('createBeritaScheduleWrap');
    const createInput = document.getElementById('createBeritaPublishedAt');
    if (createStatus && createWrap && createInput) {
        syncScheduleField(createStatus, createWrap, createInput, false);
        createStatus.addEventListener('change', function () {
            syncScheduleField(createStatus, createWrap, createInput, true);
        });
    }

    if (!window.SUNEDITOR) return;

    const body = document.getElementById('berita-isi');
    const bodyFormat = document.getElementById('berita-isi-format');
    const status = document.getElementById('berita-format-status');
    const draftStatus = document.getElementById('berita-draft-status');
    const draftKey = @js('dambatu:berita:' . auth()->id() . ':' . ($berita->id ?? 'new'));
    const hasOldInput = @js(session()->hasOldInput('isi'));
    body.value = @js($editorBody);
    const editor = SUNEDITOR.create(body, {
        mode: 'classic',
        width: '100%',
        height: '320px',
        minHeight: '240px',
        stickyToolbar: -1,
        maxCharCount: 20000,
        charCounter: true,
        charCounterLabel: 'Karakter',
        spellCheck: true,
        imageAccept: 'image/jpeg,image/png,image/webp',
        imageUploadUrl: @js(route('admin.berita.media')),
        imageUploadHeader: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' },
        imageUploadSizeLimit: 5 * 1024 * 1024,
        tagsBlacklist: 'script|iframe|object|embed|svg|math|template|style',
        pasteTagsBlacklist: 'script|iframe|object|embed|svg|math|template|style',
        buttonList: [
            ['undo', 'redo'],
            ['formatBlock', 'font', 'fontSize'],
            ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript'],
            ['fontColor', 'hiliteColor', 'removeFormat'],
            ['align', 'list', 'outdent', 'indent', 'lineHeight', 'blockquote'],
            ['link', 'image', 'table', 'horizontalRule'],
            ['fullScreen', 'codeView', 'print'],
        ],
    });

    const elements = editor.getContext().element;
    const editable = elements.wysiwyg;
    elements.topArea.classList.add('berita-suneditor');
    editable.setAttribute('role', 'textbox');
    editable.setAttribute('aria-multiline', 'true');
    editable.setAttribute('aria-required', 'true');
    editable.setAttribute('aria-labelledby', 'berita-isi-label');
    editable.setAttribute('aria-describedby', 'berita-format-hint berita-format-status');
    elements.code.setAttribute('aria-label', 'Sumber HTML isi berita');
    body.required = false;
    document.getElementById('berita-compose-tools').classList.add('flex');
    document.getElementById('berita-compose-tools').hidden = false;
    const toolbar = elements.topArea.querySelector('.se-toolbar');
    toolbar.setAttribute('role', 'group');
    toolbar.setAttribute('aria-label', 'Format isi berita');
    const toolLabels = {
        undo: 'Urungkan', redo: 'Ulangi', formatBlock: 'Gaya paragraf', font: 'Jenis huruf', fontSize: 'Ukuran huruf',
        bold: 'Tebal', italic: 'Miring', underline: 'Garis bawah', strike: 'Coret', subscript: 'Subskrip', superscript: 'Superskrip',
        fontColor: 'Warna teks', hiliteColor: 'Warna sorotan', removeFormat: 'Hapus format', align: 'Perataan', list: 'Daftar nomor atau poin',
        outdent: 'Kurangi inden', indent: 'Tambah inden', lineHeight: 'Jarak baris', blockquote: 'Kutipan',
        link: 'Tautan', image: 'Gambar', table: 'Tabel', horizontalRule: 'Garis pemisah',
        fullScreen: 'Layar penuh', codeView: 'Edit HTML', print: 'Cetak',
    };
    for (const button of toolbar.querySelectorAll('button[data-command]')) {
        const label = toolLabels[button.dataset.command];
        if (label) {
            button.title = label;
            button.setAttribute('aria-label', label);
        }
    }

    let sourceMode = false;
    editor.toggleCodeView = (isSource) => {
        sourceMode = isSource;
        for (const id of ['berita-select-all', 'berita-uppercase', 'berita-insert-link']) {
            document.getElementById(id).disabled = isSource;
        }
        scheduleDraft();
    };
    editor.onImageUploadError = (message) => {
        status.textContent = 'Gambar gagal diunggah. Gunakan JPG, PNG, atau WebP maksimal 5 MB.';
        return false;
    };
    editor.onImageUpload = () => { status.textContent = ''; };

    const getHtml = () => sourceMode ? elements.code.value : editor.getContents(true);
    const fields = ['berita-judul', 'berita-kategori', 'berita-ringkasan']
        .map(id => document.getElementById(id));
    const capture = () => ({ html: getHtml(), fields: fields.map(field => field.value) });
    const original = JSON.stringify(capture());
    const recovery = document.getElementById('berita-recovery');
    let pendingDraft = null;
    let draftTimer;
    try {
        const saved = JSON.parse(localStorage.getItem(draftKey));
        if (!hasOldInput && typeof saved?.html === 'string' && Array.isArray(saved.fields)
            && saved.fields.length === fields.length && JSON.stringify(saved) !== original) {
            pendingDraft = saved;
            recovery.hidden = false;
        }
    } catch {
        // Editing and server-side saving still work when storage is unavailable.
    }

    function scheduleDraft() {
        if (pendingDraft) return;
        clearTimeout(draftTimer);
        draftTimer = setTimeout(() => {
            try {
                const data = JSON.stringify(capture());
                if (data === original) {
                    localStorage.removeItem(draftKey);
                    draftStatus.textContent = '';
                    return;
                }
                localStorage.setItem(draftKey, data);
                draftStatus.textContent = 'Salinan draf tersimpan di browser ini.';
            } catch {
                draftStatus.textContent = '';
            }
        }, 500);
    }

    editor.onChange = scheduleDraft;
    elements.code.addEventListener('input', scheduleDraft);
    fields.forEach(field => field.addEventListener('input', scheduleDraft));
    document.getElementById('berita-restore').addEventListener('click', () => {
        if (sourceMode) editor.core.toggleCodeView();
        editor.setContents(pendingDraft.html);
        fields.forEach((field, index) => { field.value = pendingDraft.fields[index]; });
        pendingDraft = null;
        recovery.hidden = true;
        scheduleDraft();
        editor.core.focus();
    });
    document.getElementById('berita-dismiss-draft').addEventListener('click', () => {
        pendingDraft = null;
        recovery.hidden = true;
        scheduleDraft();
    });

    body.form.addEventListener('submit', (event) => {
        const html = getHtml().trim();
        const exceedsLimit = [...html].length > 60000 || new TextEncoder().encode(html).length > 65535;
        status.textContent = exceedsLimit ? 'Isi berita terlalu panjang. Kurangi teks atau formatnya.' : '';
        if (exceedsLimit) {
            event.preventDefault();
            (sourceMode ? elements.code : editable).focus();
            return;
        }

        body.value = html;
        bodyFormat.value = 'html';
        scheduleDraft();
    });

    let savedRange;
    document.addEventListener('selectionchange', () => {
        const selection = document.getSelection();
        if (selection.rangeCount && editable.contains(selection.getRangeAt(0).commonAncestorContainer)) {
            savedRange = selection.getRangeAt(0).cloneRange();
        }
    });
    function restoreSelection() {
        const range = savedRange?.cloneRange();
        editor.core.focus();
        if (!range || !editable.contains(range.commonAncestorContainer)) return editor.core.getRange();
        editor.core.setRange(range.startContainer, range.startOffset, range.endContainer, range.endOffset);
        return range;
    }

    document.getElementById('berita-select-all').addEventListener('click', () => {
        editor.core.focus();
        editor.core.setRange(editable, 0, editable, editable.childNodes.length);
    });
    document.getElementById('berita-uppercase').addEventListener('click', () => {
        const range = restoreSelection();
        if (range.collapsed) return;

        const fragment = range.cloneContents();
        const walker = document.createTreeWalker(fragment, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            walker.currentNode.data = walker.currentNode.data.toLocaleUpperCase('id');
        }
        const container = document.createElement('div');
        container.append(fragment);
        editor.insertHTML(container.innerHTML);
    });

    const link = document.getElementById('berita-link');
    document.getElementById('berita-insert-link').addEventListener('click', () => {
        if (!link.value) {
            link.focus();
            return;
        }

        const range = restoreSelection();
        const anchor = document.createElement('a');
        anchor.href = link.value;
        const label = range.toString().trim();
        anchor.textContent = label || link.selectedOptions[0].textContent.trim();
        if (label) {
            const contents = range.cloneContents();
            if (!contents.querySelector('a, p, div, li, ul, ol, table, img, h1, h2, h3, h4, h5, h6')) {
                anchor.replaceChildren(contents);
            }
        }
        editor.insertHTML(anchor.outerHTML);
    });
});
</script>
@endsection
