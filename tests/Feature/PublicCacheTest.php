<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DirectorMessage;
use App\Models\Menu;
use App\Models\Post;
use App\Models\User;
use App\Support\HomeNews;
use App\Support\HomePopup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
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

    public function test_homepage_section_order_and_visibility_are_applied(): void
    {
        $category = Category::create(['name' => 'ข่าวทดสอบ']);
        Post::create(['title' => 'ข่าวทดสอบ', 'category_id' => $category->id, 'content' => 'ข้อความ']);
        $settings = HomeNews::defaults();
        $settings['sections'] = [['category' => $category->id, 'area' => 'main', 'count' => 1]];
        HomeNews::save($settings);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertTrue(strpos($html, 'shortcuts') < strpos($html, 'home-news'));
        $settings['sectionOrder'] = ['courses','shortcuts','news','director','social','film','lessons'];
        $settings['hiddenSections'] = ['news'];
        HomeNews::save($settings);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('home-news', $html);
        $this->assertTrue(strpos($html, 'home-courses') < strpos($html, 'shortcuts'));
    }

    public function test_homepage_preview_and_saved_section_order(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'editor']));
        $data = [
            'action'=>'preview',
            'sectionOrder'=>['courses','shortcuts','news','director','social','film','lessons'],
            'heroPanel'=>'director','heroPanelMove'=>true,
            'hiddenSections'=>['social'],
            'welcome'=>'วิทยาลัย',
            'departments'=>HomeNews::defaults()['departments'],
            'hero'=>'off','limit'=>1,'social'=>null,
            'sections'=>[],
        ];
        $this->put(route('admin.home-news.update'), $data)
            ->assertOk()->assertSee('home-courses')->assertDontSee('campus-social');
        $this->assertFalse(Storage::disk('local')->exists('home-news.json'));
        $this->put(route('admin.home-news.update'), array_replace($data,['action'=>'save']))
            ->assertRedirect(route('admin.home-news.edit'));
        $this->assertSame($data['sectionOrder'], HomeNews::read()['sectionOrder']);
        $this->assertSame('director', HomeNews::read()['heroPanel']);
        $this->assertTrue(HomeNews::read()['heroPanelMove']);
        $this->assertSame(['social'], HomeNews::read()['hiddenSections']);
    }

    public function test_cache_and_category_route_show_correct_category(): void
    {
        $category = Category::create(['name'=>'ข่าวหมวดเฉพาะ']);
        Post::create(['title'=>'ข่าวตรงหมวด','category_id'=>$category->id,'content'=>'ข่าว']);
        $this->get(route('category.show',$category))->assertOk()
            ->assertSee('ข่าวหมวดเฉพาะ')->assertSee('ข่าวตรงหมวด');
    }

    public function test_related_agencies_are_editable_and_can_show_uploaded_logos(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'editor']));
        $settings = HomeNews::defaults();
        $settings['externalLinks'] = [[
            'name' => 'หน่วยงานตัวอย่าง',
            'url' => 'https://example.org/',
            'image' => '',
            'logo' => UploadedFile::fake()->image('agency.png'),
        ]];

        $this->put(route('admin.home-news.update'), [
            'action' => 'save',
            'sectionOrder' => $settings['sectionOrder'],
            'heroPanel' => 'director', 'heroPanelMove' => true,
            'hero' => 'off',
            'limit' => 1,
            'welcome' => $settings['welcome'],
            'departments' => $settings['departments'],
            'externalLinksEnabled' => true,
            'externalLinks' => $settings['externalLinks'],
            'sections' => [],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.home-news.edit'));

        $saved = HomeNews::read()['externalLinks'];
        $this->assertSame('หน่วยงานตัวอย่าง', $saved[0]['name']);
        $this->assertStringStartsWith('agency-links/', $saved[0]['image']);
        Storage::disk('public')->assertExists($saved[0]['image']);
        $this->get('/')->assertOk()->assertSee('หน่วยงานตัวอย่าง')->assertSee('agency-links/');
    }

    public function test_legacy_empty_agency_settings_restore_default_links(): void
    {
        Storage::disk('local')->put('home-news.json', json_encode(['externalLinks' => []]));

        $settings = HomeNews::read();
        $this->assertCount(4, $settings['externalLinks']);
        $this->assertTrue($settings['externalLinksEnabled']);
        $this->get('/')->assertOk()->assertSee('หน่วยงานที่เกี่ยวข้อง')
            ->assertSee('images/agencies/vec.png')->assertSee('images/agencies/hr-vec.png')
            ->assertSee('images/agencies/v-cop.png');
        $this->actingAs(User::factory()->create(['username' => 'editor']))
            ->get(route('admin.home-news.edit'))->assertOk()
            ->assertViewHas('settings', fn ($data) => count($data['externalLinks']) === 4);
    }

    public function test_director_can_be_promoted_to_the_hero_area(): void
    {
        $category = Category::create(['name' => 'ข่าวหน้าแรก']);
        Post::create(['title' => 'ข่าวเด่น', 'category_id' => $category->id, 'content' => 'เนื้อหา', 'image_path' => 'hero.jpg', 'is_featured' => true]);
        DirectorMessage::create(['name' => 'ผู้อำนวยการทดสอบ', 'position' => 'ผู้อำนวยการ', 'message' => 'ข้อความต้อนรับ']);
        $settings = HomeNews::defaults();
        $settings['sections'] = [['category' => $category->id, 'area' => 'main', 'count' => 1]];
        HomeNews::save($settings);

        $this->get('/')->assertOk()->assertSee('hero-promo-director')
            ->assertSee('ผู้อำนวยการทดสอบ')->assertDontSee('id="director-message"');
    }

    public function test_departments_support_cover_images_and_pdfs_with_cleanup(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'editor']));
        $settings = HomeNews::defaults();
        $base = [
            'action' => 'save',
            'sectionOrder' => $settings['sectionOrder'],
            'heroPanel' => 'none',
            'hero' => 'off',
            'limit' => 1,
            'welcome' => $settings['welcome'],
            'sections' => [],
        ];

        $this->put(route('admin.home-news.update'), $base + [
            'departments' => [
                [
                    'name' => 'แผนกช่างทดสอบ',
                    'description' => 'รายละเอียด',
                    'url' => 'https://example.org/course',
                    'icon' => 0,
                    'image' => '../.env',
                    'pdf' => '../../secret.pdf',
                    'cover' => UploadedFile::fake()->image('cover.png', 640, 360),
                    'document' => UploadedFile::fake()->create('syllabus.pdf', 120, 'application/pdf'),
                ],
                [
                    'name' => 'แผนกเฉพาะ PDF',
                    'description' => '',
                    'url' => '',
                    'icon' => 1,
                    'document' => UploadedFile::fake()->create('guide.pdf', 80, 'application/pdf'),
                ],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.home-news.edit'));

        $saved = HomeNews::read()['departments'];
        $this->assertStringStartsWith('departments/', $saved[0]['image']);
        $this->assertStringStartsWith('departments/pdfs/', $saved[0]['pdf']);
        $this->assertSame('', $saved[1]['image']);
        $this->assertStringStartsWith('departments/pdfs/', $saved[1]['pdf']);
        Storage::disk('public')->assertExists($saved[0]['image']);
        Storage::disk('public')->assertExists($saved[0]['pdf']);
        Storage::disk('public')->assertExists($saved[1]['pdf']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('course-cover', $html);
        $this->assertStringContainsString($saved[0]['image'], $html);
        $this->assertStringContainsString($saved[0]['pdf'], $html);
        $this->assertStringContainsString('https://example.org/course', $html);
        $this->assertStringContainsString('course-pdf-link', $html);
        $this->assertStringContainsString($saved[1]['pdf'], $html);

        $oldImage = $saved[0]['image'];
        $oldPdf = $saved[0]['pdf'];
        $secondPdf = $saved[1]['pdf'];

        $this->put(route('admin.home-news.update'), $base + [
            'departments' => [[
                'name' => 'แผนกช่างทดสอบ',
                'description' => 'รายละเอียด',
                'url' => '',
                'icon' => 0,
                'image' => $oldImage,
                'pdf' => $oldPdf,
                'removeImage' => true,
                'removePdf' => true,
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.home-news.edit'));

        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertMissing($oldPdf);
        Storage::disk('public')->assertMissing($secondPdf);
        $this->assertSame('', HomeNews::read()['departments'][0]['image']);
        $this->assertSame('', HomeNews::read()['departments'][0]['pdf']);
    }
}
