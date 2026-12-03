<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('response_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')
                ->constrained('responses')
                ->cascadeOnDelete();
            $table->foreignId('question_id')
                ->constrained('questions')
                ->cascadeOnDelete();
            $table->foreignId('question_option_id')
                ->nullable()
                ->constrained('question_options')
                ->nullOnDelete();
            $table->string('question_text_snapshot', 255);
            $table->string('option_text_snapshot', 128)->nullable();
            $table->unsignedTinyInteger('scale_value')->nullable();
            $table->string('text_value', 500)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['response_id', 'question_id']);
            $table->index(['question_id', 'question_option_id']);
            $table->index(['question_id', 'scale_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_answers');
    }
};
