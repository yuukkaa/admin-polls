<?php

namespace App\Providers;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use App\Observers\AuditObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        Category::observe(AuditObserver::class);
        Poll::observe(AuditObserver::class);
        Question::observe(AuditObserver::class);
        QuestionOption::observe(AuditObserver::class);
        ShortLink::observe(AuditObserver::class);
        PollResponse::observe(AuditObserver::class);
        ApiToken::observe(AuditObserver::class);
    }
}
