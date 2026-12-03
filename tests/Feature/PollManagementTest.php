<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\PollService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class PollManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    private Category $otherCategory;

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
        $this->otherCategory = Category::create(['title' => 'Карьера', 'normalized_title' => 'карьера']);
    }

    public function test_poll_creation_creates_draft_with_questions_and_rolls_back_on_error(): void
    {
        $this->actingAs($this->admin);

        // Валидное создание
        $response = $this->post('/admin/polls', [
            'title' => 'Оценка курса',
            'description' => 'Подробное описание опроса',
            'category_id' => $this->category->id,
            'questions' => [
                [
                    'type' => 'single',
                    'text' => 'Ваш уровень?',
                    'is_required' => '1',
                    'sort_order' => 1,
                    'options' => [
                        ['text' => 'Начинающий'],
                        ['text' => 'Продвинутый'],
                    ],
                ],
                [
                    'type' => 'scale',
                    'text' => 'Оцените лекции',
                    'is_required' => '1',
                    'sort_order' => 2,
                    'scale_max' => 10,
                ],
            ],
        ]);

        $poll = Poll::query()->first();
        $this->assertNotNull($poll);
        $this->assertSame(Poll::STATUS_DRAFT, $poll->status);
        $this->assertCount(2, $poll->questions);
        $response->assertRedirect(route('admin.polls.edit', $poll));

        // Откат транзакции при ошибке на любом шаге (например, ошибка БД на втором вопросе)
        Question::creating(function (Question $q): void {
            if ($q->sort_order === 2) {
                throw new RuntimeException('Simulated DB failure on second question');
            }
        });

        try {
            app(PollService::class)->create([
                'title' => 'Откаченный опрос',
                'description' => 'Не должен сохраниться',
                'category_id' => $this->category->id,
                'questions' => [
                    ['type' => 'text', 'text' => 'Вопрос 1', 'is_required' => true, 'sort_order' => 1],
                    ['type' => 'text', 'text' => 'Вопрос 2', 'is_required' => true, 'sort_order' => 2],
                ],
            ]);
            $this->fail('Ожидалось исключение при ошибке сохранения второго вопроса.');
        } catch (RuntimeException) {
            // Ожидаемо
        } finally {
            Question::flushEventListeners();
        }

        $this->assertDatabaseMissing('polls', ['title' => 'Откаченный опрос']);
        $this->assertSame(1, Poll::query()->count());
    }

    public function test_cannot_add_question_or_change_type_in_published_poll_via_direct_request(): void
    {
        $this->actingAs($this->admin);

        $poll = Poll::create([
            'title' => 'Опубликованный опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $q1 = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Вопрос 1',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $q1->id, 'text' => 'Да', 'normalized_text' => 'да', 'sort_order' => 1]);
        $opt2 = QuestionOption::create(['question_id' => $q1->id, 'text' => 'Нет', 'normalized_text' => 'нет', 'sort_order' => 2]);

        // Попытка добавить второй вопрос прямым PUT-запросом -> ошибка валидации 422 / возврат
        $addQuestionResp = $this->putJson("/admin/polls/{$poll->id}", [
            'title' => 'Опубликованный опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'questions' => [
                [
                    'id' => $q1->id,
                    'type' => 'single',
                    'text' => 'Вопрос 1',
                    'is_required' => true,
                    'sort_order' => 1,
                    'options' => [
                        ['id' => $opt1->id, 'text' => 'Да'],
                        ['id' => $opt2->id, 'text' => 'Нет'],
                    ],
                ],
                [
                    'type' => 'text',
                    'text' => 'Лишний вопрос',
                    'is_required' => true,
                    'sort_order' => 2,
                ],
            ],
        ]);
        $addQuestionResp->assertStatus(422);
        $this->assertCount(1, $poll->fresh()->questions);

        // Попытка поменять тип вопроса -> 422
        $changeTypeResp = $this->putJson("/admin/polls/{$poll->id}", [
            'title' => 'Опубликованный опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'questions' => [
                [
                    'id' => $q1->id,
                    'type' => 'text',
                    'text' => 'Вопрос 1',
                    'is_required' => true,
                    'sort_order' => 1,
                ],
            ],
        ]);
        $changeTypeResp->assertStatus(422);

        // Когда ответов нет, можно менять категорию и тексты
        $validNoResp = $this->putJson("/admin/polls/{$poll->id}", [
            'title' => 'Обновлённый опрос',
            'description' => 'Новое описание',
            'category_id' => $this->otherCategory->id,
            'questions' => [
                [
                    'id' => $q1->id,
                    'type' => 'single',
                    'text' => 'Обновлённый вопрос',
                    'is_required' => true,
                    'sort_order' => 1,
                    'options' => [
                        ['id' => $opt1->id, 'text' => 'Ага'],
                        ['id' => $opt2->id, 'text' => 'Неа'],
                    ],
                ],
            ],
        ]);
        $validNoResp->assertRedirect();
        $this->assertSame($this->otherCategory->id, $poll->fresh()->category_id);

        // Добавляем прохождение: теперь менять категорию запрещено (422)
        $link = ShortLink::create(['poll_id' => $poll->id, 'code' => 'TestLnk', 'name' => 'Main']);
        PollResponse::create([
            'poll_id' => $poll->id,
            'short_link_id' => $link->id,
            'ip_address' => '127.0.0.1',
            'submitted_at' => CarbonImmutable::now('UTC'),
            'duration_seconds' => 15,
        ]);

        $changeCategoryResp = $this->putJson("/admin/polls/{$poll->id}", [
            'title' => 'Обновлённый опрос',
            'description' => 'Новое описание',
            'category_id' => $this->category->id,
            'questions' => [
                [
                    'id' => $q1->id,
                    'type' => 'single',
                    'text' => 'Обновлённый вопрос',
                    'is_required' => true,
                    'sort_order' => 1,
                    'options' => [
                        ['id' => $opt1->id, 'text' => 'Ага'],
                        ['id' => $opt2->id, 'text' => 'Неа'],
                    ],
                ],
            ],
        ]);
        $changeCategoryResp->assertStatus(422);
    }

    public function test_status_transitions_copying_soft_delete_and_list_filters(): void
    {
        $this->actingAs($this->admin);

        $poll = Poll::create([
            'title' => 'Базовый опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'status' => Poll::STATUS_DRAFT,
            'ends_at' => CarbonImmutable::now('UTC')->subDay(),
        ]);
        Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_TEXT,
            'text' => 'Ваш комментарий',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        // draft -> published -> closed
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertRedirect();
        $this->assertSame(Poll::STATUS_PUBLISHED, $poll->fresh()->status);

        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'closed'])->assertRedirect();
        $this->assertSame(Poll::STATUS_CLOSED, $poll->fresh()->status);

        // Возврат в draft запрещён
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'draft'])->assertSessionHasErrors('status');
        $this->assertSame(Poll::STATUS_CLOSED, $poll->fresh()->status);

        // Повторная публикация с прошедшей датой окончания запрещена
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertSessionHasErrors('status');

        // Если дата окончания в будущем — можно опубликовать снова
        $poll->update(['ends_at' => CarbonImmutable::now('UTC')->addDays(2)]);
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertRedirect();
        $this->assertSame(Poll::STATUS_PUBLISHED, $poll->fresh()->status);

        // Копирование
        $this->post("/admin/polls/{$poll->id}/copy")->assertRedirect();
        $this->post("/admin/polls/{$poll->id}/copy")->assertRedirect();

        $this->assertDatabaseHas('polls', ['title' => 'Базовый опрос (копия)', 'status' => Poll::STATUS_DRAFT]);
        $this->assertDatabaseHas('polls', ['title' => 'Базовый опрос (копия 2)', 'status' => Poll::STATUS_DRAFT]);

        // Фильтры списка
        $this->get('/admin/polls?status=published&search='.urlencode('Базовый'))
            ->assertOk()
            ->assertSee('Базовый опрос')
            ->assertDontSee('Базовый опрос (копия)');

        // Мягкое удаление
        $this->delete("/admin/polls/{$poll->id}")->assertRedirect('/admin/polls');
        $this->assertSoftDeleted('polls', ['id' => $poll->id]);
        $this->get('/admin/polls/trashed')->assertOk()->assertSee('Базовый опрос');
    }
}
