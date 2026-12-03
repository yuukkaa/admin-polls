<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'poll_id',
        'code',
        'name',
        'max_responses',
        'expires_at',
        'is_active',
        'password_hash',
        'visits_count',
        'completions_count',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'max_responses' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'visits_count' => 'integer',
            'completions_count' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function formTokens(): HasMany
    {
        return $this->hasMany(FormToken::class);
    }

    public function hasPassword(): bool
    {
        return $this->password_hash !== null && $this->password_hash !== '';
    }

    public function isExpired(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now('UTC');

        return $this->expires_at !== null && $this->expires_at->lessThanOrEqualTo($now);
    }

    public function isLimitReached(): bool
    {
        return $this->max_responses !== null && $this->completions_count >= $this->max_responses;
    }

    public function remainingLimit(): ?int
    {
        if ($this->max_responses === null) {
            return null;
        }

        return max(0, $this->max_responses - $this->completions_count);
    }

    public function conversionFormatted(): string
    {
        if ($this->visits_count <= 0) {
            return '—';
        }

        $percent = ($this->completions_count / $this->visits_count) * 100;

        return number_format($percent, 1, '.', '') . '%';
    }

    public function statusLabel(?CarbonImmutable $now = null): string
    {
        if (! $this->is_active) {
            return 'неактивна';
        }

        if ($this->isExpired($now)) {
            return 'истёк срок';
        }

        if ($this->isLimitReached()) {
            return 'лимит исчерпан';
        }

        return 'активна';
    }
}
