<?php

use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\ResponseController;
use App\Http\Controllers\Admin\ShortLinkController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\PublicPollController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.polls.index');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', function () {
        return auth()->check()
            ? redirect()->route('admin.polls.index')
            : redirect()->route('admin.login');
    })->name('home');

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
        Route::get('/polls/trashed', [PollController::class, 'trashed'])->name('polls.trashed');
        Route::get('/polls/create', [PollController::class, 'create'])->name('polls.create');
        Route::post('/polls', [PollController::class, 'store'])->name('polls.store');
        Route::get('/polls/{poll}/edit', [PollController::class, 'edit'])->name('polls.edit');
        Route::put('/polls/{poll}', [PollController::class, 'update'])->name('polls.update');
        Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');
        Route::post('/polls/{poll}/copy', [PollController::class, 'copy'])->name('polls.copy');
        Route::post('/polls/{poll}/status', [PollController::class, 'changeStatus'])->name('polls.status');

        Route::get('/polls/{poll}/links', [ShortLinkController::class, 'index'])->name('polls.links.index');
        Route::post('/polls/{poll}/links', [ShortLinkController::class, 'store'])->name('polls.links.store');
        Route::post('/links/{link}/toggle', [ShortLinkController::class, 'toggle'])->name('links.toggle');
        Route::delete('/links/{link}', [ShortLinkController::class, 'destroy'])->name('links.destroy');

        Route::get('/polls/{poll}/responses', [ResponseController::class, 'index'])->name('polls.responses.index');
        Route::get('/polls/{poll}/responses/export', [ResponseController::class, 'export'])->name('polls.responses.export');
        Route::post('/responses/{response}/toggle-exclude', [ResponseController::class, 'toggleExclude'])->name('responses.toggle-exclude');
        Route::get('/polls/{poll}/stats', [StatsController::class, 'show'])->name('polls.stats');

        Route::get('/tokens', [ApiTokenController::class, 'index'])->name('tokens.index');
        Route::post('/tokens', [ApiTokenController::class, 'store'])->name('tokens.store');
        Route::post('/tokens/{token}/revoke', [ApiTokenController::class, 'revoke'])->name('tokens.revoke');
    });
});

Route::get('/{code}/thanks', [PublicPollController::class, 'thanks'])
    ->where('code', '(?!admin$|api$|up$)[A-Za-z0-9_-]+')
    ->name('public.poll.thanks');
Route::post('/{code}/unlock', [PublicPollController::class, 'unlock'])
    ->where('code', '(?!admin$|api$|up$)[A-Za-z0-9_-]+')
    ->name('public.poll.unlock');
Route::get('/{code}', [PublicPollController::class, 'show'])
    ->where('code', '(?!admin$|api$|up$)[A-Za-z0-9_-]+')
    ->name('public.poll.show');
Route::post('/{code}', [PublicPollController::class, 'submit'])
    ->where('code', '(?!admin$|api$|up$)[A-Za-z0-9_-]+')
    ->name('public.poll.submit');
