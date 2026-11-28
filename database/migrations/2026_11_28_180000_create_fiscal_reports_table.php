<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiscal_reports', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('z_number', 20)->nullable();
            foreach ([18, 10, 5, 0] as $rate) {
                $table->decimal("turnover_{$rate}", 12, 2)->default(0);
                $table->decimal("vat_{$rate}", 12, 2)->default(0);
            }
            $table->decimal('total', 12, 2);
            $table->decimal('total_vat', 12, 2);
            $table->decimal('cash', 12, 2)->nullable();
            $table->decimal('card', 12, 2)->nullable();
            $table->date('deposited_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiscal_reports');
    }
};
