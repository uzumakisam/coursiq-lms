<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_checkouts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('course_id')->constrained();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('student_id')->constrained('users');
            $t->unsignedInteger('amount');
            $t->string('currency', 3);
            $t->string('session')->nullable()->unique();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->unique(['course_id','student_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('course_checkouts'); }
};
