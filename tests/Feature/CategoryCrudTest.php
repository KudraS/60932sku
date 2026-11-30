<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_can_be_filtered_with_pagination_and_total(): void
    {
        Category::query()->create(['name' => 'Салаты']);
        Category::query()->create(['name' => 'Напитки']);
        Category::query()->create(['name' => 'Гарниры']);

        $this->getJson('/api/categories?search=а&page=0&perpage=2')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Салаты')
            ->assertJsonPath('1.name', 'Напитки');

        $this->getJson('/api/categories_total?search=а')
            ->assertOk()
            ->assertContent('3');
    }

    public function test_admin_can_update_category_without_replacing_picture(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create([
            'name' => 'Соусы',
            'picture_url' => 'https://storage.example/categories/sauce.jpg',
        ]);

        $this->actingAs($admin)
            ->postJson("/api/categories/{$category->id}", ['name' => 'Соусы и приправы'])
            ->assertOk()
            ->assertJsonPath('category.name', 'Соусы и приправы')
            ->assertJsonPath('category.picture_url', $category->picture_url);
    }

    public function test_regular_user_cannot_delete_category(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $category = Category::query()->create(['name' => 'Напитки']);

        $this->actingAs($user)
            ->deleteJson("/api/categories/{$category->id}")
            ->assertForbidden();
    }

    public function test_category_with_dishes_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create(['name' => 'Основные блюда']);
        DB::table('dishes')->insert([
            'category_id' => $category->id,
            'name' => 'Плов',
            'cooking_method' => 'Приготовить',
            'cooking_time' => 60,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/categories/{$category->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Категорию нельзя удалить, пока с ней связаны блюда.');
    }

    public function test_admin_can_delete_unused_category_and_picture(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('categories/test.jpg', 'image');
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create([
            'name' => 'Временная категория',
            'picture_url' => Storage::disk('s3')->url('categories/test.jpg'),
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Категория успешно удалена.');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        Storage::disk('s3')->assertMissing('categories/test.jpg');
    }
}
