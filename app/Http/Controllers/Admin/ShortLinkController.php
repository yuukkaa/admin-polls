<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ShortLinkController extends Controller
{
    public function __construct(
        private readonly ShortLinkService $shortLinkService
    ) {}

    public function index(Poll $poll): View
    {
        $this->authorize('viewAny', ShortLink::class);

        $links = $poll->shortLinks()->get();

        return view('admin.links.index', compact('poll', 'links'));
    }

    public function store(StoreShortLinkRequest $request, Poll $poll): RedirectResponse
    {
        $this->authorize('create', ShortLink::class);

        try {
            $link = $this->shortLinkService->create($poll, $request->validated());
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.polls.links.index', $poll)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.polls.links.index', $poll)
            ->with('generated_link', url('/' . $link->code));
    }

    public function toggle(ShortLink $link): RedirectResponse
    {
        $this->authorize('update', $link);

        $this->shortLinkService->toggle($link);

        return redirect()
            ->route('admin.polls.links.index', $link->poll_id)
            ->with('success', $link->is_active ? 'Ссылка активирована.' : 'Ссылка деактивирована.');
    }

    public function destroy(ShortLink $link): RedirectResponse
    {
        $this->authorize('delete', $link);

        $pollId = $link->poll_id;
        $this->shortLinkService->delete($link);

        return redirect()
            ->route('admin.polls.links.index', $pollId)
            ->with('success', 'Короткая ссылка удалена. Полученные ответы сохранены.');
    }
}
