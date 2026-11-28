<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['date', 'method', 'amount', 'notes'])]
class InvoicePayment extends Model
{
    public const METHODS = [
        'bank' => 'Жиро',
        'cash' => 'Готово (фискална)',
        'card' => 'Картичка',
        'compensation' => 'Компензација',
    ];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'amount' => 'decimal:2'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
