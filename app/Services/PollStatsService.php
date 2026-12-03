<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use App\Support\DateTimeHelper;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PollStatsService
{
    /**
     * Подсчёт статистики опроса за константное количество SQL-запросов.
     *
     * @return array<string, mixed>
     */
    public function buildStats(
        Poll $poll,
        ?int $shortLinkId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $poll->load(['questions.options']);

        $fromUtc = DateTimeHelper::dateStartToUtc($dateFrom)?->format('Y-m-d H:i:s');
        $toUtc = DateTimeHelper::dateEndToUtc($dateTo)?->format('Y-m-d H:i:s');

        $applyResponseFilters = static function (Builder $query, string $alias = 'r') use ($poll, $shortLinkId, $fromUtc, $toUtc): void {
            $prefix = $alias !== '' ? $alias . '.' : '';
            $query->where($prefix . 'poll_id', $poll->id)
                ->where($prefix . 'is_excluded', false);

            if ($shortLinkId !== null) {
                $query->where($prefix . 'short_link_id', $shortLinkId);
            }
            if ($fromUtc !== null) {
                $query->where($prefix . 'submitted_at', '>=', $fromUtc);
            }
            if ($toUtc !== null) {
                $query->where($prefix . 'submitted_at', '<=', $toUtc);
            }
        };

        // 1. Общее количество учтённых прохождений
        $responsesQuery = DB::table('responses as r');
        $applyResponseFilters($responsesQuery, 'r');
        $totalResponses = (int) $responsesQuery->count();

        // 2. Количество ответивших на каждый вопрос
        $answeredQuery = DB::table('response_answers as ra')
            ->join('responses as r', 'r.id', '=', 'ra.response_id');
        $applyResponseFilters($answeredQuery, 'r');
        $answeredCounts = $answeredQuery
            ->selectRaw('ra.question_id, COUNT(DISTINCT ra.response_id) as answered_count')
            ->groupBy('ra.question_id')
            ->pluck('answered_count', 'question_id');

        // 3. Распределение по вариантам ответа (single, multiple)
        $optionQuery = DB::table('response_answers as ra')
            ->join('responses as r', 'r.id', '=', 'ra.response_id')
            ->whereNotNull('ra.question_option_id');
        $applyResponseFilters($optionQuery, 'r');
        $optionRows = $optionQuery
            ->selectRaw('ra.question_id, ra.question_option_id, COUNT(*) as cnt')
            ->groupBy('ra.question_id', 'ra.question_option_id')
            ->get();

        $optionCounts = [];
        foreach ($optionRows as $row) {
            $optionCounts[(int) $row->question_id][(int) $row->question_option_id] = (int) $row->cnt;
        }

        // 4. Распределение по шкале (scale)
        $scaleQuery = DB::table('response_answers as ra')
            ->join('responses as r', 'r.id', '=', 'ra.response_id')
            ->whereNotNull('ra.scale_value');
        $applyResponseFilters($scaleQuery, 'r');
        $scaleRows = $scaleQuery
            ->selectRaw('ra.question_id, ra.scale_value, COUNT(*) as cnt')
            ->groupBy('ra.question_id', 'ra.scale_value')
            ->get();

        $scaleDistributions = [];
        foreach ($scaleRows as $row) {
            $scaleDistributions[(int) $row->question_id][(int) $row->scale_value] = (int) $row->cnt;
        }

        // 5. 10 последних текстовых ответов по каждому text-вопросу (MySQL 8 ROW_NUMBER)
        $textSubQuery = DB::table('response_answers as ra')
            ->join('responses as r', 'r.id', '=', 'ra.response_id')
            ->whereNotNull('ra.text_value');
        $applyResponseFilters($textSubQuery, 'r');
        $textSubQuery->selectRaw(
            'ra.question_id, ra.text_value, r.submitted_at, ' .
            'ROW_NUMBER() OVER (PARTITION BY ra.question_id ORDER BY r.submitted_at DESC, ra.id DESC) as rn'
        );

        $latestTextRows = DB::query()
            ->fromSub($textSubQuery, 'ranked')
            ->where('rn', '<=', 10)
            ->orderBy('question_id')
            ->orderBy('rn')
            ->get();

        $latestTexts = [];
        foreach ($latestTextRows as $row) {
            $latestTexts[(int) $row->question_id][] = [
                'text' => (string) $row->text_value,
                'submitted_at' => (string) $row->submitted_at,
            ];
        }

        $questionsStats = [];

        foreach ($poll->questions as $question) {
            /** @var Question $question */
            $answered = (int) ($answeredCounts[$question->id] ?? 0);
            $skipped = ! $question->is_required ? max(0, $totalResponses - $answered) : 0;

            $item = [
                'id' => $question->id,
                'type' => $question->type,
                'text' => $question->text,
                'is_required' => (bool) $question->is_required,
                'answered' => $answered,
                'skipped' => $skipped,
            ];

            if ($question->type === Question::TYPE_SINGLE) {
                $item['options'] = $this->calculateSingleOptions(
                    $question,
                    $optionCounts[$question->id] ?? [],
                    $answered
                );
            } elseif ($question->type === Question::TYPE_MULTIPLE) {
                $item['options'] = $this->calculateMultipleOptions(
                    $question,
                    $optionCounts[$question->id] ?? [],
                    $answered
                );
            } elseif ($question->type === Question::TYPE_SCALE) {
                $scaleMetrics = $this->calculateScaleMetrics(
                    $scaleDistributions[$question->id] ?? [],
                    (int) ($question->scale_max ?? 5)
                );
                $item['average'] = $scaleMetrics['average'];
                $item['median'] = $scaleMetrics['median'];
                $item['distribution'] = $scaleMetrics['distribution'];
            } elseif ($question->type === Question::TYPE_TEXT) {
                $item['latest_answers'] = $latestTexts[$question->id] ?? [];
            }

            $questionsStats[] = $item;
        }

        return [
            'poll' => [
                'id' => $poll->id,
                'title' => $poll->title,
                'status' => $poll->status,
                'responses_count' => $totalResponses,
            ],
            'questions' => $questionsStats,
        ];
    }

    /**
     * Округление процентов методом наибольшего остатка (сумма = 100).
     * При равных остатках преимущество у варианта с меньшим sort_order.
     *
     * @return array<int, array{id: int, text: string, count: int, percent: int}>
     */
    private function calculateSingleOptions(Question $question, array $countsByOption, int $answered): array
    {
        $options = $question->options->sortBy('sort_order')->values();

        if ($answered <= 0 || $options->isEmpty()) {
            return $options->map(fn ($opt) => [
                'id' => $opt->id,
                'text' => $opt->text,
                'count' => (int) ($countsByOption[$opt->id] ?? 0),
                'percent' => 0,
            ])->all();
        }

        $items = [];
        $floorSum = 0;

        foreach ($options as $idx => $opt) {
            $count = (int) ($countsByOption[$opt->id] ?? 0);
            $numerator = $count * 100;
            $floor = intdiv($numerator, $answered);
            $remainder = $numerator % $answered;

            $floorSum += $floor;
            $items[] = [
                'index' => $idx,
                'id' => $opt->id,
                'text' => $opt->text,
                'sort_order' => (int) $opt->sort_order,
                'count' => $count,
                'percent' => $floor,
                'remainder' => $remainder,
            ];
        }

        $remaining = 100 - $floorSum;

        $sortedForRemainder = $items;
        usort($sortedForRemainder, static function (array $a, array $b): int {
            if ($a['remainder'] !== $b['remainder']) {
                return $b['remainder'] <=> $a['remainder'];
            }

            return $a['sort_order'] <=> $b['sort_order'];
        });

        for ($i = 0; $i < $remaining && $i < count($sortedForRemainder); $i++) {
            $targetIdx = $sortedForRemainder[$i]['index'];
            $items[$targetIdx]['percent']++;
        }

        return array_map(static fn (array $row) => [
            'id' => $row['id'],
            'text' => $row['text'],
            'count' => $row['count'],
            'percent' => $row['percent'],
        ], $items);
    }

    /**
     * @return array<int, array{id: int, text: string, count: int, percent: int}>
     */
    private function calculateMultipleOptions(Question $question, array $countsByOption, int $answered): array
    {
        return $question->options
            ->sortBy('sort_order')
            ->values()
            ->map(function ($opt) use ($countsByOption, $answered): array {
                $count = (int) ($countsByOption[$opt->id] ?? 0);
                $percent = $answered > 0 ? (int) round(($count / $answered) * 100) : 0;

                return [
                    'id' => $opt->id,
                    'text' => $opt->text,
                    'count' => $count,
                    'percent' => $percent,
                ];
            })
            ->all();
    }

    /**
     * @return array{average: ?float, median: int|float|null, distribution: array<string, int>}
     */
    private function calculateScaleMetrics(array $countsByValue, int $scaleMax): array
    {
        $distribution = [];
        $totalCount = 0;
        $totalSum = 0;

        for ($val = 1; $val <= $scaleMax; $val++) {
            $cnt = (int) ($countsByValue[$val] ?? 0);
            $distribution[(string) $val] = $cnt;
            $totalCount += $cnt;
            $totalSum += $val * $cnt;
        }

        if ($totalCount === 0) {
            return [
                'average' => null,
                'median' => null,
                'distribution' => $distribution,
            ];
        }

        $average = round($totalSum / $totalCount, 2);

        $valueAtPosition = static function (int $pos) use ($countsByValue, $scaleMax): int {
            $acc = 0;
            for ($val = 1; $val <= $scaleMax; $val++) {
                $acc += (int) ($countsByValue[$val] ?? 0);
                if ($acc >= $pos) {
                    return $val;
                }
            }

            return $scaleMax;
        };

        if ($totalCount % 2 === 1) {
            $median = $valueAtPosition(intdiv($totalCount, 2) + 1);
        } else {
            $v1 = $valueAtPosition(intdiv($totalCount, 2));
            $v2 = $valueAtPosition(intdiv($totalCount, 2) + 1);
            $mid = ($v1 + $v2) / 2;
            $median = ($v1 + $v2) % 2 === 0 ? (int) $mid : round($mid, 2);
        }

        return [
            'average' => $average,
            'median' => $median,
            'distribution' => $distribution,
        ];
    }
}
