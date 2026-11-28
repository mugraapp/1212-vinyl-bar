<?php

namespace App\Models;

use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Incoming purchase (набавка), ported from the dosie admin and kept at
 * document level: who, when, how it was paid, total and VAT.
 */
#[Fillable(['supplier_id', 'user_id', 'date', 'payment_type', 'category', 'document_number', 'amount', 'tax', 'due_date', 'paid_at', 'attachment_path', 'notes'])]
#[Appends(['is_paid', 'is_overdue', 'has_attachment'])]
class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    public const PAYMENT_TYPES = [
        'cash' => 'Кеш',
        'invoice' => 'Фактура',
        'receipt' => 'Сметкопотврда / фискална',
        'bank' => 'Жиро',
    ];

    /** Payment types that are settled on the spot. */
    public const PAID_ON_THE_SPOT = ['cash', 'receipt'];

    public const CATEGORIES = [
        'coffee' => 'Кафе',
        'drinks' => 'Пијалоци',
        'food' => 'Храна',
        'consumables' => 'Потрошен материјал',
        'vinyl' => 'Плочи',
        'merch' => 'Мерч / облека',
        'inventory' => 'Инвентар / опрема',
        'services' => 'Услуги',
        'rent_utilities' => 'Кирија и комуналии',
        'tax' => 'Даноци и такси',
        'other' => 'Друго',
    ];

    protected $hidden = ['attachment_path'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'paid_at' => 'date:Y-m-d',
            'amount' => 'decimal:2',
            'tax' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnpaid(Builder $query): void
    {
        $query->whereNull('paid_at');
    }

    protected function isPaid(): Attribute
    {
        return Attribute::get(fn () => $this->paid_at !== null);
    }

    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn () => $this->paid_at === null && $this->due_date?->lt(today()));
    }

    protected function hasAttachment(): Attribute
    {
        return Attribute::get(fn () => filled($this->attachment_path));
    }
}
