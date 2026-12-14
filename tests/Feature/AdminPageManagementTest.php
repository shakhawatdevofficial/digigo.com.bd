<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@digigo.com.bd',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'user',
            'email' => 'customer@digigo.com.bd',
        ]);
    }

    public function test_admin_sidebar_displays_pages_link(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Pages');
        $response->assertSee(route('admin.pages.index'));
    }

    public function test_guest_cannot_access_admin_pages(): void
    {
        $response = $this->get(route('admin.pages.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_admin_pages(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.pages.index'));
        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_can_view_pages_index_and_stats(): void
    {
        Page::factory()->create(['title' => 'Terms of Service', 'status' => 'active']);
        Page::factory()->create(['title' => 'Draft Policy', 'status' => 'inactive']);

        $response = $this->actingAs($this->admin)->get(route('admin.pages.index'));

        $response->assertStatus(200);
        $response->assertSee('Pages Management');
        $response->assertSee('Terms of Service');
        $response->assertSee('Draft Policy');
    }

    public function test_admin_can_create_page_with_details_and_auto_slug(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.pages.store'), [
            'title' => 'Refund Policy',
            'slug' => '',
            'status' => 'active',
            'details' => '<h2>Refund Terms</h2><p>Here are the refund rules.</p>',
        ]);

        $response->assertRedirect(route('admin.pages.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'title' => 'Refund Policy',
            'slug' => 'refund-policy',
            'status' => 'active',
            'details' => '<h2>Refund Terms</h2><p>Here are the refund rules.</p>',
        ]);
    }

    public function test_admin_can_edit_and_update_page(): void
    {
        $page = Page::factory()->create([
            'title' => 'Old Title',
            'slug' => 'old-title',
            'status' => 'inactive',
        ]);

        $editView = $this->actingAs($this->admin)->get(route('admin.pages.edit', $page->id));
        $editView->assertStatus(200);
        $editView->assertSee('Old Title');

        $updateResponse = $this->actingAs($this->admin)->put(route('admin.pages.update', $page->id), [
            'title' => 'Updated Privacy Policy',
            'slug' => 'privacy-policy',
            'status' => 'active',
            'details' => '<p>Updated privacy terms details.</p>',
        ]);

        $updateResponse->assertRedirect(route('admin.pages.index'));
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'title' => 'Updated Privacy Policy',
            'slug' => 'privacy-policy',
            'status' => 'active',
            'details' => '<p>Updated privacy terms details.</p>',
        ]);
    }

    public function test_admin_can_toggle_page_status(): void
    {
        $page = Page::factory()->create(['status' => 'active']);

        $response = $this->actingAs($this->admin)->post(route('admin.pages.toggle-status', $page->id));

        $response->assertRedirect();
        $this->assertEquals('inactive', $page->fresh()->status);

        $response2 = $this->actingAs($this->admin)->post(route('admin.pages.toggle-status', $page->id));
        $this->assertEquals('active', $page->fresh()->status);
    }

    public function test_admin_can_delete_page(): void
    {
        $page = Page::factory()->create(['title' => 'Obsolete Page']);

        $response = $this->actingAs($this->admin)->delete(route('admin.pages.destroy', $page->id));

        $response->assertRedirect(route('admin.pages.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('pages', [
            'id' => $page->id,
        ]);
    }

    public function test_public_user_can_view_active_page(): void
    {
        $page = Page::factory()->create([
            'title' => 'Delivery Policy',
            'slug' => 'delivery-policy',
            'status' => 'active',
            'details' => '<p>Express shipping available nationwide.</p>',
        ]);

        $response = $this->get(route('page.show', 'delivery-policy'));

        $response->assertStatus(200);
        $response->assertSee('Delivery Policy');
        $response->assertSee('Express shipping available nationwide.');
    }

    public function test_inactive_page_returns_404_for_public(): void
    {
        Page::factory()->create([
            'title' => 'Hidden Draft',
            'slug' => 'hidden-draft',
            'status' => 'inactive',
        ]);

        $response = $this->get(route('page.show', 'hidden-draft'));
        $response->assertStatus(404);
    }
}
