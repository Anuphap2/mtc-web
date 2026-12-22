<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\HomePopup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomePopupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_public_cannot_change_popup(): void
    {
        $this->get('/admin/popup')->assertRedirect(route('login'));
        $this->put('/admin/popup')->assertRedirect(route('login'));
    }

    public function test_editor_can_publish_replace_and_hide_an_announcement(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'editor']));
        $this->get('/admin/popup')->assertOk()->assertSee('ตัวอย่างก่อนบันทึก');
        $fields = ['enabled'=>1, 'grayscale'=>0, 'remove'=>1, 'headline'=>'สมัครเรียน',
            'message'=>'ทดสอบ', 'footer'=>'', 'button'=>'ปิด', 'link'=>'https://example.com/',
            'starts'=>'', 'ends'=>'', 'alt'=>'โปสเตอร์'];
        $file = UploadedFile::fake()->createWithContent('poster.png', file_get_contents(public_path('images/logo.png')));
        $this->put('/admin/popup', $fields + ['image'=>$file])->assertSessionHasNoErrors();
        $data = HomePopup::visible();
        $this->assertSame('สมัครเรียน', $data['headline']);
        Storage::disk('public')->assertExists('popups/'.$file->hashName());
        $this->get('/')->assertOk()->assertSee('class="announcement"', false);
        $this->put('/admin/popup', $fields)->assertSessionHasNoErrors();
        $this->assertSame('', HomePopup::visible()['image']);
        $fields['enabled'] = 0;
        $this->put('/admin/popup', $fields)->assertSessionHasNoErrors();
        $this->assertNull(HomePopup::visible());
        $this->get('/')->assertOk()->assertDontSee('class="announcement"', false);
    }

    public function test_uses_thai_calendar_days_and_validates_links_and_dates(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'editor']));
        $this->travelTo(now('Asia/Bangkok')->setTime(0, 15));
        $today = now('Asia/Bangkok')->toDateString();
        $fields = ['enabled'=>1, 'grayscale'=>0, 'remove'=>1, 'headline'=>'ประกาศ',
            'message'=>'', 'footer'=>'', 'button'=>'ปิด', 'link'=>'',
            'starts'=>$today, 'ends'=>$today, 'alt'=>''];
        $this->put('/admin/popup', $fields)->assertSessionHasNoErrors();
        $this->assertNotNull(HomePopup::visible());
        $this->travel(1)->day();
        $this->assertNull(HomePopup::visible());
        $fields['link'] = 'javascript:void(0)';
        $fields['ends'] = '2000-01-01';
        $this->put('/admin/popup', $fields)->assertSessionHasErrors(['link','ends']);
        $this->assertSame($today, HomePopup::read()['ends']);
    }
}
