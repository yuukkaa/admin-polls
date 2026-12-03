<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollService
{
    public function create(array $data): Poll
    {
        return DB::transaction(function () use ($data): Poll {
            $poll = Poll::create([
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'category_id' => (int) $data['category_id'],
                'status' => Poll::STATUS_DRAFT,
                'starts_at' => DateTimeHelper::parseInputToUtc($data['starts_at'] ?? null),
                'ends_at' => DateTimeHelper::parseInputToUtc($data['ends_at'] ?? null),
            ]);

            $this->syncDraftQuestions($poll, $data['questions']);

            return $poll->load('questions.options');
        });
    }

    public function update(Poll $poll, array $data): Poll
    {
        return DB::transaction(function () use ($poll, $data): Poll {
            $poll->loadMissing('questions.options');
            $hasResponses = $poll->responses()->exists();

            $pollAttributes = [
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'starts_at' => DateTimeHelper::parseInputToUtc($data['starts_at'] ?? null),
                'ends_at' => DateTimeHelper::parseInputToUtc($data['ends_at'] ?? null),
            ];

            if (! $hasResponses) {
                $pollAttributes['category_id'] = (int) $data['category_id'];
            }

            $poll->update($pollAttributes);

            if ($poll->isDraft()) {
                $this->syncDraftQuestions($poll, $data['questions']);
            } else {
                $this->updateRestrictedQuestions($poll, $data['questions'], $hasResponses);
            }

            return $poll->refresh()->load('questions.options');
        });
    }

    public function changeStatus(Poll $poll, string $targetStatus): Poll
    {
        $poll->loadMissing('questions.options');

        if ($targetStatus === $poll->status) {
            return $poll;
        }

        if ($targetStatus === Poll::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Нельзя вернуть опрос в статус «Черновик».',
            ]);
        }

        if ($targetStatus === Poll::STATUS_PUBLISHED) {
            if (! in_array($poll->status, [Poll::STATUS_DRAFT, Poll::STATUS_CLOSED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Недопустимый переход статуса.',
                ]);
            }

            if ($poll->isClosed() && $poll->ends_at !== null && $poll->ends_at->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
                throw ValidationException::withMessages([
                    'status' => 'Нельзя повторно опубликовать опрос, у которого дата окончания уже наступила.',
                ]);
            }

            $this->ensurePollPublishable($poll);
            $poll->update(['status' => Poll::STATUS_PUBLISHED]);

            return $poll;
        }

        if ($targetStatus === Poll::STATUS_CLOSED) {
            if (! $poll->isPublished()) {
                throw ValidationException::withMessages([
                    'status' => 'Закрыть можно только опубликованный опрос.',
                ]);
            }

            $poll->update(['status' => Poll::STATUS_CLOSED]);

            return $poll;
        }

        throw ValidationException::withMessages([
            'status' => 'Неизвестный статус опроса.',
        ]);
    }

    public function copy(Poll $poll): Poll
    {
        $poll->loadMissing('questions.options');

        return DB::transaction(function () use ($poll): Poll {
            $newTitle = $this->generateCopyTitle($poll->title);

            $copy = Poll::create([
                'title' => $newTitle,
                'description' => $poll->description,
                'category_id' => $poll->category_id,
                'status' => Poll::STATUS_DRAFT,
                'starts_at' => $poll->starts_at,
                'ends_at' => $poll->ends_at,
            ]);

            foreach ($poll->questions as $question) {
                $newQuestion = Question::create([
                    'poll_id' => $copy->id,
                    'type' => $question->type,
                    'text' => $question->text,
                    'is_required' => $question->is_required,
                    'sort_order' => $question->sort_order,
                    'min_choices' => $question->min_choices,
                    'max_choices' => $question->max_choices,
                    'scale_max' => $question->scale_max,
                ]);

                foreach ($question->options as $option) {
                    QuestionOption::create([
                        'question_id' => $newQuestion->id,
                        'text' => $option->text,
                        'normalized_text' => $option->normalized_text,
                        'sort_order' => $option->sort_order,
                    ]);
                }
            }

            return $copy;
        });
    }

    private function syncDraftQuestions(Poll $poll, array $questionsData): void
    {
        $existingQuestions = $poll->questions->keyBy('id');
        $keptQuestionIds = [];

        foreach (array_values($questionsData) as $index => $qData) {
            $qId = isset($qData['id']) ? (int) $qData['id'] : null;
            $type = $qData['type'];
            $sortOrder = isset($qData['sort_order']) ? (int) $qData['sort_order'] : ($index + 1);

            $attributes = [
                'poll_id' => $poll->id,
                'type' => $type,
                'text' => trim((string) $qData['text']),
                'is_required' => (bool) ($qData['is_required'] ?? false),
                'sort_order' => $sortOrder,
                'min_choices' => $type === Question::TYPE_MULTIPLE ? (int) $qData['min_choices'] : null,
                'max_choices' => $type === Question::TYPE_MULTIPLE ? (int) $qData['max_choices'] : null,
                'scale_max' => $type === Question::TYPE_SCALE ? (int) $qData['scale_max'] : null,
            ];

            if ($qId && $existingQuestions->has($qId)) {
                $question = $existingQuestions->get($qId);
                $question->update($attributes);
            } else {
                $question = Question::create($attributes);
            }

            $keptQuestionIds[] = $question->id;

            if ($question->hasOptions()) {
                $this->syncDraftOptions($question, $qData['options'] ?? []);
            } else {
                $question->options()->each(fn (QuestionOption $opt) => $opt->delete());
            }
        }

        foreach ($existingQuestions as $oldQuestion) {
            if (! in_array($oldQuestion->id, $keptQuestionIds, true)) {
                $oldQuestion->delete();
            }
        }
    }

    private function syncDraftOptions(Question $question, array $optionsData): void
    {
        $existingOptions = $question->options->keyBy('id');
        $keptIds = [];

        foreach (array_values($optionsData) as $index => $optData) {
            $optId = is_array($optData) && isset($optData['id']) ? (int) $optData['id'] : null;
            $text = is_array($optData) ? trim((string) ($optData['text'] ?? '')) : trim((string) $optData);

            $attributes = [
                'question_id' => $question->id,
                'text' => $text,
                'normalized_text' => QuestionOption::normalize($text),
                'sort_order' => $index + 1,
            ];

            if ($optId && $existingOptions->has($optId)) {
                $option = $existingOptions->get($optId);
                $option->update($attributes);
            } else {
                $option = QuestionOption::create($attributes);
            }

            $keptIds[] = $option->id;
        }

        foreach ($existingOptions as $oldOption) {
            if (! in_array($oldOption->id, $keptIds, true)) {
                $oldOption->delete();
            }
        }
    }

    private function updateRestrictedQuestions(Poll $poll, array $questionsData, bool $hasResponses): void
    {
        $existingQuestions = $poll->questions->keyBy('id');

        foreach (array_values($questionsData) as $index => $qData) {
            $qId = (int) ($qData['id'] ?? 0);
            $question = $existingQuestions->get($qId);
            if (! $question) {
                continue;
            }

            $updates = [
                'text' => trim((string) $qData['text']),
            ];

            if (! $hasResponses && isset($qData['sort_order'])) {
                $updates['sort_order'] = (int) $qData['sort_order'];
            }

            $question->update($updates);

            if ($question->hasOptions() && isset($qData['options']) && is_array($qData['options'])) {
                $existingOptions = $question->options->keyBy('id');
                foreach ($qData['options'] as $optData) {
                    $optId = is_array($optData) && isset($optData['id']) ? (int) $optData['id'] : 0;
                    $option = $existingOptions->get($optId);
                    if ($option) {
                        $text = trim((string) ($optData['text'] ?? ''));
                        $option->update([
                            'text' => $text,
                            'normalized_text' => QuestionOption::normalize($text),
                        ]);
                    }
                }
            }
        }
    }

    private function ensurePollPublishable(Poll $poll): void
    {
        if ($poll->questions->isEmpty()) {
            throw ValidationException::withMessages([
                'status' => 'Нельзя опубликовать опрос без вопросов.',
            ]);
        }

        foreach ($poll->questions as $question) {
            if ($question->hasOptions()) {
                $optCount = $question->options->count();
                if ($optCount < 2 || $optCount > 6) {
                    throw ValidationException::withMessages([
                        'status' => "Вопрос «{$question->text}» должен иметь от 2 до 6 вариантов ответа.",
                    ]);
                }
                if ($question->type === Question::TYPE_MULTIPLE) {
                    if ($question->min_choices < 1 || $question->min_choices > $question->max_choices || $question->max_choices > $optCount) {
                        throw ValidationException::withMessages([
                            'status' => "В вопросе «{$question->text}» некорректные значения min/max.",
                        ]);
                    }
                }
            } elseif ($question->type === Question::TYPE_SCALE && ! in_array($question->scale_max, [5, 10], true)) {
                throw ValidationException::withMessages([
                    'status' => "В вопросе «{$question->text}» шкала N должна быть 5 или 10.",
                ]);
            }
        }
    }

    private function generateCopyTitle(string $originalTitle): string
    {
        $base = preg_replace('/\s*\(копия(?:\s+\d+)?\)$/u', '', trim($originalTitle)) ?: trim($originalTitle);
        $candidate = mb_substr($base, 0, 240, 'UTF-8') . ' (копия)';

        if (! Poll::query()->where('title', $candidate)->exists()) {
            return $candidate;
        }

        $num = 2;
        while (true) {
            $suffix = " (копия {$num})";
            $candidate = mb_substr($base, 0, 255 - mb_strlen($suffix, 'UTF-8'), 'UTF-8') . $suffix;
            if (! Poll::query()->where('title', $candidate)->exists()) {
                return $candidate;
            }
            $num++;
        }
    }
}
