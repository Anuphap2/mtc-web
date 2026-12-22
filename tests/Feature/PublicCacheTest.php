<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Models\User;
use App\Support\HomeNews;
use App\Support\HomePopup;
use App\Support\Thumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_cached_home_excludes_popup_and_reacts_to_public_edits(): void
    {
        $category = Category::create(['name'=>'ข่าวทดสอบ']);
        $post = Post::create(['title'=>'ก่อนแก้ข่าว', 'category_id'=>$category->id, 'content'=>'ข้อความข่าว']);
        $menu = Menu::create(['name'=>'เมนูแรก','url'=>'/posts','order'=>1]);
        $config = HomeNews::defaults();
        $config['sections'] = [['category'=>$category->id,'area'=>'main','count'=>3]];
        HomeNews::save($config);
        $this->get('/')->assertOk()->assertSee('ก่อนแก้ข่าว')->assertSee('เมนูแรก');
        HomePopup::save(array_replace(HomePopup::read(), ['enabled'=>false]));
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/')->assertOk()->assertSee('ก่อนแก้ข่าว')->assertDontSee('class="announcement"', false);
        $this->assertCount(0, DB::getQueryLog());
        $post->update(['title'=>'หลังแก้ข่าว']);
        $menu->update(['name'=>'เมนูสอง']);
        $this->get('/')->assertSee('หลังแก้ข่าว')->assertDontSee('ก่อนแก้ข่าว')->assertSee('เมนูสอง');
        $category->update(['name'=>'หมวดใหม่']);
        $this->get('/')->assertSee('หมวดใหม่');
        HomeNews::save(array_replace($config,['sections'=>[]]));
        $this->get('/')->assertDontSee('หลังแก้ข่าว');
    }

    public function test_filters_and_bulk_delete_refresh_the_public_pages(): void
    {
        $category = Category::create(['name'=>'ก่อนเปลี่ยน']);
        $post = Post::create(['title'=>'ประกาศเก่า','category_id'=>$category->id,'content'=>'ข่าว']);
        HomeNews::save(array_replace(HomeNews::defaults(), [
            'sections'=>[['category'=>$category->id, 'area'=>'main', 'count'=>3]],
        ]));
        $this->get('/posts')->assertSee('ก่อนเปลี่ยน');
        $category->update(['name'=>'หลังเปลี่ยน']);
        $this->get('/posts')->assertSee('หลังเปลี่ยน')->assertDontSee('ก่อนเปลี่ยน');
        $this->get('/')->assertSee('ประกาศเก่า');
        $this->actingAs(User::factory()->create(['username'=>'editor']))
            ->delete(route('admin.posts.bulkDestroy'), ['ids'=>[$post->id]])->assertSessionHas('success');
        $this->get('/')->assertDontSee('ประกาศเก่า');
    }

    public function test_resized_image_has_a_static_url_and_invalidates_when_replaced(): void
    {
        if (!function_exists('imagewebp')) $this->markTestSkipped('WebP unavailable');
        $category = Category::create(['name'=>'กิจกรรม']);
        $disk = Storage::disk('public');
        $file = 'posts/images/test.png';
        $disk->put($file, \Illuminate\Http\UploadedFile::fake()->image('photo.png',800,500)->get());
        $post = Post::create(['category_id'=>$category->id,'title'=>'รูปทดสอบ','content'=>'ข้อมูล','image_path'=>$file]);
        $version = Thumbnail::version($post);
        $url = route('site.thumb', [$post,360,$version],false);
        $this->get($url)->assertOk()->assertHeader('Content-Type','image/webp');
        $disk->assertExists(ltrim($url,'/'));
        $this->assertSame(360, getimagesize($disk->path(ltrim($url,'/')))[0]);
        $this->get($url)->assertOk();
        $this->get(route('site.thumb', [$post,360,'0000000000000000']))->assertNotFound();
        $post->update(['image_path'=>null]);
        $disk->assertMissing(ltrim($url,'/'));
        $disk->assertExists($file);
    }
}
