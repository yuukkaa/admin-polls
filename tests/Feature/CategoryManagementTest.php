<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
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

    public function test_admin_can_create_edit_and_delete_empty_category(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/categories', ['title' => 'Наука'])
            ->assertRedirect('/admin/categories');

        $category = Category::query()->where('normalized_title', 'наука')->first();
        $this->assertNotNull($category);
        $this->assertSame('Наука', $category->title);

        $this->put("/admin/categories/{$category->id}", ['title' => 'Наука и техника'])
            ->assertRedirect('/admin/categories');

        $this->assertSame('Наука и техника', $category->fresh()->title);

        $this->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_duplicate_category_ignoring_case_and_spaces_is_rejected(): void
    {
        $this->actingAs($this->admin);
        Category::create(['title' => 'Спорт', 'normalized_title' => 'спорт']);

        $response = $this->from('/admin/categories')->post('/admin/categories', [
            'title' => '  спорт  ',
        ]);

        $response->assertRedirect('/admin/categories');
        $response->assertSessionHasErrors('title');
        $this->assertSame(1, Category::query()->count());
    }

    public function test_cannot_delete_category_with_active_or_soft_deleted_polls(): void
    {
        $this->actingAs($this->admin);
        $category = Category::create(['title' => 'Образование', 'normalized_title' => 'образование']);

        $poll = Poll::create([
            'title' => 'Опрос 1',
            'description' => 'Описание',
            'category_id' => $category->id,
            'status' => Poll::STATUS_DRAFT,
        ]);

        // Удаление с активным опросом запрещено
        $this->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Мягко удаляем опрос — в списке счётчик активных опросов должен стать 0,
        // но удаление категории всё равно запрещено!
        $poll->delete();

        $this->get('/admin/categories')
            ->assertOk()
            ->assertSee('Образование');

        $this->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
