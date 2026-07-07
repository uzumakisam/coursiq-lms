<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('page_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('layout_id')->constrained('page_layouts')->cascadeOnDelete();
            $table->string('component_type', 120);
            $table->json('props_json')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['layout_id', 'sort_order']);
            $table->index(['tenant_id', 'component_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_components');
    }
};
