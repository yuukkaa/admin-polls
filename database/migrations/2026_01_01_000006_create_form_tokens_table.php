<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_tokens', function (Blueprint $table) {
            $table->string('token', 64)->collation('utf8mb4_bin')->primary();
            $table->foreignId('short_link_id')
                ->constrained('short_links')
                ->cascadeOnDelete();
            $table->timestamp('issued_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_tokens');
    }
};
