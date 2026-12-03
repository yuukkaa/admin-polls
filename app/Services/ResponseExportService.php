<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseExportService
{
    public function applyFilters(EloquentBuilder|QueryBuilder $query, int $pollId, Request $request, string $tableAlias = 'responses'): void
    {
        $prefix = $tableAlias !== '' ? $tableAlias . '.' : '';

        $query->where($prefix . 'poll_id', $pollId);

        if ($request->filled('short_link_id')) {
            $query->where($prefix . 'short_link_id', (int) $request->input('short_link_id'));
        }

        if ($request->filled('date_from')) {
            $fromUtc = DateTimeHelper::dateStartToUtc($request->string('date_from')->toString());
            if ($fromUtc !== null) {
                $query->where($prefix . 'submitted_at', '>=', $fromUtc->format('Y-m-d H:i:s'));
            }
        }

        if ($request->filled('date_to')) {
            $toUtc = DateTimeHelper::dateEndToUtc($request->string('date_to')->toString());
            if ($toUtc !== null) {
                $query->where($prefix . 'submitted_at', '<=', $toUtc->format('Y-m-d H:i:s'));
            }
        }

        if ($request->boolean('suspicious')) {
            $query->where($prefix . 'is_suspicious', true);
        }
    }

    public function streamCsv(Poll $poll, Request $request): StreamedResponse
    {
        $questions = $poll->questions()->orderBy('sort_order')->get(['id', 'type', 'text']);
        $filename = 'poll-' . $poll->id . '-responses.csv';

        return response()->streamDownload(function () use ($poll, $request, $questions): void {
            DB::connection()->disableQueryLog();

            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM для корректного открытия в Excel
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = [
                'ID',
                'Дата прохождения (МСК)',
                'Короткая ссылка',
                'IP',
                'User-Agent',
                'Длительность',
                'Подозрительное',
                'Исключено',
            ];

            foreach ($questions as $question) {
                $headers[] = $question->text;
            }

            fputcsv($handle, $headers, ';');

            $baseQuery = DB::table('responses')
                ->leftJoin('short_links', 'short_links.id', '=', 'responses.short_link_id')
                ->select([
                    'responses.id',
                    'responses.submitted_at',
                    'responses.ip_address',
                    'responses.user_agent',
                    'responses.duration_seconds',
                    'responses.is_suspicious',
                    'responses.is_excluded',
                    'short_links.name as link_name',
                    'short_links.code as link_code',
                    'short_links.deleted_at as link_deleted_at',
                ]);

            $this->applyFilters($baseQuery, $poll->id, $request, 'responses');

            $timezone = DateTimeHelper::timezone();

            $baseQuery->orderBy('responses.id')->chunkById(500, function ($rows) use ($handle, $questions, $timezone): void {
                $responseIds = $rows->pluck('id')->all();
                if ($responseIds === []) {
                    return;
                }

                $answers = DB::table('response_answers')
                    ->whereIn('response_id', $responseIds)
                    ->orderBy('id')
                    ->get([
                        'response_id',
                        'question_id',
                        'option_text_snapshot',
                        'scale_value',
                        'text_value',
                    ]);

                $grouped = [];
                foreach ($answers as $ans) {
                    $grouped[$ans->response_id][$ans->question_id][] = $ans;
                }

                foreach ($rows as $row) {
                    $submittedMsk = CarbonImmutable::parse($row->submitted_at, 'UTC')
                        ->setTimezone($timezone)
                        ->format('d.m.Y H:i:s');

                    $linkLabel = $row->link_code
                        ? ($row->link_name . ' (' . $row->link_code . ')' . ($row->link_deleted_at ? ' [удалена]' : ''))
                        : '—';

                    $csvRow = [
                        $row->id,
                        $submittedMsk,
                        $linkLabel,
                        $row->ip_address,
                        $row->user_agent ?? '',
                        DateTimeHelper::formatDuration((int) $row->duration_seconds),
                        $row->is_suspicious ? 'Да' : 'Нет',
                        $row->is_excluded ? 'Да' : 'Нет',
                    ];

                    foreach ($questions as $question) {
                        $qAnswers = $grouped[$row->id][$question->id] ?? [];
                        if ($qAnswers === []) {
                            $csvRow[] = '';
                            continue;
                        }

                        if ($question->type === 'single' || $question->type === 'multiple') {
                            $texts = array_map(
                                static fn ($a) => (string) ($a->option_text_snapshot ?? ''),
                                $qAnswers
                            );
                            $csvRow[] = implode(' | ', $texts);
                        } elseif ($question->type === 'scale') {
                            $csvRow[] = (string) ($qAnswers[0]->scale_value ?? '');
                        } else {
                            $csvRow[] = (string) ($qAnswers[0]->text_value ?? '');
                        }
                    }

                    fputcsv($handle, $csvRow, ';');
                }

                unset($answers, $grouped);
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            }, 'responses.id', 'id');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
