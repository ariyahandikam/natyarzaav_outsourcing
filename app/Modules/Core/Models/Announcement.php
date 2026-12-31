<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Announcement extends Model
{
    public const CATEGORY_LABELS = [
        'pengumuman' => 'Pengumuman',
        'acara' => 'Acara',
        'operasional' => 'Info Operasional',
        'penting' => 'Penting',
    ];

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'published' => 'Tayang',
    ];

    protected $fillable = [
        'title',
        'category',
        'body',
        'event_date',
        'event_time',
        'event_location',
        'image_path',
        'image_mime',
        'attachment_path',
        'attachment_mime',
        'attachment_name',
        'external_url',
        'is_pinned',
        'status',
        'published_at',
        'expires_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'published_at' => 'datetime',
            'expires_at' => 'date',
            'is_pinned' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActiveForDrivers(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->where(function (Builder $q) use ($today) {
                $q->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', $today);
            });
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? ucfirst($this->category);
    }

    public function categoryBadgeClass(): string
    {
        return match ($this->category) {
            'penting' => 'bg-danger text-white',
            'acara' => 'bg-primary text-white',
            'operasional' => 'bg-warning text-dark',
            default => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        };
    }

    public function categoryIcon(): string
    {
        return match ($this->category) {
            'penting' => 'bi-exclamation-diamond-fill',
            'acara' => 'bi-calendar-event-fill',
            'operasional' => 'bi-signpost-split-fill',
            default => 'bi-megaphone-fill',
        };
    }

    public function categoryIconBg(): string
    {
        return match ($this->category) {
            'penting' => 'bg-danger-subtle text-danger',
            'acara' => 'bg-primary-subtle text-primary',
            'operasional' => 'bg-warning-subtle text-warning-emphasis',
            default => 'bg-info-subtle text-info-emphasis',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isBefore(now()->startOfDay());
    }

    public function isVisibleToDrivers(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }
        if ($this->published_at !== null && $this->published_at->isFuture()) {
            return false;
        }
        if ($this->isExpired()) {
            return false;
        }

        return true;
    }

    public function excerpt(int $limit = 100): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->body)) ?? ''), $limit);
    }

    /**
     * Gabungkan berita/pengumuman aktif dengan jadwal Bimtek & Pembinaan yang berlangsung atau akan datang.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function combinedFeed(?int $limit = 4, string $category = 'all'): Collection
    {
        $today = now()->toDateString();
        $items = collect();

        if ($category !== 'bimtek') {
            $announcements = self::query()
                ->activeForDrivers()
                ->when($category !== 'all', fn (Builder $q) => $q->where('category', $category))
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit($limit ? max($limit * 2, 10) : 50)
                ->get();

            foreach ($announcements as $row) {
                $dateRef = $row->published_at ?? $row->created_at;
                $items->push([
                    'kind' => 'announcement',
                    'id' => $row->id,
                    'is_pinned' => (bool) $row->is_pinned,
                    'is_live' => false,
                    'priority_rank' => $row->is_pinned ? 0 : 2,
                    'sort_ts' => $dateRef ? $dateRef->getTimestamp() : 0,
                    'category' => $row->category,
                    'category_label' => $row->categoryLabel(),
                    'badge_class' => $row->categoryBadgeClass(),
                    'icon' => $row->categoryIcon(),
                    'icon_bg' => $row->categoryIconBg(),
                    'title' => $row->title,
                    'excerpt' => $row->excerpt(95),
                    'date_label' => $row->event_date
                        ? $row->event_date->copy()->locale('id')->translatedFormat('d M Y') . ($row->event_time ? ' · ' . $row->event_time : '')
                        : ($dateRef ? $dateRef->copy()->locale('id')->translatedFormat('d M Y') : ''),
                    'meta_label' => $row->event_location ?: null,
                    'image_url' => $row->image_path ? route('announcements.image', $row) : null,
                    'url' => route('announcements.show', $row),
                    'cta_label' => 'Baca Selengkapnya',
                ]);
            }
        }

        if (in_array($category, ['all', 'acara', 'bimtek'], true)) {
            $trainings = TrainingSession::query()
                ->where(function (Builder $q) use ($today) {
                    $q->where('status', 'ongoing')
                        ->orWhere(function (Builder $sub) use ($today) {
                            $sub->where('status', 'scheduled')
                                ->whereDate('session_date', '>=', $today);
                        });
                })
                ->orderByRaw("CASE WHEN status = 'ongoing' THEN 0 ELSE 1 END")
                ->orderBy('session_date')
                ->orderBy('start_time')
                ->limit($limit ? max($limit, 6) : 20)
                ->get();

            foreach ($trainings as $tr) {
                $isLive = $tr->status === 'ongoing';
                $timeStr = $tr->start_time ? substr($tr->start_time, 0, 5) . ' WIB' : null;
                $dateLabel = $tr->session_date
                    ? $tr->session_date->copy()->locale('id')->translatedFormat('d M Y') . ($timeStr ? ' · ' . $timeStr : '')
                    : ($timeStr ?? '');

                $items->push([
                    'kind' => 'training',
                    'id' => $tr->id,
                    'is_pinned' => false,
                    'is_live' => $isLive,
                    'priority_rank' => $isLive ? 1 : 2,
                    'sort_ts' => $tr->session_date ? $tr->session_date->getTimestamp() : 0,
                    'category' => 'bimtek',
                    'category_label' => $isLive ? 'Bimtek Berlangsung' : 'Acara Bimtek',
                    'badge_class' => $isLive ? 'bg-success text-white' : 'bg-indigo text-white',
                    'icon' => 'bi-mortarboard-fill',
                    'icon_bg' => $isLive ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary',
                    'title' => $tr->title,
                    'excerpt' => $tr->description
                        ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $tr->description)) ?? ''), 95)
                        : ($isLive
                            ? 'Absensi Bimtek sedang dibuka! Ketuk untuk scan QR atau masukkan kode kehadiran.'
                            : 'Kegiatan pembinaan & bimtek mendatang untuk mitra driver.'),
                    'date_label' => $dateLabel,
                    'meta_label' => $tr->location ?: null,
                    'image_url' => null,
                    'url' => route('trainings.mine'),
                    'cta_label' => $isLive ? 'Absen Bimtek' : 'Lihat Jadwal',
                ]);
            }
        }

        $sorted = $items->sort(function (array $a, array $b) {
            if ($a['priority_rank'] !== $b['priority_rank']) {
                return $a['priority_rank'] <=> $b['priority_rank'];
            }

            return $b['sort_ts'] <=> $a['sort_ts'];
        })->values();

        return $limit !== null ? $sorted->take($limit)->values() : $sorted;
    }
}
