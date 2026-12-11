<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_author_cannot_access_category_management(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $category = Category::factory()->create();

        $this->actingAs($author)->get('/categories')->assertForbidden();
        $this->actingAs($author)->get('/categories/create')->assertForbidden();
        $this->actingAs($author)->post('/categories', ['name' => 'Nope'])->assertForbidden();
        $this->actingAs($author)->get("/categories/{$category->id}/edit")->assertForbidden();
        $this->actingAs($author)->delete("/categories/{$category->id}")->assertForbidden();
    }

    public function test_admin_can_create_and_rename_a_category(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/categories', [
            'name' => 'Web Dev',
            'description' => 'All things web.',
        ])->assertRedirect('/categories');

        $category = Category::sole();
        $this->assertSame('web-dev', $category->slug);

        $this->actingAs($admin)->put("/categories/{$category->id}", [
            'name' => 'Web Development',
            'description' => 'All things web, renamed.',
        ])->assertRedirect('/categories');

        $category->refresh();
        $this->assertSame('Web Development', $category->name);
        $this->assertSame('web-development', $category->slug);
    }

    public function test_category_with_articles_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create();
        Article::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->from('/categories')
            ->delete("/categories/{$category->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin())->delete("/categories/{$category->id}")
            ->assertRedirect('/categories');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
