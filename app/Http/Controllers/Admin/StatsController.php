<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\PollStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatsController extends Controller
{
    public function __construct(
        private readonly PollStatsService $statsService
    ) {}

    public function show(Request $request, int $pollId): View
    {
        $poll = Poll::withTrashed()->findOrFail($pollId);
        $this->authorize('view', $poll);

        $shortLinks = $poll->shortLinks()->withTrashed()->get();

        $stats = $this->statsService->buildStats(
            $poll,
            $request->filled('short_link_id') ? (int) $request->input('short_link_id') : null,
            $request->filled('date_from') ? $request->string('date_from')->toString() : null,
            $request->filled('date_to') ? $request->string('date_to')->toString() : null,
        );

        return view('admin.stats.show', compact('poll', 'shortLinks', 'stats'));
    }
}
