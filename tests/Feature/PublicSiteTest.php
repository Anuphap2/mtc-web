<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_course_directory_uses_icons_and_original_short_copy(): void
    {
        $category = Category::create(['name' => 'ข่าวเด่น']);
        Post::create(['category_id' => $category->id, 'title' => 'ต้อนรับ', 'image_path' => 'test.webp',
            'content' => 'ทดสอบ', 'is_featured' => true]);
        $html = $this->get('/')->assertOk()->assertSee('สำรวจสาขาวิชา', false)->getContent();
        $courses = str($html)->after('id="course-list"')->before('</ul>')->toString();
        $this->assertSame(14, substr_count($courses, 'data-course'));
        $this->assertSame(14, substr_count($courses, '<svg'));
        $this->assertStringContainsString('เรียนรู้การซ่อมบำรุง', $courses);
        $this->assertStringNotContainsString('<img', $courses);
        $this->assertStringNotContainsString('<dialog', $courses);
    }

    public function test_search_includes_courses_and_resolves_old_local_links(): void
    {
        $category = Category::create(['name' => 'ข่าว']);
        $post = Post::create(['title' => 'รับสมัครช่างยนต์', 'content' => 'เนื้อหา', 'category_id' => $category->id]);
        Menu::create(['name' => 'แผนกช่างยนต์', 'url' => 'https://www.maesod.ac.th/post/'.$post->id, 'order' => 1]);
        $this->getJson(route('site.search', ['q' => 'ช่างยนต์']))->assertOk()
            ->assertJsonPath('0.group', 'สาขาวิชา')->assertJsonPath('1.url', route('post.show', $post));
        $this->getJson(route('site.search', ['q' => 'เนื้อหา']))->assertJsonPath('0.title', $post->title);
        $this->getJson(route('site.search', ['q' => '%']))->assertExactJson([]);
    }

    public function test_news_filters_thai_dates_attachment_and_metadata(): void
    {
        $category = Category::create(['name' => 'ประกาศ']);
        $info = ['category_id' => $category->id, 'content' => 'ทดสอบเอกสาร'];
        $post = Post::create($info + ['title' => 'ข่าว PDF', 'pdf_path' => 'posts/pdfs/test.pdf']);
        $post->created_at = '2024-03-12 12:00:00';
        $post->save();
        Storage::disk('public')->put($post->pdf_path, str_repeat('a', 2048));
        Post::create($info + ['title' => 'ข่าวเดือนอื่น']);
        $this->get('/posts?month=3&year=2024&category='.$category->id)
            ->assertOk()->assertSee('ข่าว PDF')->assertSee('2567')->assertDontSee('ข่าวเดือนอื่น');
        $this->get(route('category.show', $category))->assertOk()->assertSee('ข่าว PDF');
        $this->get(route('post.show', $post))->assertOk()->assertSee('2 KB')
            ->assertSee('application/ld+json')->assertSee('NewsArticle')->assertSee('og:title')->assertSee('ข่าว PDF');
        $this->assertStringContainsString(route('post.show', $post), $this->get('/sitemap.xml')->assertOk()->streamedContent());
    }
}
