<?php

namespace App\Models;

use Database\Factories\DjFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'real_name', 'phone', 'instagram', 'soundcloud', 'genres', 'is_resident', 'notes'])]
#[Hidden(['phone', 'notes', 'real_name'])]
class Dj extends Model
{
    /** @use HasFactory<DjFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_resident' => 'boolean'];
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)->withPivot('set_start', 'set_end', 'position');
    }
}
