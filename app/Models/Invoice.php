<?php

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Outgoing invoice (излезна фактура), ported from the dosie invoices:
 * items with VAT and discount, payments (advance, instalment, full) and a
 * printable copy. Totals are recalculated from the items and payments.
 */
#[Fillable(['client_id', 'type', 'number', 'date', 'due_date', 'client_name', 'client_tax_number', 'client_address', 'client_city', 'notes', 'created_by'])]
#[Appends(['status', 'balance', 'is_overdue'])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    public const TYPES = [
        'invoice' => 'Фактура',
        'advance' => 'Авансна фактура',
        'proforma' => 'Профактура',
    ];

    public const STATUSES = [
        'unpaid' => 'Неплатена',
        'partial' => 'Делумно платена',
        'paid' => 'Платена',
    ];

    public const VAT_RATES = [18, 10, 5, 0];

    public const UNITS = ['ком', 'час', 'ден', 'кг', 'л', 'пакет', 'услуга'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'vat' => 'decimal:2',
            'total' => 'decimal:2',
            'paid' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('date');
    }

    /** Suggest the next number for a type and year, e.g. "007/2027". */
    public static function nextNumber(string $type, int $year): string
    {
        $last = static::where('type', $type)->where('number', 'like', "%/{$year}")->pluck('number')
            ->map(fn ($n) => (int) strtok($n, '/'))->max() ?? 0;

        return sprintf('%03d/%d', $last + 1, $year);
    }

    public function recalculate(): void
    {
        $this->loadMissing('items', 'payments');
        $this->subtotal = $this->items->sum('net');
        $this->vat = $this->items->sum('vat');
        $this->total = $this->items->sum('total');
        $this->paid = $this->payments->sum('amount');
        $this->saveQuietly();
    }

    protected function balance(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->total - (float) $this->paid, 2));
    }

    protected function status(): Attribute
    {
        return Attribute::get(function () {
            if ((float) $this->total > 0 && $this->balance <= 0.004) {
                return 'paid';
            }

            return (float) $this->paid > 0 ? 'partial' : 'unpaid';
        });
    }

    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn () => $this->status !== 'paid' && $this->type !== 'proforma' && $this->due_date?->lt(today()));
    }
}
