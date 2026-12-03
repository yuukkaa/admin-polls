<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use LogicException;
use Tests\TestCase;

class AuditLogAndApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Администратор',
            'login' => 'admin',
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('toor'),
        ]);
    }

    public function test_audit_log_records_only_changed_fields_and_is_immutable(): void
    {
        $this->actingAs($this->admin);

        $category = Category::create(['title' => 'Старое имя', 'normalized_title' => 'старое имя']);
        $this->put("/admin/categories/{$category->id}", ['title' => 'Новое имя'])->assertRedirect();

        $updateLog = AuditLog::query()
            ->where('entity_type', 'Category')
            ->where('entity_id', $category->id)
            ->where('action', 'updated')
            ->first();

        $this->assertNotNull($updateLog);
        $this->assertSame($this->admin->id, $updateLog->user_id);
        $this->assertSame(['title' => 'Старое имя'], $updateLog->old_values);
        $this->assertSame(['title' => 'Новое имя'], $updateLog->new_values);

        // Записи журнала нельзя изменить или удалить
        try {
            $updateLog->update(['action' => 'hacked']);
            $this->fail('Expected LogicException when updating AuditLog');
        } catch (LogicException) {
            // ok
        }

        try {
            $updateLog->delete();
            $this->fail('Expected LogicException when deleting AuditLog');
        } catch (LogicException) {
            // ok
        }

        $this->get('/admin/audit?entity_type=Category')
            ->assertOk()
            ->assertSee('Новое имя');
    }

    public function test_api_stats_requires_valid_non_revoked_token_and_returns_exact_json_structure(): void
    {
        $category = Category::create(['title' => 'IT', 'normalized_title' => 'it']);
        $poll = Poll::create([
            'title' => 'API Опрос',
            'description' => 'Описание',
            'category_id' => $category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $qSingle = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Вопрос single',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $qSingle->id, 'text' => 'Опция 1', 'normalized_text' => 'опция 1', 'sort_order' => 1]);
        $opt2 = QuestionOption::create(['question_id' => $qSingle->id, 'text' => 'Опция 2', 'normalized_text' => 'опция 2', 'sort_order' => 2]);

        $qScale = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SCALE,
            'text' => 'Вопрос scale',
            'is_required' => true,
            'sort_order' => 2,
            'scale_max' => 5,
        ]);

        $link = ShortLink::create(['poll_id' => $poll->id, 'code' => 'ApiLnk2', 'name' => 'API']);

        // 2 учтённых ответа + 1 исключённый ответ
        foreach ([4, 5] as $idx => $scaleVal) {
            $resp = PollResponse::create([
                'poll_id' => $poll->id,
                'short_link_id' => $link->id,
                'ip_address' => '127.0.0.1',
                'submitted_at' => CarbonImmutable::now('UTC'),
                'duration_seconds' => 10,
                'is_excluded' => false,
            ]);
            ResponseAnswer::create([
                'response_id' => $resp->id,
                'question_id' => $qSingle->id,
                'question_option_id' => $idx === 0 ? $opt1->id : $opt2->id,
                'question_text_snapshot' => $qSingle->text,
                'option_text_snapshot' => $idx === 0 ? $opt1->text : $opt2->text,
            ]);
            ResponseAnswer::create([
                'response_id' => $resp->id,
                'question_id' => $qScale->id,
                'question_text_snapshot' => $qScale->text,
                'scale_value' => $scaleVal,
            ]);
        }

        $excluded = PollResponse::create([
            'poll_id' => $poll->id,
            'short_link_id' => $link->id,
            'ip_address' => '127.0.0.1',
            'submitted_at' => CarbonImmutable::now('UTC'),
            'duration_seconds' => 10,
            'is_excluded' => true,
        ]);
        ResponseAnswer::create([
            'response_id' => $excluded->id,
            'question_id' => $qSingle->id,
            'question_option_id' => $opt1->id,
            'question_text_snapshot' => $qSingle->text,
            'option_text_snapshot' => $opt1->text,
        ]);

        // Без токена -> 401
        $this->getJson("/api/polls/{$poll->id}/stats")->assertStatus(401);

        // Выпуск токена через админку (хеш в БД, токен показывается 1 раз)
        $this->actingAs($this->admin);
        $createResp = $this->post('/admin/tokens', ['name' => 'CI Token']);
        $createResp->assertRedirect('/admin/tokens');
        $plainToken = session('generated_token');
        $this->assertNotEmpty($plainToken);

        $tokenModel = ApiToken::query()->first();
        $this->assertNotSame($plainToken, $tokenModel->token_hash);
        $this->assertSame(hash('sha256', $plainToken), $tokenModel->token_hash);

        RateLimiter::clear('api_token:'.$tokenModel->id);

        // Валидный запрос -> 200 и точная структура JSON
        $apiResp = $this->withToken($plainToken)->getJson("/api/polls/{$poll->id}/stats");
        $apiResp->assertOk()
            ->assertJsonStructure([
                'poll' => ['id', 'title', 'status', 'responses_count'],
                'questions' => [
                    [
                        'id',
                        'type',
                        'text',
                        'answered',
                        'options' => [
                            ['id', 'text', 'count', 'percent'],
                        ],
                    ],
                    [
                        'id',
                        'type',
                        'text',
                        'answered',
                        'average',
                        'median',
                        'distribution',
                    ],
                ],
            ])
            ->assertJsonPath('poll.id', $poll->id)
            ->assertJsonPath('poll.title', 'API Опрос')
            ->assertJsonPath('poll.status', 'published')
            ->assertJsonPath('poll.responses_count', 2)
            ->assertJsonPath('questions.0.options.0.percent', 50)
            ->assertJsonPath('questions.1.average', 4.5)
            ->assertJsonPath('questions.1.median', 4.5);

        // Несуществующий или удалённый опрос -> 404
        $this->withToken($plainToken)->getJson('/api/polls/999999/stats')->assertStatus(404);
        $poll->delete();
        $this->withToken($plainToken)->getJson("/api/polls/{$poll->id}/stats")->assertStatus(404);

        // Отзыв токена -> 401
        $this->post("/admin/tokens/{$tokenModel->id}/revoke")->assertRedirect('/admin/tokens');
        $this->withToken($plainToken)->getJson("/api/polls/{$poll->id}/stats")->assertStatus(401);
    }

    public function test_api_rate_limit_60_requests_per_minute(): void
    {
        $category = Category::create(['title' => 'IT', 'normalized_title' => 'it']);
        $poll = Poll::create([
            'title' => 'Rate Limit Опрос',
            'description' => 'Описание',
            'category_id' => $category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);

        $plainToken = 'test-rate-limit-token';
        $token = ApiToken::create([
            'user_id' => $this->admin->id,
            'name' => 'Rate Limit',
            'token_hash' => hash('sha256', $plainToken),
        ]);

        RateLimiter::clear('api_token:'.$token->id);

        for ($i = 0; $i < 60; $i++) {
            $this->withToken($plainToken)->getJson("/api/polls/{$poll->id}/stats")->assertOk();
        }

        $this->withToken($plainToken)->getJson("/api/polls/{$poll->id}/stats")->assertStatus(429);
    }
}
