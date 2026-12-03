<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionOption extends Model
{
    protected $fillable = [
        'question_id',
        'text',
        'normalized_text',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (QuestionOption $option): void {
            $option->text = trim($option->text);
            $option->normalized_text = self::normalize($option->text);
        });
    }

    public static function normalize(string $text): string
    {
        return mb_strtolower(trim($text), 'UTF-8');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
