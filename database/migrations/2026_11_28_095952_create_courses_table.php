<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('format')->default('course');
            $table->string('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('duration')->nullable();
            $table->unsignedSmallInteger('max_students')->nullable();
            $table->unsignedInteger('price_eur')->nullable();
            $table->string('price_unit')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
