<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('instructor_id')->constrained('categories')->nullOnDelete();
            $table->string('seo_title', 60)->nullable()->after('description');
            $table->string('seo_description', 160)->nullable()->after('seo_title');
            $table->json('seo_keywords_json')->nullable()->after('seo_description');

            $table->index(['tenant_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'category_id']);
            $table->dropForeign(['category_id']);
            $table->dropColumn(['category_id', 'seo_title', 'seo_description', 'seo_keywords_json']);
        });
    }
};
