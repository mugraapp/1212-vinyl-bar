<?php

namespace App\Models;

use Database\Factories\PayrollEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Payroll ledger line, ported from the dosie Payroll ("PayrollPlata").
 * Charges (salary, bonus) raise what the bar owes the employee, payments
 * (cash, bank, advance) lower it. Balance = charges − payments.
 */
#[Fillable(['employee_id', 'type', 'date', 'period', 'amount', 'notes', 'created_by'])]
#[Appends(['signed_amount'])]
class PayrollEntry extends Model
{
    /** @use HasFactory<PayrollEntryFactory> */
    use HasFactory;

    public const CHARGES = [
        'salary' => 'Плата (задолжување)',
        'bonus' => 'Бонус',
    ];

    public const PAYMENTS = [
        'cash' => 'Исплата готово',
        'bank' => 'Исплата жиро',
        'advance' => 'Аванс',
        'deduction' => 'Одбиток',
    ];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'amount' => 'decimal:2'];
    }

    public static function types(): array
    {
        return self::CHARGES + self::PAYMENTS;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function signedAmount(): Attribute
    {
        return Attribute::get(fn () => isset(self::CHARGES[$this->type]) ? (float) $this->amount : -(float) $this->amount);
    }

    /** SQL expression for the signed amount, for balances in one query. */
    public static function signedSql(): string
    {
        $charges = "'".implode("','", array_keys(self::CHARGES))."'";

        return "SUM(CASE WHEN type IN ({$charges}) THEN amount ELSE -amount END)";
    }
}
