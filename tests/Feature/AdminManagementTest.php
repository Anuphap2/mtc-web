<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['username' => 'editor']));
    }

    public function test_filter_and_bulk_delete_only_selected_news(): void
    {
        $category = Category::create(['name' => 'กิจกรรม']);
        $data = ['category_id' => $category->id, 'content' => 'hidden article body'];
        $first = Post::create($data + ['title' => 'ข่าวกีฬา', 'is_featured' => true]);
        $other = Post::create($data + ['title' => 'ข่าวทั่วไป']);

        $this->get(route('admin.posts.index', ['category' => $category->id, 'featured' => 1, 'q' => 'กีฬา']))
            ->assertOk()->assertSee('ข่าวกีฬา')->assertDontSee('hidden article body')
            ->assertViewHas('posts', fn ($posts) => $posts->total() === 1);
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHas('error');
        $this->delete(route('admin.posts.bulkDestroy'), ['ids' => [$first->id]])->assertSessionHas('success');
        $this->assertModelMissing($first);
        $this->assertModelExists($other);
    }

    public function test_menu_tree_and_parent_protection(): void
    {
        $parent = Menu::create(['name' => 'บริการ', 'url' => '#', 'order' => 1]);
        $child = Menu::create(['name' => 'ข่าวสาร', 'url' => '/posts', 'order' => 1, 'parent_id' => $parent->id]);
        $this->get('/admin/menus')->assertOk()->assertSeeInOrder(['บริการ', 'ข่าวสาร']);
        $this->delete(route('admin.menus.destroy', $parent))->assertSessionHas('error');
        $this->assertModelExists($child);
        $this->post('/admin/menus', ['name' => 'nested', 'url' => '#', 'order' => 1, 'parent_id' => $child->id])
            ->assertSessionHasNoErrors();
        $leaf = Menu::where('name', 'nested')->firstOrFail();
        $this->get('/admin/menus')->assertSee('nested');
        $this->post('/admin/menus', ['name' => 'fourth', 'url' => '#', 'order' => 1, 'parent_id' => $leaf->id])
            ->assertSessionHasErrors('parent_id');
    }
}
