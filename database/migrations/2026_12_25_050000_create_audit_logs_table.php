<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('user_email')->nullable();
            $table->uuid('request_id')->index();
            $table->string('method', 10)->index();
            $table->string('route_name')->nullable()->index();
            $table->string('path')->index();
            $table->json('route_parameters')->nullable();
            $table->json('request_data')->nullable();
            $table->unsignedSmallInteger('status_code')->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('user_agent', 1000)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('occurred_at')->index();

            $table->index(['user_id', 'occurred_at']);
            $table->index(['method', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
