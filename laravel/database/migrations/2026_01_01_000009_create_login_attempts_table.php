<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 191)->nullable();
            $table->string('ip_address', 45);
            $table->string('fingerprint', 191)->nullable();
            $table->enum('status', ['success', 'failed', 'locked']);
            $table->string('reason', 191)->nullable();
            $table->timestamp('attempted_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['email', 'attempted_at']);
            $table->index(['ip_address', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
