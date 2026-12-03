<?php

namespace App\Http\Controllers;

use App\Models\FormToken;
use App\Services\PollAccessService;
use App\Services\PollSubmissionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicPollController extends Controller
{
    public function __construct(
        private readonly PollAccessService $accessService,
        private readonly PollSubmissionService $submissionService
    ) {}

    public function show(string $code, Request $request): Response|View
    {
        $check = $this->accessService->evaluate($code, $request);

        if ($check['outcome'] === PollAccessService::OUTCOME_NOT_FOUND) {
            abort(404);
        }

        if (in_array($check['outcome'], [
            PollAccessService::OUTCOME_GONE,
            PollAccessService::OUTCOME_LINK_INVALID,
            PollAccessService::OUTCOME_POLL_UNAVAILABLE,
            PollAccessService::OUTCOME_LIMIT_REACHED,
            PollAccessService::OUTCOME_ALREADY_COMPLETED,
        ], true)) {
            return response()->view('public.poll.status', [
                'message' => $check['message'],
                'poll' => $check['poll'],
            ], $check['status']);
        }

        $link = $check['link'];
        $poll = $check['poll'];

        if ($check['outcome'] === PollAccessService::OUTCOME_PASSWORD_REQUIRED) {
            return response()->view('public.poll.password', [
                'link' => $link,
                'poll' => $poll,
            ]);
        }

        // Учитываем переход не чаще 1 раза в 30 минут для одного браузера
        $visitCookieName = $this->accessService->visitCookieName($link->id);
        $cookiesToAttach = [];
        if ($request->cookie($visitCookieName) !== '1') {
            $link->increment('visits_count');
            $cookiesToAttach[] = Cookie::make(
                $visitCookieName,
                '1',
                (int) config('polls.visit_dedup_minutes', 30)
            );
        }

        $now = CarbonImmutable::now('UTC');
        $formToken = FormToken::create([
            'token' => Str::random(40),
            'short_link_id' => $link->id,
            'issued_at' => $now,
            'created_at' => $now,
        ]);

        $request->session()->put("poll_started_at.{$link->id}", $now->timestamp);

        $response = response()->view('public.poll.show', [
            'link' => $link,
            'poll' => $poll,
            'formToken' => $formToken->token,
        ]);

        foreach ($cookiesToAttach as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }

    public function unlock(string $code, Request $request): Response|RedirectResponse
    {
        $check = $this->accessService->evaluate($code, $request);

        if ($check['outcome'] === PollAccessService::OUTCOME_NOT_FOUND) {
            abort(404);
        }

        if ($check['outcome'] !== PollAccessService::OUTCOME_PASSWORD_REQUIRED) {
            if ($check['outcome'] === PollAccessService::OUTCOME_OK) {
                return redirect()->route('public.poll.show', ['code' => $code]);
            }

            return response()->view('public.poll.status', [
                'message' => $check['message'],
                'poll' => $check['poll'],
            ], $check['status']);
        }

        $link = $check['link'];
        $poll = $check['poll'];
        $throttleKey = 'link_password:' . $link->id . '|' . $request->ip();
        $maxAttempts = (int) config('polls.link_password_max_attempts', 5);
        $lockoutSeconds = (int) config('polls.link_password_lockout_seconds', 600);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->view('public.poll.password', [
                'link' => $link,
                'poll' => $poll,
                'passwordError' => "Слишком много неверных попыток. Повторите через {$seconds} сек.",
            ], 429);
        }

        $password = (string) $request->input('password', '');
        if ($password === '' || ! Hash::check($password, (string) $link->password_hash)) {
            RateLimiter::hit($throttleKey, $lockoutSeconds);

            if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($throttleKey);

                return response()->view('public.poll.password', [
                    'link' => $link,
                    'poll' => $poll,
                    'passwordError' => "Слишком много неверных попыток. Ввод пароля заблокирован на {$seconds} сек.",
                ], 429);
            }

            return response()->view('public.poll.password', [
                'link' => $link,
                'poll' => $poll,
                'passwordError' => 'Неверный пароль ссылки.',
            ], 422);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->put($this->accessService->unlockedSessionKey($link->id), true);

        return redirect()->route('public.poll.show', ['code' => $code]);
    }

    public function submit(string $code, Request $request): Response|RedirectResponse
    {
        $rateKey = 'public_poll_submit:' . $request->ip();
        $maxSubmissions = (int) config('polls.public_submit_rate_limit', 10);

        if (RateLimiter::tooManyAttempts($rateKey, $maxSubmissions)) {
            return response()->view('public.poll.status', [
                'message' => 'Слишком много отправок. Попробуйте позже.',
                'poll' => null,
            ], 429);
        }
        RateLimiter::hit($rateKey, 60);

        $check = $this->accessService->evaluate($code, $request);

        if ($check['outcome'] === PollAccessService::OUTCOME_NOT_FOUND) {
            abort(404);
        }

        if ($check['outcome'] === PollAccessService::OUTCOME_PASSWORD_REQUIRED) {
            return response()->view('public.poll.status', [
                'message' => 'Для прохождения опроса необходимо ввести пароль ссылки.',
                'poll' => $check['poll'],
            ], 403);
        }

        if ($check['outcome'] !== PollAccessService::OUTCOME_OK) {
            return response()->view('public.poll.status', [
                'message' => $check['message'],
                'poll' => $check['poll'],
            ], $check['status']);
        }

        $link = $check['link'];
        $poll = $check['poll'];

        $normalizedAnswers = $this->submissionService->validateAnswers($poll, $request->input('answers', []));

        $formToken = $request->filled('form_token') ? $request->string('form_token')->toString() : null;
        $sessionStarted = $request->session()->get("poll_started_at.{$link->id}");

        $result = $this->submissionService->submit(
            $link,
            $poll,
            $normalizedAnswers,
            $formToken,
            is_numeric($sessionStarted) ? (int) $sessionStarted : null,
            (string) $request->ip(),
            $request->userAgent()
        );

        if ($result['status'] === 'limit_reached') {
            return response()->view('public.poll.status', [
                'message' => 'Лимит прохождений исчерпан',
                'poll' => $poll,
            ], 403);
        }

        if ($result['status'] === 'link_invalid') {
            return response()->view('public.poll.status', [
                'message' => 'Ссылка недействительна',
                'poll' => $poll,
            ], 403);
        }

        if ($result['status'] === 'gone') {
            return response()->view('public.poll.status', [
                'message' => 'Опрос больше не доступен',
                'poll' => $poll,
            ], 410);
        }

        if ($result['status'] === 'invalid_token') {
            return redirect()
                ->route('public.poll.show', ['code' => $code])
                ->withErrors(['form_token' => 'Некорректный токен формы. Повторите отправку.']);
        }

        $doneCookie = Cookie::make(
            $this->accessService->completedCookieName($link->id),
            '1',
            60 * 24 * 365
        );

        return redirect()
            ->route('public.poll.thanks', ['code' => $code])
            ->withCookie($doneCookie);
    }

    public function thanks(string $code): View
    {
        return view('public.poll.thanks', ['code' => $code]);
    }
}
