<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Staff member, ported from the dosie Employee. Pay can be a monthly
 * salary, a daily rate per shift (дневница) or an hourly rate.
 */
#[Fillable(['name', 'nickname', 'phone', 'position', 'pay_type', 'monthly_salary', 'daily_rate', 'hourly_rate', 'start_date', 'is_active', 'color', 'notes'])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    public const POSITIONS = [
        'barista' => 'Бариста',
        'bartender' => 'Шанкер',
        'service' => 'Сервис',
        'shop' => 'Продавница / плочи',
        'dj_teacher' => 'DJ инструктор',
        'cleaning' => 'Хигиена',
        'manager' => 'Менаџер',
    ];

    public const PAY_TYPES = [
        'monthly' => 'Месечна плата',
        'daily' => 'Дневница по смена',
        'hourly' => 'По час',
    ];

    public const COLORS = ['amber', 'sky', 'emerald', 'fuchsia', 'rose', 'lime', 'violet', 'cyan'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
            'monthly_salary' => 'decimal:2',
            'daily_rate' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
        ];
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function displayName(): string
    {
        return $this->nickname ?: $this->name;
    }
}
