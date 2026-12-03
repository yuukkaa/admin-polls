<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')
                ->constrained('polls')
                ->cascadeOnDelete();
            $table->string('code', 16)->collation('utf8mb4_bin')->unique();
            $table->string('name', 64);
            $table->unsignedInteger('max_responses')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('password_hash', 255)->nullable();
            $table->unsignedInteger('visits_count')->default(0);
            $table->unsignedInteger('completions_count')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['poll_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
