<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\Question;
use App\Services\PollStatsService;
use Illuminate\Http\JsonResponse;

class PollStatsApiController extends Controller
{
    public function __construct(
        private readonly PollStatsService $statsService
    ) {}

    public function show(int $pollId): JsonResponse
    {
        $poll = Poll::query()->find($pollId);
        if ($poll === null) {
            return response()->json(['message' => 'Poll not found'], 404);
        }

        $stats = $this->statsService->buildStats($poll);

        $questions = array_map(static function (array $q): array {
            $item = [
                'id' => (int) $q['id'],
                'type' => (string) $q['type'],
                'text' => (string) $q['text'],
                'answered' => (int) $q['answered'],
            ];

            if ($q['type'] === Question::TYPE_SINGLE || $q['type'] === Question::TYPE_MULTIPLE) {
                $item['options'] = array_map(static fn (array $opt): array => [
                    'id' => (int) $opt['id'],
                    'text' => (string) $opt['text'],
                    'count' => (int) $opt['count'],
                    'percent' => (int) $opt['percent'],
                ], $q['options'] ?? []);
            } elseif ($q['type'] === Question::TYPE_SCALE) {
                $item['average'] = $q['average'] !== null ? (float) $q['average'] : null;
                $item['median'] = $q['median'];
                $item['distribution'] = (object) ($q['distribution'] ?? []);
            } elseif ($q['type'] === Question::TYPE_TEXT) {
                $item['latest_answers'] = array_map(
                    static fn (array $ans): string => $ans['text'],
                    $q['latest_answers'] ?? []
                );
            }

            return $item;
        }, $stats['questions']);

        return response()->json([
            'poll' => [
                'id' => (int) $stats['poll']['id'],
                'title' => (string) $stats['poll']['title'],
                'status' => (string) $stats['poll']['status'],
                'responses_count' => (int) $stats['poll']['responses_count'],
            ],
            'questions' => $questions,
        ]);
    }
}
