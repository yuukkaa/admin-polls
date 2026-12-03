<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FormToken;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortLinkService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ShortLinkAndPublicPollTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'title' => 'Образование',
            'normalized_title' => 'образование',
        ]);
    }

    private function createPublishedPollWithQuestions(): array
    {
        $poll = Poll::create([
            'title' => 'Опрос студентов',
            'description' => 'Описание опроса',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);

        $qSingle = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Выберите курс',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $qSingle->id, 'text' => '1 курс', 'normalized_text' => '1 курс', 'sort_order' => 1]);
        $opt2 = QuestionOption::create(['question_id' => $qSingle->id, 'text' => '2 курс', 'normalized_text' => '2 курс', 'sort_order' => 2]);

        $qMultiple = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_MULTIPLE,
            'text' => 'Любимые предметы',
            'is_required' => true,
            'sort_order' => 2,
            'min_choices' => 1,
            'max_choices' => 2,
        ]);
        $mOpt1 = QuestionOption::create(['question_id' => $qMultiple->id, 'text' => 'PHP', 'normalized_text' => 'php', 'sort_order' => 1]);
        $mOpt2 = QuestionOption::create(['question_id' => $qMultiple->id, 'text' => 'SQL', 'normalized_text' => 'sql', 'sort_order' => 2]);
        $mOpt3 = QuestionOption::create(['question_id' => $qMultiple->id, 'text' => 'Git', 'normalized_text' => 'git', 'sort_order' => 3]);

        $qScale = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SCALE,
            'text' => 'Оценка',
            'is_required' => true,
            'sort_order' => 3,
            'scale_max' => 5,
        ]);

        $qText = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_TEXT,
            'text' => 'Комментарий',
            'is_required' => false,
            'sort_order' => 4,
        ]);

        return compact('poll', 'qSingle', 'opt1', 'opt2', 'qMultiple', 'mOpt1', 'mOpt2', 'mOpt3', 'qScale', 'qText');
    }

    public function test_variant_2_short_link_code_format_and_deleted_code_is_not_reused(): void
    {
        $poll = Poll::create([
            'title' => 'Опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);

        $service = app(ShortLinkService::class);
        $codes = [];
        for ($i = 0; $i < 20; $i++) {
            $link = $service->create($poll, ['name' => "Link {$i}"]);
            $this->assertSame(7, strlen($link->code));
            $this->assertMatchesRegularExpression('/^[23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz]{7}$/', $link->code);
            $this->assertDoesNotMatchRegularExpression('/[0Oo1lI]/', $link->code);
            $codes[] = $link->code;
        }
        $this->assertCount(20, array_unique($codes));

        // Удалённый код существует в таблице и не выдаётся повторно
        $firstLink = ShortLink::query()->where('code', $codes[0])->first();
        $service->delete($firstLink);
        $this->assertSoftDeleted('short_links', ['id' => $firstLink->id]);
        $this->assertTrue(ShortLink::withTrashed()->where('code', $codes[0])->exists());
    }

    public function test_section_5_access_table_statuses_and_strict_check_order(): void
    {
        $data = $this->createPublishedPollWithQuestions();
        /** @var Poll $poll */
        $poll = $data['poll'];

        // 1. Код не существует -> 404
        $this->get('/NoSuch7')->assertStatus(404);

        // 1b. Опрос — черновик -> 404 (даже если ссылка деактивирована)
        $draftPoll = Poll::create([
            'title' => 'Черновик',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_DRAFT,
        ]);
        $draftLink = ShortLink::create([
            'poll_id' => $draftPoll->id,
            'code' => 'DrfLnk2',
            'name' => 'Draft',
            'is_active' => false,
        ]);
        $this->get("/{$draftLink->code}")->assertStatus(404);

        // 2. Ссылка удалена (приоритет над деактивацией и закрытием) -> 410
        $deletedLink = ShortLink::create([
            'poll_id' => $poll->id,
            'code' => 'DelLnk2',
            'name' => 'Deleted',
            'is_active' => false,
        ]);
        $deletedLink->delete();
        $this->get('/DelLnk2')->assertStatus(410)->assertSee('Опрос больше не доступен');

        // 3. Ссылка деактивирована или истёк срок -> 403 «Ссылка недействительна»
        $inactiveLink = ShortLink::create([
            'poll_id' => $poll->id,
            'code' => 'Inactv2',
            'name' => 'Inactive',
            'is_active' => false,
        ]);
        $this->get('/Inactv2')->assertStatus(403)->assertSee('Ссылка недействительна');

        $expiredLink = ShortLink::create([
            'poll_id' => $poll->id,
            'code' => 'Exprd23',
            'name' => 'Expired',
            'is_active' => true,
            'expires_at' => CarbonImmutable::now('UTC')->subMinute(),
        ]);
        $this->get('/Exprd23')->assertStatus(403)->assertSee('Ссылка недействительна');

        // 4. Опрос закрыт или вне периода -> 403 «Опрос не проводится»
        $activeLink = ShortLink::create([
            'poll_id' => $poll->id,
            'code' => 'Valid23',
            'name' => 'Active',
            'is_active' => true,
            'max_responses' => 1,
            'completions_count' => 1,
        ]);

        // Проверка порядка: закрытый опрос проверяется ДО исчерпанного лимита
        $poll->update(['status' => Poll::STATUS_CLOSED]);
        $this->get('/Valid23')->assertStatus(403)->assertSee('Опрос не проводится');

        // Период ещё не начался -> дата и время начала в Europe/Moscow
        $poll->update([
            'status' => Poll::STATUS_PUBLISHED,
            'starts_at' => CarbonImmutable::create(2027, 5, 10, 9, 0, 0, 'UTC'), // 12:00 МСК
        ]);
        $this->get('/Valid23')
            ->assertStatus(403)
            ->assertSee('Опрос не проводится')
            ->assertSee('10.05.2027 12:00');

        // 5. Лимит прохождений исчерпан -> 403 «Лимит прохождений исчерпан»
        $poll->update(['starts_at' => null]);
        $this->get('/Valid23')->assertStatus(403)->assertSee('Лимит прохождений исчерпан');

        // 6 и 7. Успешный доступ -> 200
        $activeLink->update(['completions_count' => 0]);
        $this->get('/Valid23')->assertOk()->assertSee($poll->title);
    }

    public function test_foreign_option_and_unknown_question_fail_validation_without_500(): void
    {
        $data = $this->createPublishedPollWithQuestions();
        $link = ShortLink::create(['poll_id' => $data['poll']->id, 'code' => 'ValChk2', 'name' => 'Main']);

        // Другой опрос с другим вариантом
        $otherPoll = Poll::create([
            'title' => 'Другой опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $otherQ = Question::create([
            'poll_id' => $otherPoll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Чужой вопрос',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $foreignOpt = QuestionOption::create(['question_id' => $otherQ->id, 'text' => 'Чужой', 'normalized_text' => 'чужой', 'sort_order' => 1]);

        $response = $this->from('/ValChk2')->post('/ValChk2', [
            'answers' => [
                $data['qSingle']->id => $foreignOpt->id, // вариант из чужого опроса
                $data['qMultiple']->id => [$data['mOpt1']->id, $data['mOpt2']->id],
                $data['qScale']->id => 4,
                999999 => 'несуществующий вопрос',
            ],
        ]);

        $response->assertRedirect('/ValChk2');
        $response->assertSessionHasErrors([
            "answers.{$data['qSingle']->id}",
            'answers.999999',
        ]);
        $this->assertSame(0, PollResponse::query()->count());
    }

    public function test_limit_atomicity_one_time_form_token_prg_and_browser_cookie_prevention(): void
    {
        $data = $this->createPublishedPollWithQuestions();
        $link = ShortLink::create([
            'poll_id' => $data['poll']->id,
            'code' => 'LimLnk2',
            'name' => 'Limited',
            'max_responses' => 1,
        ]);

        // Получаем форму и form_token
        $getResp = $this->get('/LimLnk2');
        $getResp->assertOk();
        $formToken = FormToken::query()->where('short_link_id', $link->id)->first();
        $this->assertNotNull($formToken);

        // Первый валидный сабмит -> PRG redirect на thanks + cookie
        $payload = [
            'form_token' => $formToken->token,
            'answers' => [
                $data['qSingle']->id => $data['opt1']->id,
                $data['qMultiple']->id => [$data['mOpt1']->id],
                $data['qScale']->id => 5,
                $data['qText']->id => 'Отлично!',
            ],
        ];

        $submitResp = $this->post('/LimLnk2', $payload);
        $submitResp->assertRedirect('/LimLnk2/thanks');
        $submitResp->assertCookie('poll_done_'.$link->id);

        $this->assertSame(1, PollResponse::query()->count());
        $this->assertSame(1, $link->fresh()->completions_count);

        // Повторная отправка тем же браузером (с cookie) при лимите 1 -> срабатывает строка 5 таблицы (403 лимит исчерпан),
        // а если лимит увеличить до 2 — срабатывает строка 6 (200 «Вы уже прошли этот опрос»)
        $this->withCookie('poll_done_'.$link->id, '1')
            ->get('/LimLnk2')
            ->assertStatus(403)
            ->assertSee('Лимит прохождений исчерпан');

        $link->update(['max_responses' => 2]);
        $this->withCookie('poll_done_'.$link->id, '1')
            ->get('/LimLnk2')
            ->assertOk()
            ->assertSee('Вы уже прошли этот опрос');

        // Если другой браузер (без cookie) пытается отправить форму при исчерпанном лимите -> 403
        $link->update(['max_responses' => 1]);
        $this->flushSession();
        $secondBrowser = $this->withCookies([])->post('/LimLnk2', [
            'answers' => [
                $data['qSingle']->id => $data['opt2']->id,
                $data['qMultiple']->id => [$data['mOpt2']->id],
                $data['qScale']->id => 3,
            ],
        ]);
        $secondBrowser->assertStatus(403)->assertSee('Лимит прохождений исчерпан');
        $this->assertSame(1, PollResponse::query()->count());
    }

    public function test_double_submit_with_same_form_token_does_not_create_duplicate_response(): void
    {
        $data = $this->createPublishedPollWithQuestions();
        $link = ShortLink::create([
            'poll_id' => $data['poll']->id,
            'code' => 'TokLnk2',
            'name' => 'Token Test',
        ]);

        $this->get('/TokLnk2')->assertOk();
        $token = FormToken::query()->where('short_link_id', $link->id)->value('token');

        $payload = [
            'form_token' => $token,
            'answers' => [
                $data['qSingle']->id => $data['opt1']->id,
                $data['qMultiple']->id => [$data['mOpt1']->id],
                $data['qScale']->id => 4,
            ],
        ];

        // Первая отправка
        $this->post('/TokLnk2', $payload)->assertRedirect('/TokLnk2/thanks');
        // Повторная отправка того же form_token без cookie (симуляция гонки двойного клика)
        $this->withCookies([])->post('/TokLnk2', $payload)->assertRedirect('/TokLnk2/thanks');

        $this->assertSame(1, PollResponse::query()->count());
    }

    public function test_suspicious_duration_and_ip_rate_limit_429(): void
    {
        $data = $this->createPublishedPollWithQuestions(); // 4 вопроса -> порог 4 * 3 = 12 сек
        $link = ShortLink::create(['poll_id' => $data['poll']->id, 'code' => 'DurLnk2', 'name' => 'Duration']);

        RateLimiter::clear('public_poll_submit:127.0.0.1');

        // Быстрое прохождение (2 сек < 12 сек) -> подозрительное
        $this->get('/DurLnk2')->assertOk();
        $tokenFast = FormToken::query()->where('short_link_id', $link->id)->latest('issued_at')->first();
        $this->travel(2)->seconds();
        $this->post('/DurLnk2', [
            'form_token' => $tokenFast->token,
            'answers' => [
                $data['qSingle']->id => $data['opt1']->id,
                $data['qMultiple']->id => [$data['mOpt1']->id],
                $data['qScale']->id => 4,
            ],
        ])->assertRedirect('/DurLnk2/thanks');

        $firstResp = PollResponse::query()->first();
        $this->assertTrue($firstResp->is_suspicious);

        // Нормальное прохождение (15 сек >= 12 сек) -> не подозрительное
        $this->withCookies([])->get('/DurLnk2')->assertOk();
        $tokenNormal = FormToken::query()->where('short_link_id', $link->id)->whereNull('used_at')->first();
        $this->travel(15)->seconds();
        $this->withCookies([])->post('/DurLnk2', [
            'form_token' => $tokenNormal->token,
            'answers' => [
                $data['qSingle']->id => $data['opt2']->id,
                $data['qMultiple']->id => [$data['mOpt2']->id],
                $data['qScale']->id => 5,
            ],
        ])->assertRedirect('/DurLnk2/thanks');

        $secondResp = PollResponse::query()->orderByDesc('id')->first();
        $this->assertFalse($secondResp->is_suspicious);

        // Проверка лимита 10 отправок в минуту (2 уже сделано, делаем ещё 8, 11-я -> 429)
        $this->travelBack();
        RateLimiter::clear('public_poll_submit:127.0.0.1');

        for ($i = 0; $i < 10; $i++) {
            $this->withCookies([])->post('/DurLnk2', [
                'answers' => [
                    $data['qSingle']->id => $data['opt1']->id,
                    $data['qMultiple']->id => [$data['mOpt1']->id],
                    $data['qScale']->id => 5,
                ],
            ])->assertRedirect('/DurLnk2/thanks');
        }

        $this->withCookies([])->post('/DurLnk2', [
            'answers' => [
                $data['qSingle']->id => $data['opt1']->id,
                $data['qMultiple']->id => [$data['mOpt1']->id],
                $data['qScale']->id => 5,
            ],
        ])->assertStatus(429);
    }

    public function test_variant_2_password_protected_short_link_and_lockout(): void
    {
        $data = $this->createPublishedPollWithQuestions();
        $admin = User::create([
            'name' => 'Admin',
            'login' => 'admin',
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('toor'),
        ]);

        $this->actingAs($admin);
        $this->post("/admin/polls/{$data['poll']->id}/links", [
            'name' => 'Приватная ссылка',
            'password' => 'secret-2026',
        ])->assertRedirect();

        $link = ShortLink::query()->where('poll_id', $data['poll']->id)->first();
        $this->assertTrue($link->hasPassword());
        $this->assertNotSame('secret-2026', $link->password_hash);

        auth()->logout();
        RateLimiter::clear("link_password:{$link->id}|127.0.0.1");

        // Без пароля форма опроса не показывается, а прямой POST -> 403
        $this->get("/{$link->code}")
            ->assertOk()
            ->assertSee('защищена паролем')
            ->assertDontSee('Завершить опрос');

        $this->post("/{$link->code}", [
            'answers' => [
                $data['qSingle']->id => $data['opt1']->id,
                $data['qMultiple']->id => [$data['mOpt1']->id],
                $data['qScale']->id => 5,
            ],
        ])->assertStatus(403);

        // 5 неверных попыток блокируют ввод на 10 минут (429)
        for ($i = 0; $i < 4; $i++) {
            $this->post("/{$link->code}/unlock", ['password' => 'wrong'])->assertStatus(422);
        }
        $this->post("/{$link->code}/unlock", ['password' => 'wrong'])->assertStatus(429);

        // Даже верный пароль во время блокировки не принимается
        $this->post("/{$link->code}/unlock", ['password' => 'secret-2026'])->assertStatus(429);

        // После 10 минут пароль принимается и открывается форма опроса
        $this->travel(601)->seconds();
        $this->post("/{$link->code}/unlock", ['password' => 'secret-2026'])
            ->assertRedirect("/{$link->code}");

        $this->get("/{$link->code}")
            ->assertOk()
            ->assertSee('Завершить опрос');
    }
}
