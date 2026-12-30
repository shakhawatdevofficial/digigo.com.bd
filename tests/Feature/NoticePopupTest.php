<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NoticePopupTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function save(array $data): TestResponse
    {
        return $this->actingAs($this->admin)->put(route('admin.appearance.popup.update'), $data + [
            'popup_enabled' => '1',
            'popup_type' => 'text',
            'popup_frequency' => 'session',
            'popup_content' => '<p><strong>Banks are closed</strong></p>',
        ]);
    }

    public function test_only_admins_can_manage_the_popup(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.appearance.popup'))->assertRedirect();
        $this->actingAs($user)->put(route('admin.appearance.popup.update'), ['popup_type' => 'text', 'popup_frequency' => 'once'])->assertRedirect();
        $this->assertDatabaseMissing('settings', ['key' => 'popup_type']);

        $this->actingAs($this->admin)->get(route('admin.appearance.popup'))->assertOk();
    }

    public function test_popup_is_off_by_default(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="noticePopup"', false);
    }

    public function test_formatted_text_popup_is_shown_to_visitors(): void
    {
        $this->save(['popup_title' => 'Urgent <notice>'])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/')->assertOk()
            ->assertSee('id="noticePopup"', false)
            ->assertSee('Urgent <notice>')
            ->assertSee('<p><strong>Banks are closed</strong></p>', false);
    }

    public function test_image_popup_is_shown_with_its_link(): void
    {
        $this->save(['popup_type' => 'image', 'popup_link' => '/shop', 'popup_image' => UploadedFile::fake()->image('notice.png')])->assertSessionHasNoErrors();

        $this->get('/')->assertOk()
            ->assertSee(Setting::url('popup_image'), false)
            ->assertSee('<a href="/shop"><img', false)
            ->assertDontSee('Banks are closed');
    }

    public function test_replacing_the_image_deletes_the_old_file(): void
    {
        $this->save(['popup_type' => 'image', 'popup_image' => UploadedFile::fake()->image('one.png')]);
        $oldImage = Setting::get('popup_image');
        $this->save(['popup_type' => 'image', 'popup_image' => UploadedFile::fake()->image('two.png')]);

        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists(Setting::get('popup_image'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('invalidPopups')]
    public function test_invalid_popups_are_rejected(array $data, string $field): void
    {
        $this->save($data)->assertSessionHasErrors($field);

        $this->assertNull(Setting::get('popup_enabled'));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPopups(): array
    {
        return [
            'no text' => [['popup_content' => ''], 'popup_content'],
            'blank formatted text' => [['popup_content' => '<p>&nbsp;<br></p>'], 'popup_content'],
            'no image' => [['popup_type' => 'image'], 'popup_image'],
            'script link' => [['popup_link' => 'javascript:alert(1)'], 'popup_link'],
            'protocol relative link' => [['popup_link' => '//evil.example'], 'popup_link'],
        ];
    }

    public function test_only_a_changed_notice_gets_a_new_version(): void
    {
        $this->save([]);
        $version = Setting::get('popup_version');
        $this->assertNotEmpty($version);

        $this->save(['popup_frequency' => 'daily']);
        $this->assertSame($version, Setting::get('popup_version'));

        $this->save(['popup_content' => '<p>Banks are open</p>']);
        $this->assertNotSame($version, Setting::get('popup_version'));
    }

    public function test_only_admins_can_preview_a_popup_that_is_off(): void
    {
        $this->save(['popup_enabled' => '0'])->assertSessionHasNoErrors();

        $this->get('/?preview_popup=1')->assertSee('id="noticePopup"', false);
        $this->get('/')->assertDontSee('id="noticePopup"', false);

        auth()->logout();
        $this->get('/?preview_popup=1')->assertDontSee('id="noticePopup"', false);
    }
}
