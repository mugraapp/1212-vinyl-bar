<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['description', 'quantity', 'unit', 'unit_price', 'vat_rate', 'discount', 'net', 'vat', 'total', 'position'])]
class InvoiceItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'net' => 'decimal:2',
            'vat' => 'decimal:2',
            'total' => 'decimal:2',
            'vat_rate' => 'integer',
        ];
    }

    /**
     * Line amounts from quantity × price without VAT, less discount %, plus VAT.
     *
     * @return array{net: float, vat: float, total: float}
     */
    public static function amounts(float $quantity, float $unitPrice, int $vatRate, float $discount = 0): array
    {
        $net = round($quantity * $unitPrice * (1 - $discount / 100), 2);
        $vat = round($net * $vatRate / 100, 2);

        return ['net' => $net, 'vat' => $vat, 'total' => round($net + $vat, 2)];
    }
}
