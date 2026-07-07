<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('username', 80)->nullable();
            $table->string('display_name', 120)->nullable();
            $table->string('avatar_path', 255)->nullable();
            $table->text('bio')->nullable();
            $table->string('website_url', 255)->nullable();
            $table->json('preferences_json')->nullable();
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX profiles_tenant_username_unique ON profiles (tenant_id, username) WHERE username IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
