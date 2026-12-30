<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('djs', function (Blueprint $table) {
            $table->json('photos')->nullable()->after('genres');
        });
    }

    public function down(): void
    {
        Schema::table('djs', fn (Blueprint $table) => $table->dropColumn('photos'));
    }
};
