<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ApiToken::class);

        $tokens = ApiToken::query()
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.tokens.index', compact('tokens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ApiToken::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Введите название токена.',
            'name.max' => 'Название токена не должно превышать 100 символов.',
        ]);

        $plainToken = 'ap_' . Str::random(48);

        ApiToken::create([
            'user_id' => $request->user()->id,
            'name' => trim($validated['name']),
            'token_hash' => hash('sha256', $plainToken),
        ]);

        return redirect()
            ->route('admin.tokens.index')
            ->with('generated_token', $plainToken);
    }

    public function revoke(ApiToken $token): RedirectResponse
    {
        $this->authorize('revoke', $token);

        if (! $token->isRevoked()) {
            $token->update(['revoked_at' => CarbonImmutable::now('UTC')]);
        }

        return redirect()
            ->route('admin.tokens.index')
            ->with('success', 'API-токен отозван.');
    }
}
