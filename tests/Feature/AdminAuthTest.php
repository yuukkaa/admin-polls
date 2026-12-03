<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ShortLink;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createUsers(): array
    {
        $admin = User::create([
            'name' => 'Администратор',
            'login' => 'admin',
            'email' => 'admin@example.com',
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('toor'),
        ]);

        $analyst = User::create([
            'name' => 'Аналитик',
            'login' => 'analyst',
            'email' => 'analyst@example.com',
            'role' => User::ROLE_ANALYST,
            'password' => Hash::make('an@lyst-2026'),
        ]);

        return [$admin, $analyst];
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/admin/polls')->assertRedirect(route('admin.login'));
        $this->get('/admin/categories')->assertRedirect(route('admin.login'));
        $this->get('/admin/audit')->assertRedirect(route('admin.login'));
        $this->get('/admin/tokens')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_login_regenerates_session_and_logout_invalidates_session(): void
    {
        [$admin] = $this->createUsers();

        $this->get('/admin/login')->assertOk();
        $oldSessionId = session()->getId();

        $response = $this->post('/admin/login', [
            'login' => 'admin',
            'password' => 'toor',
        ]);

        $response->assertRedirect(route('admin.polls.index'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get('/admin/logout')->assertStatus(405);

        $logoutResponse = $this->post('/admin/logout');
        $logoutResponse->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->get('/admin/polls')->assertRedirect(route('admin.login'));
    }

    public function test_login_is_locked_for_60_seconds_after_5_failed_attempts_and_cleared_on_success(): void
    {
        $this->createUsers();
        $key = 'login:admin|127.0.0.1';
        RateLimiter::clear($key);

        for ($i = 0; $i < 4; $i++) {
            $resp = $this->from('/admin/login')->post('/admin/login', [
                'login' => 'admin',
                'password' => 'wrong-password',
            ]);
            $resp->assertRedirect('/admin/login');
            $resp->assertSessionHasErrors('login');
            $this->assertGuest();
        }

        // 5-я неудачная попытка активирует блокировку
        $fifth = $this->from('/admin/login')->post('/admin/login', [
            'login' => 'admin',
            'password' => 'wrong-password',
        ]);
        $fifth->assertRedirect('/admin/login');
        $fifth->assertSessionHasErrors('login');

        // Даже верный пароль заблокирован, пока не истекут 60 секунд
        $blocked = $this->followingRedirects()->from('/admin/login')->post('/admin/login', [
            'login' => 'admin',
            'password' => 'toor',
        ]);
        $blocked->assertSee('сек.');
        $this->assertGuest();

        // После истечения времени успешный вход сбрасывает счётчик
        $this->travel(61)->seconds();
        $this->post('/admin/login', [
            'login' => 'admin',
            'password' => 'toor',
        ])->assertRedirect(route('admin.polls.index'));
        $this->assertAuthenticated();
        $this->assertSame(0, RateLimiter::attempts($key));
    }

    public function test_analyst_receives_403_on_all_mutating_routes_but_can_view_and_export(): void
    {
        [$admin, $analyst] = $this->createUsers();

        $category = Category::create(['title' => 'Образование', 'normalized_title' => 'образование']);
        $poll = Poll::create([
            'title' => 'Тестовый опрос',
            'description' => 'Описание',
            'category_id' => $category->id,
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $question = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_TEXT,
            'text' => 'Ваш отзыв',
            'is_required' => false,
            'sort_order' => 1,
        ]);
        $link = ShortLink::create([
            'poll_id' => $poll->id,
            'code' => 'AbCd234',
            'name' => 'Link 1',
        ]);
        $pollResponse = PollResponse::create([
            'poll_id' => $poll->id,
            'short_link_id' => $link->id,
            'ip_address' => '127.0.0.1',
            'submitted_at' => CarbonImmutable::now('UTC'),
            'duration_seconds' => 10,
        ]);
        $token = ApiToken::create([
            'user_id' => $admin->id,
            'name' => 'Test token',
            'token_hash' => hash('sha256', 'secret-token'),
        ]);

        $this->actingAs($analyst);

        // Просмотр и экспорт разрешены
        $this->get('/admin/categories')->assertOk();
        $this->get('/admin/polls')->assertOk();
        $this->get("/admin/polls/{$poll->id}/edit")->assertOk();
        $this->get("/admin/polls/{$poll->id}/links")->assertOk();
        $this->get("/admin/polls/{$poll->id}/responses")->assertOk();
        $this->get("/admin/polls/{$poll->id}/responses/export")->assertOk();
        $this->get("/admin/polls/{$poll->id}/stats")->assertOk();
        $this->get('/admin/audit')->assertOk();

        // Все изменяющие маршруты и токены возвращают 403
        $this->post('/admin/categories', ['title' => 'Новая категория'])->assertStatus(403);
        $this->put("/admin/categories/{$category->id}", ['title' => 'Обновлённая'])->assertStatus(403);
        $this->delete("/admin/categories/{$category->id}")->assertStatus(403);

        $this->get('/admin/polls/create')->assertStatus(403);
        $this->post('/admin/polls', [
            'title' => 'Новый опрос',
            'description' => 'Описание',
            'category_id' => $category->id,
            'questions' => [['type' => 'text', 'text' => 'Вопрос 1']],
        ])->assertStatus(403);
        $this->put("/admin/polls/{$poll->id}", [
            'title' => 'Изменение',
            'description' => 'Описание',
            'category_id' => $category->id,
            'questions' => [['id' => $question->id, 'type' => 'text', 'text' => 'Ваш отзыв']],
        ])->assertStatus(403);
        $this->delete("/admin/polls/{$poll->id}")->assertStatus(403);
        $this->post("/admin/polls/{$poll->id}/copy")->assertStatus(403);
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'closed'])->assertStatus(403);

        $this->post("/admin/polls/{$poll->id}/links", ['name' => 'Новая'])->assertStatus(403);
        $this->post("/admin/links/{$link->id}/toggle")->assertStatus(403);
        $this->delete("/admin/links/{$link->id}")->assertStatus(403);

        $this->post("/admin/responses/{$pollResponse->id}/toggle-exclude")->assertStatus(403);

        $this->get('/admin/tokens')->assertStatus(403);
        $this->post('/admin/tokens', ['name' => 'New'])->assertStatus(403);
        $this->post("/admin/tokens/{$token->id}/revoke")->assertStatus(403);
    }
}
