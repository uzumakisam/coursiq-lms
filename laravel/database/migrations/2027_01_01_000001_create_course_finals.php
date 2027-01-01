<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_finals', function (Blueprint $table) {
            $table->foreignId('course_id')->primary()->constrained()->cascadeOnDelete();
            $table->json('questions');
        });
        Schema::create('course_awards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->timestamp('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_awards');
        Schema::dropIfExists('course_finals');
    }
};
