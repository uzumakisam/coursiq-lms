<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('tenant_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('metric', 100);
            $table->unsignedBigInteger('used_value')->default(0);
            $table->string('period_key', 20);
            $table->timestamps();

            $table->unique(['tenant_id', 'metric', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_usages');
    }
};
