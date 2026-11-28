<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('djs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('real_name')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('instagram')->nullable();
            $table->string('soundcloud')->nullable();
            $table->string('genres')->nullable();
            $table->boolean('is_resident')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('dj_event', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dj_id')->constrained()->cascadeOnDelete();
            $table->string('set_start', 5)->nullable();
            $table->string('set_end', 5)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->unique(['event_id', 'dj_id']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->string('stream_url')->nullable()->after('video_url');
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('stream_url'));
        Schema::dropIfExists('dj_event');
        Schema::dropIfExists('djs');
    }
};
