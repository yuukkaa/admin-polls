<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePollRequest;
use App\Http\Requests\Admin\UpdatePollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PollController extends Controller
{
    public function __construct(
        private readonly PollService $pollService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Poll::class);

        $query = Poll::query()
            ->with('category')
            ->withCount(['questions', 'responses']);

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('status') && array_key_exists($request->string('status')->toString(), Poll::STATUS_LABELS)) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $escaped = addcslashes($search, '%_\\');
            $query->where('title', 'like', "%{$escaped}%");
        }

        $sort = $request->string('sort')->toString();
        match ($sort) {
            'created_asc' => $query->orderBy('created_at', 'asc'),
            'responses_desc' => $query->orderBy('responses_count', 'desc')->orderBy('created_at', 'desc'),
            'responses_asc' => $query->orderBy('responses_count', 'asc')->orderBy('created_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        $polls = $query->paginate(10)->withQueryString();
        $categories = Category::query()->orderBy('title')->get();

        return view('admin.polls.index', compact('polls', 'categories'));
    }

    public function trashed(): View
    {
        $this->authorize('viewAny', Poll::class);

        $polls = Poll::onlyTrashed()
            ->with('category')
            ->withCount(['questions', 'responses'])
            ->orderByDesc('deleted_at')
            ->paginate(10);

        return view('admin.polls.trashed', compact('polls'));
    }

    public function create(): View
    {
        $this->authorize('create', Poll::class);

        $categories = Category::query()->orderBy('title')->get();

        return view('admin.polls.create', compact('categories'));
    }

    public function store(StorePollRequest $request): RedirectResponse
    {
        $this->authorize('create', Poll::class);

        $poll = $this->pollService->create($request->validated());

        return redirect()
            ->route('admin.polls.edit', $poll)
            ->with('success', 'Опрос успешно создан.');
    }

    public function edit(Poll $poll): View
    {
        $this->authorize('view', $poll);

        $poll->load(['questions.options', 'category']);
        $hasResponses = $poll->responses()->exists();
        $categories = Category::query()->orderBy('title')->get();
        $readOnly = ! auth()->user()->isAdmin();

        return view('admin.polls.edit', compact('poll', 'categories', 'hasResponses', 'readOnly'));
    }

    public function update(UpdatePollRequest $request, Poll $poll): RedirectResponse
    {
        $this->authorize('update', $poll);

        $this->pollService->update($poll, $request->validated());

        return redirect()
            ->route('admin.polls.edit', $poll)
            ->with('success', 'Опрос успешно обновлён.');
    }

    public function changeStatus(Request $request, Poll $poll): RedirectResponse
    {
        $this->authorize('changeStatus', $poll);

        $targetStatus = $request->string('status')->toString();
        $this->pollService->changeStatus($poll, $targetStatus);

        return redirect()
            ->route('admin.polls.index')
            ->with('success', 'Статус опроса обновлён.');
    }

    public function copy(Poll $poll): RedirectResponse
    {
        $this->authorize('copy', $poll);

        $copy = $this->pollService->copy($poll);

        return redirect()
            ->route('admin.polls.edit', $copy)
            ->with('success', 'Копия опроса создана как черновик.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $this->authorize('delete', $poll);

        $poll->delete();

        return redirect()
            ->route('admin.polls.index')
            ->with('success', 'Опрос удалён.');
    }
}
