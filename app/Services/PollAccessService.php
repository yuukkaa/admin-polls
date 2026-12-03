<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class PollAccessService
{
    public const OUTCOME_NOT_FOUND = 'not_found';
    public const OUTCOME_GONE = 'gone';
    public const OUTCOME_LINK_INVALID = 'link_invalid';
    public const OUTCOME_POLL_UNAVAILABLE = 'poll_unavailable';
    public const OUTCOME_LIMIT_REACHED = 'limit_reached';
    public const OUTCOME_ALREADY_COMPLETED = 'already_completed';
    public const OUTCOME_PASSWORD_REQUIRED = 'password_required';
    public const OUTCOME_OK = 'ok';

    /**
     * Проверяет доступность опроса строго в порядке таблицы из раздела 5 ТЗ.
     *
     * @return array{outcome: string, status: int, message: string, link: ?ShortLink, poll: ?Poll}
     */
    public function evaluate(string $code, Request $request): array
    {
        $now = CarbonImmutable::now('UTC');

        $link = ShortLink::withTrashed()
            ->with(['poll' => fn ($q) => $q->withTrashed()->with(['category', 'questions.options'])])
            ->where('code', $code)
            ->first();

        // 1. Код не существует или опрос — черновик -> 404
        if ($link === null || $link->poll === null || $link->poll->isDraft()) {
            return [
                'outcome' => self::OUTCOME_NOT_FOUND,
                'status' => 404,
                'message' => 'Страница не найдена.',
                'link' => $link,
                'poll' => $link?->poll,
            ];
        }

        $poll = $link->poll;

        // 2. Ссылка удалена или опрос удалён -> 410
        if ($link->trashed() || $poll->trashed()) {
            return [
                'outcome' => self::OUTCOME_GONE,
                'status' => 410,
                'message' => 'Опрос больше не доступен',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 3. Ссылка деактивирована или истёк её срок действия -> 403
        if (! $link->is_active || $link->isExpired($now)) {
            return [
                'outcome' => self::OUTCOME_LINK_INVALID,
                'status' => 403,
                'message' => 'Ссылка недействительна',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 4. Опрос закрыт или текущее время вне периода проведения -> 403
        $beforeStart = $poll->starts_at !== null && $now->lt($poll->starts_at);
        $afterEnd = $poll->ends_at !== null && $now->gt($poll->ends_at);
        if ($poll->isClosed() || $beforeStart || $afterEnd) {
            $message = 'Опрос не проводится';
            if (! $poll->isClosed() && $beforeStart) {
                $message .= '. Дата и время начала: ' . DateTimeHelper::formatDisplay($poll->starts_at) . ' (МСК)';
            }

            return [
                'outcome' => self::OUTCOME_POLL_UNAVAILABLE,
                'status' => 403,
                'message' => $message,
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 5. Лимит прохождений по ссылке исчерпан -> 403
        if ($link->isLimitReached()) {
            return [
                'outcome' => self::OUTCOME_LIMIT_REACHED,
                'status' => 403,
                'message' => 'Лимит прохождений исчерпан',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 6. Этот браузер уже прошёл опрос по этой ссылке -> 200
        if ($request->cookie($this->completedCookieName($link->id)) === '1') {
            return [
                'outcome' => self::OUTCOME_ALREADY_COMPLETED,
                'status' => 200,
                'message' => 'Вы уже прошли этот опрос',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // Доп. функция (Вариант 2 — B): Пароль на короткую ссылку
        if ($link->hasPassword() && ! $request->session()->get($this->unlockedSessionKey($link->id), false)) {
            return [
                'outcome' => self::OUTCOME_PASSWORD_REQUIRED,
                'status' => 200,
                'message' => 'Для доступа к опросу введите пароль.',
                'link' => $link,
                'poll' => $poll,
            ];
        }

        // 7. Все проверки пройдены -> 200
        return [
            'outcome' => self::OUTCOME_OK,
            'status' => 200,
            'message' => '',
            'link' => $link,
            'poll' => $poll,
        ];
    }

    public function completedCookieName(int $shortLinkId): string
    {
        return 'poll_done_' . $shortLinkId;
    }

    public function visitCookieName(int $shortLinkId): string
    {
        return 'poll_visit_' . $shortLinkId;
    }

    public function unlockedSessionKey(int $shortLinkId): string
    {
        return 'short_link_unlocked.' . $shortLinkId;
    }
}
