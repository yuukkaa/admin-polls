<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')
                ->constrained('polls')
                ->cascadeOnDelete();
            $table->foreignId('short_link_id')
                ->constrained('short_links')
                ->restrictOnDelete();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->boolean('is_suspicious')->default(false);
            $table->boolean('is_excluded')->default(false);
            $table->timestamps();

            $table->index(['poll_id', 'submitted_at']);
            $table->index(['poll_id', 'short_link_id', 'submitted_at']);
            $table->index(['poll_id', 'is_suspicious']);
            $table->index(['poll_id', 'is_excluded']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responses');
    }
};
