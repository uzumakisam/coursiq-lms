<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->enum('status', ['active', 'suspended', 'trial'])->default('trial');
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('billing_email', 191);
            $table->string('default_locale', 10)->default('en');
            $table->string('default_timezone', 50)->default('UTC');
            $table->json('settings_json')->nullable();
            $table->timestamps();

            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
