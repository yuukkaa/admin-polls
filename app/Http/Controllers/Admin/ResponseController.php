<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Services\ResponseExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseController extends Controller
{
    public function __construct(
        private readonly ResponseExportService $exportService
    ) {}

    public function index(Request $request, int $pollId): View
    {
        $this->authorize('viewAny', PollResponse::class);

        $poll = Poll::withTrashed()
            ->with(['questions' => fn ($q) => $q->orderBy('sort_order')])
            ->findOrFail($pollId);

        $shortLinks = $poll->shortLinks()->withTrashed()->get();

        $query = PollResponse::query()
            ->with(['shortLink' => fn ($q) => $q->withTrashed(), 'answers'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');

        $this->exportService->applyFilters($query, $poll->id, $request, '');

        $responses = $query->paginate(20)->withQueryString();

        return view('admin.responses.index', compact('poll', 'shortLinks', 'responses'));
    }

    public function toggleExclude(PollResponse $response): RedirectResponse
    {
        $this->authorize('toggleExclude', $response);

        $response->update(['is_excluded' => ! $response->is_excluded]);

        return redirect()
            ->back()
            ->with('success', $response->is_excluded ? 'Прохождение исключено из статистики.' : 'Прохождение возвращено в статистику.');
    }

    public function export(Request $request, int $pollId): StreamedResponse
    {
        $this->authorize('export', PollResponse::class);

        $poll = Poll::withTrashed()->findOrFail($pollId);

        return $this->exportService->streamCsv($poll, $request);
    }
}
