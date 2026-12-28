<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_reports', function (Blueprint $table) {
            $table->id();
            $table->string('ulid', 26)->unique();
            $table->char('fingerprint', 40)->unique();
            $table->string('type');
            $table->text('message');
            $table->string('location', 500)->nullable();
            $table->string('happened_in', 500);
            $table->text('trace');
            $table->unsignedInteger('times')->default(0);
            $table->unsignedInteger('failed_jobs')->default(0);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamp('solved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_reports');
    }
};
