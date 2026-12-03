<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\PollStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResponsesStatsAndExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Администратор',
            'login' => 'admin',
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('toor'),
        ]);
        $this->category = Category::create(['title' => 'Образование', 'normalized_title' => 'образование']);
    }

    public function test_largest_remainder_method_scale_metrics_and_option_text_snapshots(): void
    {
        $poll = Poll::create([
            'title' => 'Опрос для статистики',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);

        $qSingle = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Старый текст вопроса',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $qSingle->id, 'text' => 'Вариант А', 'normalized_text' => 'вариант а', 'sort_order' => 1]);
        $opt2 = QuestionOption::create(['question_id' => $qSingle->id, 'text' => 'Вариант Б', 'normalized_text' => 'вариант б', 'sort_order' => 2]);
        $opt3 = QuestionOption::create(['question_id' => $qSingle->id, 'text' => 'Вариант В', 'normalized_text' => 'вариант в', 'sort_order' => 3]);

        $qScale = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SCALE,
            'text' => 'Шкала',
            'is_required' => false,
            'sort_order' => 2,
            'scale_max' => 5,
        ]);

        $link = ShortLink::create(['poll_id' => $poll->id, 'code' => 'StatLk2', 'name' => 'Telegram']);

        // 3 прохождения по 1 голосу за каждый вариант -> метод наибольшего остатка должен дать 34 / 33 / 33
        $scaleVals = [2, 4, 5];
        foreach ([$opt1, $opt2, $opt3] as $idx => $opt) {
            $resp = PollResponse::create([
                'poll_id' => $poll->id,
                'short_link_id' => $link->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'TestBrowser',
                'submitted_at' => CarbonImmutable::now('UTC'),
                'duration_seconds' => 25,
            ]);
            ResponseAnswer::create([
                'response_id' => $resp->id,
                'question_id' => $qSingle->id,
                'question_option_id' => $opt->id,
                'question_text_snapshot' => $qSingle->text,
                'option_text_snapshot' => $opt->text,
            ]);
            ResponseAnswer::create([
                'response_id' => $resp->id,
                'question_id' => $qScale->id,
                'question_text_snapshot' => $qScale->text,
                'scale_value' => $scaleVals[$idx],
            ]);
        }

        // Меняем текст вопроса и первого варианта в админке
        $this->actingAs($this->admin);
        $this->put("/admin/polls/{$poll->id}", [
            'title' => 'Опрос для статистики',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'questions' => [
                [
                    'id' => $qSingle->id,
                    'type' => 'single',
                    'text' => 'Новый текст вопроса',
                    'is_required' => '1',
                    'sort_order' => 1,
                    'options' => [
                        ['id' => $opt1->id, 'text' => 'Новый Вариант А'],
                        ['id' => $opt2->id, 'text' => 'Вариант Б'],
                        ['id' => $opt3->id, 'text' => 'Вариант В'],
                    ],
                ],
                [
                    'id' => $qScale->id,
                    'type' => 'scale',
                    'text' => 'Шкала',
                    'is_required' => '0',
                    'sort_order' => 2,
                    'scale_max' => 5,
                ],
            ],
        ])->assertRedirect();

        // В просмотре ответов и CSV отображаются старые снимки текстов!
        $this->get("/admin/polls/{$poll->id}/responses")
            ->assertOk()
            ->assertSee('Старый текст вопроса')
            ->assertSee('Вариант А');

        $csvResponse = $this->get("/admin/polls/{$poll->id}/responses/export");
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString(';', $csvContent);
        $this->assertStringContainsString('Вариант А', $csvContent);

        // В статистике отображаются актуальные тексты и проценты 34 / 33 / 33
        $stats = app(PollStatsService::class)->buildStats($poll->fresh());
        $this->assertSame('Новый текст вопроса', $stats['questions'][0]['text']);
        $this->assertSame('Новый Вариант А', $stats['questions'][0]['options'][0]['text']);
        $this->assertSame(34, $stats['questions'][0]['options'][0]['percent']);
        $this->assertSame(33, $stats['questions'][0]['options'][1]['percent']);
        $this->assertSame(33, $stats['questions'][0]['options'][2]['percent']);
        $this->assertSame(100, array_sum(array_column($stats['questions'][0]['options'], 'percent')));

        // Шкала: (2+4+5)/3 = 3.67, медиана = 4
        $this->assertSame(3.67, $stats['questions'][1]['average']);
        $this->assertSame(4, $stats['questions'][1]['median']);

        // Исключаем одно прохождение — оно остаётся в списке ответов, но не учитывается в статистике
        $firstResp = PollResponse::query()->first();
        $this->post("/admin/responses/{$firstResp->id}/toggle-exclude")->assertRedirect();
        $this->assertTrue($firstResp->fresh()->is_excluded);

        $statsAfterExclude = app(PollStatsService::class)->buildStats($poll->fresh());
        $this->assertSame(2, $statsAfterExclude['poll']['responses_count']);
    }

    public function test_stats_sql_query_count_is_constant_independent_of_questions_count(): void
    {
        $poll2 = Poll::create([
            'title' => '2 вопроса',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $poll20 = Poll::create([
            'title' => '20 вопросов',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);

        for ($i = 1; $i <= 2; $i++) {
            $q = Question::create(['poll_id' => $poll2->id, 'type' => 'single', 'text' => "Q{$i}", 'is_required' => true, 'sort_order' => $i]);
            QuestionOption::create(['question_id' => $q->id, 'text' => 'A', 'normalized_text' => 'a', 'sort_order' => 1]);
            QuestionOption::create(['question_id' => $q->id, 'text' => 'B', 'normalized_text' => 'b', 'sort_order' => 2]);
        }

        for ($i = 1; $i <= 20; $i++) {
            $q = Question::create(['poll_id' => $poll20->id, 'type' => 'single', 'text' => "Q{$i}", 'is_required' => true, 'sort_order' => $i]);
            QuestionOption::create(['question_id' => $q->id, 'text' => 'A', 'normalized_text' => 'a', 'sort_order' => 1]);
            QuestionOption::create(['question_id' => $q->id, 'text' => 'B', 'normalized_text' => 'b', 'sort_order' => 2]);
        }

        $statsService = app(PollStatsService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $statsService->buildStats($poll2);
        $count2 = count(DB::getQueryLog());

        DB::flushQueryLog();
        $statsService->buildStats($poll20);
        $count20 = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($count2, $count20);
        $this->assertLessThanOrEqual(8, $count20);
    }

    public function test_fake_responses_command_and_csv_export_filters(): void
    {
        $poll = Poll::create([
            'title' => 'Командный опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $q = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_MULTIPLE,
            'text' => 'Выбор',
            'is_required' => true,
            'sort_order' => 1,
            'min_choices' => 2,
            'max_choices' => 2,
        ]);
        QuestionOption::create(['question_id' => $q->id, 'text' => 'Раз', 'normalized_text' => 'раз', 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'text' => 'Два', 'normalized_text' => 'два', 'sort_order' => 2]);

        $this->artisan("polls:fake-responses {$poll->id} 15")->assertSuccessful();
        $this->assertSame(15, PollResponse::query()->where('poll_id', $poll->id)->count());

        $this->actingAs($this->admin);
        $csv = $this->get("/admin/polls/{$poll->id}/responses/export")->streamedContent();
        $this->assertStringContainsString(' | ', $csv);
    }
}
