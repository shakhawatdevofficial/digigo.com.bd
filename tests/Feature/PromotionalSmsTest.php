<?php

namespace Tests\Feature;

use App\Jobs\ProcessPromotionalSmsCampaign;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PromotionalSmsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_view_sms_promotions_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.sms.index'));

        $response->assertStatus(200);
        $response->assertSee('SMS Promotion Engine');
        $response->assertSee('Recipients Preview');
    }

    public function test_admin_can_download_sample_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.sms.download-template'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_can_fetch_recipients_preview_for_all_customers(): void
    {
        $this->admin->update(['phone' => null]);
        $customer = User::factory()->create([
            'role' => 'user',
            'phone' => '01712345678',
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('admin.sms.preview-recipients', ['recipient_type' => 'all_customers']));

        $response->assertStatus(200);
        $response->assertJsonStructure(['count', 'numbers', 'total_preview']);
        $this->assertContains('8801712345678', $response->json('numbers'));
    }

    public function test_admin_can_queue_promotional_sms_campaign(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.sms.send'), [
            'title' => 'Flash Sale 50% Off',
            'recipient_type' => 'custom',
            'custom_numbers' => '01712345678, 01812345678',
            'message' => 'Hello customer, discount for you!',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('sms_campaigns', [
            'title' => 'Flash Sale 50% Off',
            'total_recipients' => 2,
            'recipient_type' => 'custom',
        ]);

        Queue::assertPushed(ProcessPromotionalSmsCampaign::class);
    }
}
