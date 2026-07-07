<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 80)->unique();
            $table->enum('billing_interval', ['monthly', 'yearly']);
            $table->unsignedBigInteger('price_minor');
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->json('limits_json')->nullable();
            $table->timestamps();

            $table->index(['is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
