<?php

namespace App\Models;

use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One working shift (смена) of an employee on a day.
 */
#[Fillable(['employee_id', 'date', 'start', 'end', 'position', 'paid', 'notes', 'created_by'])]
#[Appends(['hours'])]
class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory;

    /** Shift templates for a bar open 12–20h (staff come a bit earlier and stay to close). */
    public const PRESETS = [
        'full' => ['label' => 'Цел ден', 'start' => '11:30', 'end' => '20:30'],
        'morning' => ['label' => 'Прва', 'start' => '11:30', 'end' => '16:00'],
        'evening' => ['label' => 'Втора', 'start' => '16:00', 'end' => '20:30'],
    ];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'paid' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** Length in hours; an end before the start means past midnight. */
    protected function hours(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->start || ! $this->end) {
                return null;
            }
            [$sh, $sm] = array_map('intval', explode(':', $this->start));
            [$eh, $em] = array_map('intval', explode(':', $this->end));
            $minutes = ($eh * 60 + $em) - ($sh * 60 + $sm);
            if ($minutes <= 0) {
                $minutes += 24 * 60;
            }

            return round($minutes / 60, 2);
        });
    }
}
