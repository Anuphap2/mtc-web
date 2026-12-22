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
        $this->post('/admin/menus', ['name' => 'nested', 'url' => '/posts', 'order' => 1, 'parent_id' => $child->id])
            ->assertSessionHasNoErrors();
        $leaf = Menu::where('name', 'nested')->firstOrFail();
        $this->get('/admin/menus')->assertSee('nested');
        $this->post('/admin/menus', ['name' => 'Empty group', 'url' => '#', 'parent_id' => $child->id])
            ->assertSessionHasErrors('parent_id');
        $this->post('/admin/menus', ['name' => 'fourth', 'url' => '#', 'order' => 1, 'parent_id' => $leaf->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_editor_places_a_menu_after_a_named_sibling_without_numbers(): void
    {
        $first = Menu::create(['name' => 'First', 'url' => '/', 'order' => 0]);
        Menu::create(['name' => 'Last', 'url' => '/posts', 'order' => 0]);
        $this->get('/admin/menus/create')->assertOk()->assertSee('ต่อจาก First');
        $this->post('/admin/menus', ['name' => 'Middle', 'url' => '/posts', 'position' => (string) $first->id])
            ->assertSessionHasNoErrors();
        $this->assertSame(['First', 'Middle', 'Last'], Menu::orderBy('order')->pluck('name')->all());
        $this->get(route('admin.menus.edit', $first))->assertOk();
        $this->put(route('admin.menus.update', $first), ['name' => 'Moved', 'url' => '/', 'position' => 'last'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Middle', 'Last', 'Moved'], Menu::orderBy('order')->pluck('name')->all());
    }

    public function test_menu_preview_inserts_a_draft_without_writing_it(): void
    {
        $parent = Menu::create(['name' => 'บริการ', 'url' => '#', 'order' => 1]);
        Menu::create(['name' => 'ระบบอีเมล', 'url' => '/mail', 'order' => 1, 'parent_id' => $parent->id]);
        $this->get(route('admin.menus.preview', ['parent' => $parent->id, 'position' => 'first']))
            ->assertOk()->assertSeeInOrder(['บริการ', 'ชื่อเมนูใหม่', 'ระบบอีเมล']);
        $this->assertDatabaseCount('menus', 2);
        $this->post(route('admin.menus.store'), ['name' => 'นักเรียน', 'url' => '#'])
            ->assertRedirect(route('admin.menus.create', ['parent_id' => Menu::where('name', 'นักเรียน')->firstOrFail()->id]));
    }

    public function test_admin_tables_sort_and_limit_results(): void
    {
        $type = Category::create(['name' => 'Events']);
        foreach (range(1, 31) as $i) {
            Post::create(['title' => sprintf('Story %02d', $i), 'content' => 'Body', 'category_id' => $type->id]);
        }
        $this->get('/admin/posts?sort=title&dir=asc&size=30')->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 30 && $posts->first()->title === 'Story 01');
        $this->get('/admin/posts?sort=unknown&dir=bad&size=999')->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 15);
        $this->get('/admin/categories?sort=posts_count&dir=desc')->assertOk()->assertSee('31 ข่าว');
        $this->get('/admin/users?q=editor')->assertOk()->assertViewHas('users', fn ($users) => $users->total() === 1);
    }

    public function test_shared_pdf_is_removed_only_with_last_reference(): void
    {
        $type = Category::create(['name' => 'News']);
        $original = public_path();
        $temp = sys_get_temp_dir().'/mtc-test-'.bin2hex(random_bytes(10));
        $path = 'posts/pdfs/shared.pdf';
        mkdir($temp.'/storage/posts/pdfs', 0700, true);
        file_put_contents($temp.'/storage/'.$path, 'test');
        try {
            app()->usePublicPath($temp);
            $data = ['category_id' => $type->id, 'content' => 'Body', 'pdf_path' => $path];
            $a = Post::create($data + ['title' => 'First']);
            $b = Post::create($data + ['title' => 'Second']);
            $this->delete(route('admin.posts.destroy', $a))->assertSessionHas('success');
            $this->assertFileExists($temp.'/storage/'.$path);
            $this->delete(route('admin.posts.bulkDestroy'), ['ids' => [$b->id]])->assertSessionHas('success');
            $this->assertFileDoesNotExist($temp.'/storage/'.$path);
        } finally {
            app()->usePublicPath($original);
            if (is_file($temp.'/storage/'.$path)) {
                unlink($temp.'/storage/'.$path);
            }
            foreach (['/storage/posts/pdfs', '/storage/posts', '/storage', ''] as $folder) {
                rmdir($temp.$folder);
            }
        }
    }

    public function test_home_preview_and_file_settings(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $category = Category::create(['name' => 'กิจกรรม']);
        $ids = [];
        foreach (range(1, 22) as $i) {
            $ids[] = Post::create(['category_id' => $category->id, 'title' => "ข่าว $i", 'content' => 'body', 'image_path' => "$i.jpg"])->id;
        }
        $this->get(route('admin.home-news.edit'))->assertOk()->assertSee('ภาพต้อนรับ');
        $url = route('admin.home-news.update');
        $data = [
            'sectionOrder' => ['shortcuts','news','courses','director','social','film','lessons'],
            'heroPanel' => 'director', 'heroPanelMove' => true,
            'hero' => 'manual', 'limit' => 1, 'picks' => [$ids[2], $ids[0]], 'welcome' => 'ทดสอบแบนเนอร์',
            'sections' => [['category' => $category->id, 'count' => 6, 'area' => 'side']],
            'departments' => [['name' => 'สาขาทดสอบ', 'icon' => 0, 'description' => 'รายละเอียด']],
        ];
        $this->put($url, ['action' => 'preview'] + $data)->assertOk()->assertSee('สาขาทดสอบ')->assertSee('ทดสอบแบนเนอร์');
        $disk->assertMissing('home-news.json');
        $this->put($url, ['action' => 'save'] + $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.home-news.edit'));
        $disk->assertExists('home-news.json');
        $this->get('/')->assertOk()->assertSee('สาขาทดสอบ')
            ->assertViewHas('featuredPosts', fn ($posts) => $posts->pluck('id')->all() === $data['picks'])
            ->assertViewHas('sidebarCategories', fn ($list) => $list->first()->posts->count() === 6);
        $data['departments'][0]['url'] = 'javascript:alert(1)';
        $this->put($url, ['action' => 'save'] + $data)->assertSessionHasErrors('departments.0.url');
        $this->assertDatabaseCount('posts', 22);
        $page = $this->getJson(route('admin.menus.post-options'))->assertOk()->assertJsonCount(20, 'items');
        $this->getJson(route('admin.menus.post-options', ['cursor' => $page->json('next')]))->assertJsonCount(2, 'items');
    }
}
