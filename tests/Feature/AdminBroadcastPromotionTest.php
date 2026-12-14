<?php

namespace Tests\Feature;

use App\Jobs\SendBroadcastCampaignJob;
use App\Mail\BroadcastPromotionalMail;
use App\Models\BroadcastCampaign;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminBroadcastPromotionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@digigo.test',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'user',
            'email' => 'customer@digigo.test',
        ]);

        $category = Category::factory()->create(['name' => 'AI Tools']);

        $this->product = Product::factory()->create([
            'name' => 'ChatGPT Pro Subscription',
            'category_id' => $category->id,
            'price' => 3000,
            'sale_price' => 2500,
            'product_type' => 'digital',
        ]);
    }

    public function test_guest_cannot_access_broadcast_routes(): void
    {
        $response = $this->get(route('admin.broadcasts.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_broadcast_routes(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.broadcasts.index'));
        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_can_view_broadcast_index_and_create_pages(): void
    {
        Subscriber::factory()->create(['status' => 'active']);

        $responseIndex = $this->actingAs($this->admin)->get(route('admin.broadcasts.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee('Promotional Broadcasts');

        $responseCreate = $this->actingAs($this->admin)->get(route('admin.broadcasts.create'));
        $responseCreate->assertOk();
        $responseCreate->assertSee('New Promotional Broadcast');
        $responseCreate->assertSee('ChatGPT Pro Subscription');
    }

    public function test_admin_can_preview_broadcast_via_ajax(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.broadcasts.preview'), [
            'channel' => 'both',
            'title' => 'Flash Sale 50% Off Today!',
            'short_description' => 'Limited time discounts on selected AI tools.',
            'description' => '<p>Special promotional discounts for all valued customers.</p>',
            'product_ids' => [$this->product->id],
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'title' => 'Flash Sale 50% Off Today!',
            'short_description' => 'Limited time discounts on selected AI tools.',
            'channel' => 'both',
        ]);

        $this->assertStringContainsString('ChatGPT Pro Subscription', $response->json('email_html'));
    }

    public function test_admin_can_store_broadcast_and_dispatch_queue_job(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.broadcasts.store'), [
            'channel' => 'both',
            'target_audience' => 'subscribers',
            'title' => 'Huge Weekend Discount!',
            'short_description' => 'Save on genuine software.',
            'description' => '<p>Get top trending digital licenses now.</p>',
            'product_ids' => [$this->product->id],
            'email_delay' => 'random_1_5',
        ]);

        $response->assertRedirect(route('admin.broadcasts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('broadcast_campaigns', [
            'title' => 'Huge Weekend Discount!',
            'channel' => 'both',
            'target_audience' => 'subscribers',
            'email_delay' => 'random_1_5',
            'status' => 'queued',
        ]);

        Queue::assertPushed(SendBroadcastCampaignJob::class);
    }

    public function test_admin_can_create_broadcast_without_description(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.broadcasts.store'), [
            'channel' => 'email',
            'target_audience' => 'subscribers',
            'title' => 'Only Title And Products Deal',
            'short_description' => 'Short overview without full description',
            'description' => null,
            'action_url' => 'https://example.com/special',
            'product_ids' => [$this->product->id],
            'email_delay' => '5',
        ]);

        $response->assertRedirect(route('admin.broadcasts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('broadcast_campaigns', [
            'title' => 'Only Title And Products Deal',
            'description' => null,
            'action_url' => 'https://example.com/special',
        ]);
    }

    public function test_admin_can_preview_broadcast_with_multiple_products(): void
    {
        $prod2 = Product::factory()->create([
            'name' => 'Canva Pro Annual License',
            'category_id' => $this->product->category_id,
            'price' => 1500,
            'product_type' => 'digital',
        ]);

        $prod3 = Product::factory()->create([
            'name' => 'Grammarly Premium 1 Year',
            'category_id' => $this->product->category_id,
            'price' => 2200,
            'product_type' => 'digital',
        ]);

        $prod4 = Product::factory()->create([
            'name' => 'TradingView Essential Plan',
            'category_id' => $this->product->category_id,
            'price' => 4500,
            'product_type' => 'digital',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.broadcasts.preview'), [
            'title' => 'Flash Sale Today!',
            'short_description' => 'Huge discounts on subscriptions',
            'description' => '<h1 class="ql-align-center">Exclusive Deals</h1><p class="ql-align-center">Limited quantities</p>',
            'channel' => 'both',
            'action_url' => 'https://digigo.test/deals',
            'product_ids' => [$this->product->id, $prod2->id, $prod3->id, $prod4->id],
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'title' => 'Flash Sale Today!',
        ]);

        $emailHtml = $response->json('email_html');
        $this->assertStringContainsString('Flash Sale Today!', $emailHtml);
        $this->assertStringContainsString('Canva Pro Annual License', $emailHtml);
        $this->assertStringContainsString('Grammarly Premium 1 Year', $emailHtml);
        $this->assertStringContainsString('TradingView Essential Plan', $emailHtml);
        $this->assertStringContainsString('text-align: center', $emailHtml);
        $this->assertStringContainsString('table-layout: fixed', $emailHtml);
    }

    public function test_broadcast_queue_job_sends_notifications_and_emails_with_delay(): void
    {
        Mail::fake();

        // 1 active subscriber
        $sub1 = Subscriber::factory()->create([
            'email' => 'sub1@example.com',
            'status' => 'active',
        ]);

        // 1 inactive subscriber (should be skipped)
        Subscriber::factory()->create([
            'email' => 'inactive@example.com',
            'status' => 'inactive',
        ]);

        $campaign = BroadcastCampaign::create([
            'user_id' => $this->admin->id,
            'channel' => 'both',
            'target_audience' => 'subscribers',
            'title' => 'Exclusive Member Deal',
            'short_description' => 'Check our exclusive deal.',
            'description' => '<p>Amazing discounts are waiting for you.</p>',
            'product_ids' => [$this->product->id],
            'email_delay' => '2',
            'status' => 'queued',
        ]);

        $job = new SendBroadcastCampaignJob($campaign);
        $job->handle();

        // Check in-app notification created for customer without delay
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->customer->id,
            'type' => 'broadcast',
            'title' => 'Exclusive Member Deal',
        ]);

        // Check email queued for active subscriber
        Mail::assertQueued(BroadcastPromotionalMail::class, function ($mail) use ($sub1) {
            return $mail->hasTo($sub1->email);
        });

        // Check campaign updated to completed
        $this->assertEquals('completed', $campaign->fresh()->status);
        $this->assertGreaterThan(0, $campaign->fresh()->sent_count);
    }

    public function test_admin_can_view_and_delete_broadcast(): void
    {
        $campaign = BroadcastCampaign::create([
            'user_id' => $this->admin->id,
            'channel' => 'email',
            'target_audience' => 'subscribers',
            'title' => 'Past Campaign to Delete',
            'description' => '<p>Content</p>',
            'email_delay' => 'none',
            'status' => 'completed',
            'sent_count' => 10,
        ]);

        // View show page
        $showResponse = $this->actingAs($this->admin)->get(route('admin.broadcasts.show', $campaign->id));
        $showResponse->assertOk();
        $showResponse->assertSee('Past Campaign to Delete');

        // Delete campaign
        $delResponse = $this->actingAs($this->admin)->delete(route('admin.broadcasts.destroy', $campaign->id));
        $delResponse->assertRedirect(route('admin.broadcasts.index'));

        $this->assertDatabaseMissing('broadcast_campaigns', ['id' => $campaign->id]);
    }

    public function test_admin_can_store_broadcast_with_custom_delay_and_action_url(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.broadcasts.store'), [
            'channel' => 'both',
            'target_audience' => 'all',
            'title' => 'Custom Delay Campaign',
            'short_description' => 'Targeted action link campaign.',
            'description' => '<p>Special link offer.</p>',
            'action_url' => 'https://digigo.com.bd/shop/special-deal',
            'email_delay' => 'custom',
            'custom_delay_seconds' => 25,
        ]);

        $response->assertRedirect(route('admin.broadcasts.index'));

        $this->assertDatabaseHas('broadcast_campaigns', [
            'title' => 'Custom Delay Campaign',
            'action_url' => 'https://digigo.com.bd/shop/special-deal',
            'email_delay' => '25',
        ]);
    }

    public function test_job_uses_custom_action_url_for_in_app_notification(): void
    {
        Mail::fake();

        $campaign = BroadcastCampaign::create([
            'user_id' => $this->admin->id,
            'channel' => 'notification',
            'target_audience' => 'users',
            'title' => 'Direct Promo Notification',
            'short_description' => 'Click to go directly to our campaign page.',
            'description' => '<p>Direct link offer.</p>',
            'action_url' => 'https://digigo.com.bd/special-promo',
            'email_delay' => 'none',
            'status' => 'queued',
        ]);

        $job = new SendBroadcastCampaignJob($campaign);
        $job->handle();

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->customer->id,
            'type' => 'broadcast',
            'title' => 'Direct Promo Notification',
            'link' => 'https://digigo.com.bd/special-promo',
        ]);
    }
}
