<?php

namespace App\Models;

use App\Support\BeritaMarkup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Berita extends Model
{
    public const KATEGORI_LIST = ['Berita', 'Rekap Laga', 'Pengumuman', 'Liputan'];

    protected $fillable = [
        'liga_id',
        'user_id',
        'judul',
        'slug',
        'kategori',
        'ringkasan',
        'isi',
        'format_isi',
        'gambar',
        'status',
        'published_at',
        'notified_at',
        'views_count',
        'likes_count',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'notified_at' => 'datetime',
        'views_count' => 'integer',
        'likes_count' => 'integer',
    ];

    public static function generateUniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul);
        if ($base === '') {
            $base = 'berita-' . Str::lower(Str::random(6));
        }
        $base = Str::limit($base, 185, '');

        $slug = $base;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '<>', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function renderBody(): string
    {
        return $this->format_isi === 'html'
            ? BeritaMarkup::formatHorizontalRules(BeritaMarkup::sanitizeHtml((string) $this->isi))
            : BeritaMarkup::toHtml((string) $this->isi);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '>', now());
    }

    public function isScheduled(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && !$this->isScheduled();
    }

    public function getFormStatusAttribute(): string
    {
        return $this->isScheduled() ? 'scheduled' : $this->status;
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset($this->gambar) : null;
    }

    public function bodyText(): string
    {
        return BeritaMarkup::plainText($this->renderBody());
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count($this->bodyText()) / 200));
    }

    public function kategoriBadgeClasses(bool $onDark = false): string
    {
        if ($onDark) {
            return match ($this->kategori) {
                'Rekap Laga' => 'bg-amber-400 text-[#450a0a] border-amber-300/80',
                'Liputan' => 'bg-rose-500/90 text-white border-rose-300/50',
                'Pengumuman' => 'bg-white text-[#7a0b15] border-white/80',
                default => 'bg-emerald-400 text-slate-950 border-emerald-200/80',
            };
        }

        return match ($this->kategori) {
            'Rekap Laga' => 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-200/80 dark:border-amber-800/70',
            'Liputan' => 'bg-rose-50 dark:bg-rose-950/60 text-[#990d1b] dark:text-rose-300 border-rose-200/80 dark:border-rose-800/70',
            'Pengumuman' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700',
            default => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-800/70',
        };
    }

    public function getExcerptAttribute(): string
    {
        if (!empty($this->ringkasan)) {
            return $this->ringkasan;
        }
        return Str::limit($this->bodyText(), 140);
    }

    public function liga(): BelongsTo
    {
        return $this->belongsTo(Liga::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(BeritaLike::class, 'berita_id');
    }
}
