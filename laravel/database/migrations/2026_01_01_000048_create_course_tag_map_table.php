<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('course_tag_map', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('course_tags')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['course_id', 'tag_id']);
            $table->index(['tag_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_tag_map');
    }
};
