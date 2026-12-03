<?php

namespace App\Console\Commands;

use App\Models\Poll;
use App\Models\Question;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateFakeResponsesCommand extends Command
{
    protected $signature = 'polls:fake-responses {poll : ID опроса} {count : Количество прохождений}';

    protected $description = 'Генерирует корректные случайные прохождения для тестирования и проверки CSV-экспорта';

    public function handle(ShortLinkService $shortLinkService): int
    {
        $pollId = (int) $this->argument('poll');
        $count = (int) $this->argument('count');

        if ($count < 1) {
            $this->error('Количество должно быть >= 1.');

            return self::FAILURE;
        }

        $poll = Poll::withTrashed()->with('questions.options')->find($pollId);
        if (! $poll) {
            $this->error("Опрос с ID {$pollId} не найден.");

            return self::FAILURE;
        }

        if ($poll->questions->isEmpty()) {
            $this->error('В опросе нет вопросов.');

            return self::FAILURE;
        }

        $links = $poll->shortLinks()->get();
        if ($links->isEmpty()) {
            $links = collect([$shortLinkService->create($poll, ['name' => 'Тестовая ссылка'])]);
        }

        $now = CarbonImmutable::now('UTC');
        $threshold = $poll->questions->count() * (int) config('polls.suspicious_seconds_per_question', 3);
        $batchSize = 500;
        $created = 0;

        $sampleTexts = [
            'Всё понравилось, спасибо!',
            'Хотелось бы больше практических примеров.',
            'Отличная организация.',
            'Нужно улучшить расписание.',
            'Замечаний нет.',
        ];

        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Safari/605.1.15',
            'Mozilla/5.0 (X11; Linux x86_64; rv:131.0) Gecko/20100101 Firefox/131.0',
        ];

        $linkCompletionIncrements = [];

        while ($created < $count) {
            $chunk = min($batchSize, $count - $created);

            DB::transaction(function () use (
                $chunk,
                $poll,
                $links,
                $now,
                $threshold,
                $sampleTexts,
                $userAgents,
                &$linkCompletionIncrements
            ): void {
                $responseRows = [];
                $linkCount = $links->count();

                for ($i = 0; $i < $chunk; $i++) {
                    $link = $links[random_int(0, $linkCount - 1)];
                    $duration = random_int(1, max(30, $threshold + 60));
                    $submitted = $now->subSeconds(random_int(0, 86400 * 14));
                    $started = $submitted->subSeconds($duration);

                    $responseRows[] = [
                        'poll_id' => $poll->id,
                        'short_link_id' => $link->id,
                        'ip_address' => '192.168.' . random_int(1, 250) . '.' . random_int(1, 250),
                        'user_agent' => $userAgents[array_rand($userAgents)],
                        'started_at' => $started->format('Y-m-d H:i:s'),
                        'submitted_at' => $submitted->format('Y-m-d H:i:s'),
                        'duration_seconds' => $duration,
                        'is_suspicious' => $duration < $threshold,
                        'is_excluded' => false,
                        'created_at' => $submitted->format('Y-m-d H:i:s'),
                        'updated_at' => $submitted->format('Y-m-d H:i:s'),
                    ];

                    $linkCompletionIncrements[$link->id] = ($linkCompletionIncrements[$link->id] ?? 0) + 1;
                }

                DB::table('responses')->insert($responseRows);

                $firstId = (int) DB::getPdo()->lastInsertId();
                $answerRows = [];

                for ($i = 0; $i < $chunk; $i++) {
                    $responseId = $firstId + $i;
                    $ts = $responseRows[$i]['submitted_at'];

                    foreach ($poll->questions as $question) {
                        if (! $question->is_required && random_int(1, 5) === 1) {
                            continue;
                        }

                        if ($question->type === Question::TYPE_SINGLE) {
                            $options = $question->options;
                            if ($options->isEmpty()) {
                                continue;
                            }
                            $chosen = $options[random_int(0, $options->count() - 1)];
                            $answerRows[] = [
                                'response_id' => $responseId,
                                'question_id' => $question->id,
                                'question_option_id' => $chosen->id,
                                'question_text_snapshot' => $question->text,
                                'option_text_snapshot' => $chosen->text,
                                'scale_value' => null,
                                'text_value' => null,
                                'created_at' => $ts,
                            ];
                        } elseif ($question->type === Question::TYPE_MULTIPLE) {
                            $options = $question->options->values();
                            $optCount = $options->count();
                            if ($optCount === 0) {
                                continue;
                            }
                            $min = max(1, (int) ($question->min_choices ?? 1));
                            $max = min($optCount, (int) ($question->max_choices ?? $optCount));
                            $pickCount = random_int($min, max($min, $max));
                            $indices = range(0, $optCount - 1);
                            shuffle($indices);
                            $picked = array_slice($indices, 0, $pickCount);

                            foreach ($picked as $idx) {
                                $chosen = $options[$idx];
                                $answerRows[] = [
                                    'response_id' => $responseId,
                                    'question_id' => $question->id,
                                    'question_option_id' => $chosen->id,
                                    'question_text_snapshot' => $question->text,
                                    'option_text_snapshot' => $chosen->text,
                                    'scale_value' => null,
                                    'text_value' => null,
                                    'created_at' => $ts,
                                ];
                            }
                        } elseif ($question->type === Question::TYPE_SCALE) {
                            $maxScale = (int) ($question->scale_max ?? 5);
                            $answerRows[] = [
                                'response_id' => $responseId,
                                'question_id' => $question->id,
                                'question_option_id' => null,
                                'question_text_snapshot' => $question->text,
                                'option_text_snapshot' => null,
                                'scale_value' => random_int(1, $maxScale),
                                'text_value' => null,
                                'created_at' => $ts,
                            ];
                        } elseif ($question->type === Question::TYPE_TEXT) {
                            $answerRows[] = [
                                'response_id' => $responseId,
                                'question_id' => $question->id,
                                'question_option_id' => null,
                                'question_text_snapshot' => $question->text,
                                'option_text_snapshot' => null,
                                'scale_value' => null,
                                'text_value' => $sampleTexts[array_rand($sampleTexts)],
                                'created_at' => $ts,
                            ];
                        }
                    }

                    if (count($answerRows) >= 2000) {
                        DB::table('response_answers')->insert($answerRows);
                        $answerRows = [];
                    }
                }

                if ($answerRows !== []) {
                    DB::table('response_answers')->insert($answerRows);
                }
            });

            $created += $chunk;
        }

        foreach ($linkCompletionIncrements as $linkId => $inc) {
            ShortLink::withTrashed()->where('id', $linkId)->incrementEach([
                'completions_count' => $inc,
                'visits_count' => $inc,
            ]);
        }

        $this->info("Успешно сгенерировано прохождений: {$created} для опроса #{$poll->id}.");

        return self::SUCCESS;
    }
}
