<?php

namespace App\Services;

use App\Models\FormToken;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PollSubmissionService
{
    /**
     * Валидирует ответы пользователя на сервере без зависимости от JavaScript.
     *
     * @return array<int, array<string, mixed>>
     */
    public function validateAnswers(Poll $poll, mixed $rawAnswers): array
    {
        if (! is_array($rawAnswers)) {
            $rawAnswers = [];
        }

        $questions = $poll->questions->keyBy('id');
        $errors = [];

        foreach (array_keys($rawAnswers) as $submittedQuestionId) {
            if (! is_numeric($submittedQuestionId) || ! $questions->has((int) $submittedQuestionId)) {
                $errors["answers.{$submittedQuestionId}"] = ['Несуществующий вопрос в запросе.'];
            }
        }

        $normalized = [];

        foreach ($questions as $question) {
            /** @var Question $question */
            $qId = $question->id;
            $raw = $rawAnswers[$qId] ?? ($rawAnswers[(string) $qId] ?? null);
            $key = "answers.{$qId}";

            if ($question->type === Question::TYPE_SINGLE) {
                $val = is_string($raw) ? trim($raw) : $raw;
                if ($val === null || $val === '') {
                    if ($question->is_required) {
                        $errors[$key] = ['Выберите один вариант ответа.'];
                    }
                    continue;
                }

                if (! is_numeric($val) || (string) (int) $val !== (string) $val) {
                    $errors[$key] = ['Выбран недопустимый вариант ответа.'];
                    continue;
                }

                $optionId = (int) $val;
                $option = $question->options->firstWhere('id', $optionId);
                if ($option === null) {
                    $errors[$key] = ['Выбранный вариант не принадлежит этому вопросу.'];
                    continue;
                }

                $normalized[$qId] = ['option_id' => $option->id, 'option_text' => $option->text];
            } elseif ($question->type === Question::TYPE_MULTIPLE) {
                if ($raw === null || $raw === '' || $raw === []) {
                    if ($question->is_required) {
                        $errors[$key] = ['Выберите варианты ответа.'];
                    }
                    continue;
                }

                if (! is_array($raw)) {
                    $errors[$key] = ['Неверный формат выбранных вариантов.'];
                    continue;
                }

                $selectedIds = [];
                $validOptions = $question->options->keyBy('id');
                $hasInvalid = false;

                foreach ($raw as $item) {
                    if (! is_numeric($item) || (string) (int) $item !== (string) $item) {
                        $errors[$key] = ['Выбран недопустимый вариант ответа.'];
                        $hasInvalid = true;
                        break;
                    }
                    $optId = (int) $item;
                    if (! $validOptions->has($optId)) {
                        $errors[$key] = ['Выбранный вариант не принадлежит этому вопросу.'];
                        $hasInvalid = true;
                        break;
                    }
                    if (in_array($optId, $selectedIds, true)) {
                        $errors[$key] = ['Варианты ответа не должны повторяться.'];
                        $hasInvalid = true;
                        break;
                    }
                    $selectedIds[] = $optId;
                }

                if ($hasInvalid) {
                    continue;
                }

                $count = count($selectedIds);
                if ($question->is_required && $count === 0) {
                    $errors[$key] = ['Выберите варианты ответа.'];
                    continue;
                }

                if ($count > 0) {
                    $min = (int) ($question->min_choices ?? 1);
                    $max = (int) ($question->max_choices ?? $validOptions->count());
                    if ($count < $min || $count > $max) {
                        $errors[$key] = ["Необходимо выбрать от {$min} до {$max} вариантов."];
                        continue;
                    }

                    $normalized[$qId] = [
                        'options' => array_map(
                            fn (int $id) => ['id' => $id, 'text' => $validOptions->get($id)->text],
                            $selectedIds
                        ),
                    ];
                }
            } elseif ($question->type === Question::TYPE_SCALE) {
                $val = is_string($raw) ? trim($raw) : $raw;
                if ($val === null || $val === '') {
                    if ($question->is_required) {
                        $errors[$key] = ['Выберите оценку по шкале.'];
                    }
                    continue;
                }

                if (! is_numeric($val) || (string) (int) $val !== (string) $val) {
                    $errors[$key] = ['Оценка должна быть целым числом.'];
                    continue;
                }

                $scaleVal = (int) $val;
                $maxScale = (int) ($question->scale_max ?? 5);
                if ($scaleVal < 1 || $scaleVal > $maxScale) {
                    $errors[$key] = ["Значение шкалы должно быть от 1 до {$maxScale}."];
                    continue;
                }

                $normalized[$qId] = ['scale_value' => $scaleVal];
            } elseif ($question->type === Question::TYPE_TEXT) {
                if ($raw !== null && ! is_string($raw) && ! is_numeric($raw)) {
                    $errors[$key] = ['Неверный формат текстового ответа.'];
                    continue;
                }

                $text = trim((string) ($raw ?? ''));
                if ($text === '') {
                    if ($question->is_required) {
                        $errors[$key] = ['Заполните текстовый ответ.'];
                    }
                    continue;
                }

                if (mb_strlen($text, 'UTF-8') > 500) {
                    $errors[$key] = ['Ответ не должен превышать 500 символов.'];
                    continue;
                }

                $normalized[$qId] = ['text_value' => $text];
            }
        }

        if ($errors !== []) {
            $validator = Validator::make([], []);
            foreach ($errors as $field => $messages) {
                foreach ($messages as $message) {
                    $validator->errors()->add($field, $message);
                }
            }

            throw new ValidationException($validator);
        }

        return $normalized;
    }

    /**
     * Атомарно проверяет лимит, одноразовый токен формы и сохраняет ответы.
     *
     * @return array{status: string, response: ?PollResponse}
     */
    public function submit(
        ShortLink $link,
        Poll $poll,
        array $normalizedAnswers,
        ?string $formTokenString,
        ?int $sessionStartedTimestamp,
        string $ipAddress,
        ?string $userAgent
    ): array {
        return DB::transaction(function () use (
            $link,
            $poll,
            $normalizedAnswers,
            $formTokenString,
            $sessionStartedTimestamp,
            $ipAddress,
            $userAgent
        ): array {
            $now = CarbonImmutable::now('UTC');

            /** @var ShortLink|null $lockedLink */
            $lockedLink = ShortLink::withTrashed()
                ->where('id', $link->id)
                ->lockForUpdate()
                ->first();

            if ($lockedLink === null || $lockedLink->trashed()) {
                return ['status' => 'gone', 'response' => null];
            }

            if (! $lockedLink->is_active || $lockedLink->isExpired($now)) {
                return ['status' => 'link_invalid', 'response' => null];
            }

            if ($lockedLink->isLimitReached()) {
                return ['status' => 'limit_reached', 'response' => null];
            }

            $startedAt = $sessionStartedTimestamp !== null
                ? CarbonImmutable::createFromTimestamp($sessionStartedTimestamp, 'UTC')
                : $now;

            if ($formTokenString !== null && $formTokenString !== '') {
                /** @var FormToken|null $formToken */
                $formToken = FormToken::query()
                    ->where('token', $formTokenString)
                    ->where('short_link_id', $lockedLink->id)
                    ->lockForUpdate()
                    ->first();

                if ($formToken === null) {
                    return ['status' => 'invalid_token', 'response' => null];
                }

                if ($formToken->used_at !== null) {
                    return ['status' => 'duplicate_token', 'response' => null];
                }

                $formToken->update(['used_at' => $now]);
                $startedAt = $formToken->issued_at->toImmutable();
            }

            $durationSeconds = max(0, (int) $startedAt->diffInSeconds($now));
            $questionsCount = $poll->questions->count();
            $threshold = $questionsCount * (int) config('polls.suspicious_seconds_per_question', 3);
            $isSuspicious = $durationSeconds < $threshold;

            $response = PollResponse::create([
                'poll_id' => $poll->id,
                'short_link_id' => $lockedLink->id,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'started_at' => $startedAt,
                'submitted_at' => $now,
                'duration_seconds' => $durationSeconds,
                'is_suspicious' => $isSuspicious,
                'is_excluded' => false,
            ]);

            foreach ($poll->questions as $question) {
                if (! isset($normalizedAnswers[$question->id])) {
                    continue;
                }

                $ans = $normalizedAnswers[$question->id];

                if ($question->type === Question::TYPE_SINGLE) {
                    ResponseAnswer::create([
                        'response_id' => $response->id,
                        'question_id' => $question->id,
                        'question_option_id' => $ans['option_id'],
                        'question_text_snapshot' => $question->text,
                        'option_text_snapshot' => $ans['option_text'],
                        'created_at' => $now,
                    ]);
                } elseif ($question->type === Question::TYPE_MULTIPLE) {
                    foreach ($ans['options'] as $opt) {
                        ResponseAnswer::create([
                            'response_id' => $response->id,
                            'question_id' => $question->id,
                            'question_option_id' => $opt['id'],
                            'question_text_snapshot' => $question->text,
                            'option_text_snapshot' => $opt['text'],
                            'created_at' => $now,
                        ]);
                    }
                } elseif ($question->type === Question::TYPE_SCALE) {
                    ResponseAnswer::create([
                        'response_id' => $response->id,
                        'question_id' => $question->id,
                        'question_text_snapshot' => $question->text,
                        'scale_value' => $ans['scale_value'],
                        'created_at' => $now,
                    ]);
                } elseif ($question->type === Question::TYPE_TEXT) {
                    ResponseAnswer::create([
                        'response_id' => $response->id,
                        'question_id' => $question->id,
                        'question_text_snapshot' => $question->text,
                        'text_value' => $ans['text_value'],
                        'created_at' => $now,
                    ]);
                }
            }

            $lockedLink->increment('completions_count');

            return ['status' => 'created', 'response' => $response];
        });
    }
}
