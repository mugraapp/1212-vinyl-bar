<?php

namespace App\Models;

use Database\Factories\DjFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'real_name', 'phone', 'instagram', 'soundcloud', 'genres', 'photos', 'is_resident', 'notes'])]
#[Appends(['photo_items'])]
#[Hidden(['phone', 'notes', 'real_name', 'photos', 'photo_items'])]
class Dj extends Model
{
    /** @use HasFactory<DjFactory> */
    use HasFactory;

    public const MAX_PHOTOS = 3;

    public const MAX_PHOTO_KB = 500;

    protected function casts(): array
    {
        return ['is_resident' => 'boolean', 'photos' => 'array'];
    }

    /**
     * Stored photos with their public URLs.
     */
    protected function photoItems(): Attribute
    {
        return Attribute::get(fn () => array_map(
            fn (string $path) => ['path' => $path, 'url' => Storage::disk('public')->url($path)],
            $this->photos ?? [],
        ));
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)->withPivot('set_start', 'set_end', 'position');
    }
}
