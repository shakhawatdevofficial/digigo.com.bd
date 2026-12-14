<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminSubscriberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_subscriber_management(): void
    {
        $response = $this->get(route('admin.subscribers.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_subscriber_management(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get(route('admin.subscribers.index'));

        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_can_view_and_search_subscribers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Subscriber::factory()->create(['email' => 'alpha@digigo.test', 'status' => 'active']);
        Subscriber::factory()->create(['email' => 'beta@digigo.test', 'status' => 'inactive']);

        $response = $this->actingAs($admin)->get(route('admin.subscribers.index'));

        $response->assertOk();
        $response->assertSee('alpha@digigo.test');
        $response->assertSee('beta@digigo.test');

        // Test search filter
        $searchResponse = $this->actingAs($admin)->get(route('admin.subscribers.index', ['search' => 'alpha']));
        $searchResponse->assertOk();
        $searchResponse->assertSee('alpha@digigo.test');
        $searchResponse->assertDontSee('beta@digigo.test');
    }

    public function test_admin_can_toggle_subscriber_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subscriber = Subscriber::factory()->create(['status' => 'active']);

        $response = $this->actingAs($admin)->post(route('admin.subscribers.toggle-status', $subscriber->id));

        $response->assertRedirect();
        $this->assertEquals('inactive', $subscriber->fresh()->status);

        $response2 = $this->actingAs($admin)->post(route('admin.subscribers.toggle-status', $subscriber->id));
        $response2->assertRedirect();
        $this->assertEquals('active', $subscriber->fresh()->status);
    }

    public function test_admin_can_delete_subscriber(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subscriber = Subscriber::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.subscribers.destroy', $subscriber->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('subscribers', ['id' => $subscriber->id]);
    }

    public function test_sidebar_displays_only_active_subscribers_count(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Create 2 active and 3 inactive subscribers
        Subscriber::factory()->count(2)->create(['status' => 'active']);
        Subscriber::factory()->count(3)->create(['status' => 'inactive']);

        Cache::forget('admin_sidebar_counts');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // View shared counts should have subscribers = 2 (active only)
        $sidebarCounts = $response->viewData('adminSidebarCounts');
        $this->assertNotNull($sidebarCounts);
        $this->assertEquals(2, $sidebarCounts['subscribers']);
    }
}
