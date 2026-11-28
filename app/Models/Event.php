<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['title', 'slug', 'type', 'artist', 'starts_at', 'ends_at', 'description', 'image_path', 'video_url', 'stream_url', 'is_published'])]
#[Appends(['image_url', 'youtube_id', 'stream_youtube_id', 'type_label'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    public const TYPES = [
        'dj_set' => 'DJ сет',
        'guest' => 'Гостин DJ',
        'school' => 'DJ школа',
        'listening' => 'Слушање плочи',
        'market' => 'Маркет / брендови',
        'other' => 'Настан',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Event $event) {
            if (blank($event->slug)) {
                $event->slug = static::uniqueSlug($event->title, $event->starts_at?->format('Y-m-d'));
            }
        });
    }

    public static function uniqueSlug(string $title, ?string $suffix = null): string
    {
        $base = Str::slug(trim($title.' '.$suffix)) ?: 'nastan';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at');
    }

    public function scopePast(Builder $query): void
    {
        $query->where('starts_at', '<', now()->startOfDay())->orderByDesc('starts_at');
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path ? Storage::disk('public')->url($this->image_path) : null);
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn () => self::TYPES[$this->type] ?? self::TYPES['other']);
    }

    public function djs(): BelongsToMany
    {
        return $this->belongsToMany(Dj::class)
            ->withPivot('set_start', 'set_end', 'position')
            ->orderByPivot('position');
    }

    /**
     * Extract a YouTube video id from the common URL shapes.
     */
    public static function youtubeIdFrom(?string $url): ?string
    {
        if ($url && preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    protected function youtubeId(): Attribute
    {
        return Attribute::get(fn () => self::youtubeIdFrom($this->video_url));
    }

    protected function streamYoutubeId(): Attribute
    {
        return Attribute::get(fn () => self::youtubeIdFrom($this->stream_url));
    }
}
