<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\DateTimeHelper;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class ShortLinkService
{
    public function generateCode(): string
    {
        $alphabet = (string) config('polls.code_alphabet');
        $length = (int) config('polls.code_length', 7);
        $maxIndex = strlen($alphabet) - 1;

        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, $maxIndex)];
        }

        return $code;
    }

    public function create(Poll $poll, array $data): ShortLink
    {
        $maxAttempts = (int) config('polls.code_generation_attempts', 5);
        $expiresAt = DateTimeHelper::parseInputToUtc($data['expires_at'] ?? null);
        $password = isset($data['password']) && trim((string) $data['password']) !== ''
            ? (string) $data['password']
            : null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $code = $this->generateCode();

            if (ShortLink::withTrashed()->where('code', $code)->exists()) {
                continue;
            }

            try {
                return ShortLink::create([
                    'poll_id' => $poll->id,
                    'code' => $code,
                    'name' => trim((string) $data['name']),
                    'max_responses' => isset($data['max_responses']) && $data['max_responses'] !== ''
                        ? (int) $data['max_responses']
                        : null,
                    'expires_at' => $expiresAt,
                    'is_active' => true,
                    'password_hash' => $password !== null ? Hash::make($password) : null,
                ]);
            } catch (QueryException $e) {
                // Повторяем при коллизии уникального индекса
                if ($attempt === $maxAttempts) {
                    throw new RuntimeException('Не удалось сгенерировать уникальный код ссылки после 5 попыток.', 0, $e);
                }
            }
        }

        throw new RuntimeException('Не удалось сгенерировать уникальный код ссылки после 5 попыток.');
    }

    public function toggle(ShortLink $link): ShortLink
    {
        $link->update(['is_active' => ! $link->is_active]);

        return $link;
    }

    public function delete(ShortLink $link): void
    {
        $link->delete();
    }
}
