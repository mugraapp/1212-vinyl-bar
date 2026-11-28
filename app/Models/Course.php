<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'format', 'summary', 'description', 'duration', 'max_students', 'price_eur', 'price_unit', 'is_active', 'sort'])]
#[Appends(['format_label'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    public const FORMATS = [
        'course' => 'Курс',
        'private' => 'Приватни часови',
        'workshop' => 'Работилница',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'max_students' => 'integer',
            'price_eur' => 'integer',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Course $course) {
            if (blank($course->slug)) {
                $base = Str::slug($course->name) ?: 'kurs';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->whereKeyNot($course->getKey())->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $course->slug = $slug;
            }
        });
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    protected function formatLabel(): Attribute
    {
        return Attribute::get(fn () => self::FORMATS[$this->format] ?? $this->format);
    }
}
