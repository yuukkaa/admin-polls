<?php

use App\Http\Controllers\Api\PollStatsApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.token')->group(function (): void {
    Route::get('/polls/{poll}/stats', [PollStatsApiController::class, 'show'])
        ->whereNumber('poll')
        ->name('api.polls.stats');
});
