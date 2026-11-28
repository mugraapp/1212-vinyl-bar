<?php

namespace App\Models;

use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_id', 'name', 'email', 'phone', 'level', 'message', 'status', 'notes'])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    public const LEVELS = [
        'beginner' => 'Почетник',
        'some' => 'Имам малку искуство',
        'advanced' => 'Напреден',
    ];

    public const STATUSES = [
        'new' => 'Нова',
        'contacted' => 'Контактиран',
        'enrolled' => 'Запишан',
        'cancelled' => 'Откажано',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
