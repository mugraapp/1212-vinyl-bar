<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'employee_id', 'notification_prefs'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Admin sees everything, a manager everything except payroll,
     * staff only their own shifts.
     */
    public const ROLES = [
        'admin' => 'Админ',
        'manager' => 'Менаџер',
        'staff' => 'Вработен',
    ];

    /**
     * Phone notifications. "roles" lists who gets the type; "employee" types
     * go to anyone whose login is linked to an employee.
     */
    public const PUSH_TYPES = [
        'enrollment' => ['label' => 'Нова пријава за DJ школа', 'roles' => ['admin', 'manager']],
        'event' => ['label' => 'Нов или променет настан', 'roles' => ['admin', 'manager']],
        'purchase_due' => ['label' => 'Фактура од добавувач доспева за плаќање', 'roles' => ['admin', 'manager']],
        'fiscal_missing' => ['label' => 'Нема внесен Z-извештај до 21 ч', 'roles' => ['admin', 'manager']],
        'invoice_overdue' => ['label' => 'Излезни фактури ненаплатени по рок', 'roles' => ['admin', 'manager']],
        'shift_changed' => ['label' => 'Моја смена е додадена, променета или избришана', 'employee' => true],
        'shift_reminder' => ['label' => 'Потсетник вечер пред моја смена', 'employee' => true],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_prefs' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    /** Admins and managers run the bar. */
    public function scopeTeam(Builder $query): void
    {
        $query->whereIn('role', ['admin', 'manager']);
    }

    /**
     * The notification types this user can receive, with their current setting.
     *
     * @return array<string, array{label: string, enabled: bool}>
     */
    public function pushTypes(): array
    {
        $types = [];
        foreach (self::PUSH_TYPES as $key => $type) {
            $allowed = ($type['employee'] ?? false) ? $this->employee_id !== null : in_array($this->role, $type['roles'], true);
            if ($allowed) {
                $types[$key] = ['label' => $type['label'], 'enabled' => (bool) ($this->notification_prefs[$key] ?? true)];
            }
        }

        return $types;
    }

    public function wantsPush(string $type): bool
    {
        return $this->pushTypes()[$type]['enabled'] ?? false;
    }
}
