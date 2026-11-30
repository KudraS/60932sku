<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreateCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function picture(): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true
        );

        return UploadedFile::fake()->createWithContent('picture.png', $png);
    }

    public function test_admin_can_create_category_with_picture(): void
    {
        Storage::fake('s3');
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->postJson('/api/categories', [
            'name' => 'Супы',
            'picture' => $this->picture(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('category.name', 'Супы');

        $this->assertDatabaseHas('categories', ['name' => 'Супы']);
        $this->assertCount(1, Storage::disk('s3')->files('categories'));
    }

    public function test_validation_errors_are_returned(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->postJson('/api/categories', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'picture']);
    }

    public function test_regular_user_cannot_create_category(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->postJson('/api/categories', [
                'name' => 'Супы',
                'picture' => $this->picture(),
            ])
            ->assertForbidden();
    }
}
