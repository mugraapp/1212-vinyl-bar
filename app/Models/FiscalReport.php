<?php

namespace App\Models;

use Database\Factories\FiscalReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Daily Z report of the fiscal cash register (дневен промет), ported from
 * the dosie FiscalReport: turnover and VAT per rate, plus the cash/card split.
 */
#[Fillable(['date', 'z_number', 'turnover_18', 'vat_18', 'turnover_10', 'vat_10', 'turnover_5', 'vat_5', 'turnover_0', 'vat_0', 'total', 'total_vat', 'cash', 'card', 'deposited_at', 'user_id', 'notes'])]
class FiscalReport extends Model
{
    /** @use HasFactory<FiscalReportFactory> */
    use HasFactory;

    /** Macedonian VAT rates printed on the Z report. */
    public const RATES = [18, 10, 5, 0];

    protected function casts(): array
    {
        $casts = [
            'date' => 'date:Y-m-d',
            'deposited_at' => 'date:Y-m-d',
            'total' => 'decimal:2',
            'total_vat' => 'decimal:2',
            'cash' => 'decimal:2',
            'card' => 'decimal:2',
        ];
        foreach (self::RATES as $rate) {
            $casts["turnover_{$rate}"] = 'decimal:2';
            $casts["vat_{$rate}"] = 'decimal:2';
        }

        return $casts;
    }

    protected static function booted(): void
    {
        static::saving(function (FiscalReport $report) {
            $report->total = collect(self::RATES)->sum(fn ($r) => (float) $report->{"turnover_{$r}"});
            $report->total_vat = collect(self::RATES)->sum(fn ($r) => (float) $report->{"vat_{$r}"});
        });
    }

    /** VAT contained in a gross amount at the given rate. */
    public static function vatFromGross(float $gross, int $rate): float
    {
        return round($gross * $rate / (100 + $rate), 2);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
