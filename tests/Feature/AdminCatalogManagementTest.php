<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->user = User::factory()->create([
            'role' => 'user',
            'status' => 'active',
        ]);
    }

    public function test_guests_cannot_access_catalog(): void
    {
        $response = $this->get(route('admin.catalog.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_regular_users_cannot_access_catalog(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.catalog.index'));
        $response->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_can_view_catalog_index(): void
    {
        $catalogProduct = Product::factory()->create([
            'name' => 'Netflix Premium Account',
            'is_catalog' => true,
        ]);

        $nonCatalogProduct = Product::factory()->create([
            'name' => 'Random Keyboard',
            'is_catalog' => false,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.catalog.index'));

        $response->assertOk();
        $response->assertSee('Netflix Premium Account');
        $response->assertDontSee('Random Keyboard');
    }

    public function test_admin_can_view_add_to_catalog_page(): void
    {
        Product::factory()->create(['name' => 'Spotify Family', 'is_catalog' => false]);

        $response = $this->actingAs($this->admin)->get(route('admin.catalog.create'));

        $response->assertOk();
        $response->assertSee('Add Products to Catalog');
        $response->assertSee('Spotify Family');
    }

    public function test_admin_can_search_products_via_ajax(): void
    {
        Product::factory()->create(['name' => 'Adobe Creative Cloud', 'is_catalog' => false]);
        Product::factory()->create(['name' => 'Steam Gift Card', 'is_catalog' => false]);

        $response = $this->actingAs($this->admin)->getJson(route('admin.catalog.search', [
            'search' => 'Adobe',
        ]));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'total' => 1,
        ]);
        $this->assertStringContainsString('Adobe Creative Cloud', $response->json('html'));
        $this->assertStringNotContainsString('Steam Gift Card', $response->json('html'));
    }

    public function test_admin_can_toggle_product_into_catalog_via_ajax(): void
    {
        $product = Product::factory()->create([
            'name' => 'ChatGPT Plus Subscription',
            'is_catalog' => false,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.catalog.toggle', $product), [
            'is_catalog' => true,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_catalog' => true,
            'catalog_count' => 1,
        ]);

        $this->assertTrue($product->fresh()->is_catalog);
    }

    public function test_admin_can_toggle_product_out_of_catalog_via_ajax(): void
    {
        $product = Product::factory()->create([
            'name' => 'Midjourney Pro Account',
            'is_catalog' => true,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.catalog.toggle', $product), [
            'is_catalog' => false,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_catalog' => false,
            'catalog_count' => 0,
        ]);

        $this->assertFalse($product->fresh()->is_catalog);
    }

    public function test_public_user_can_view_catalog_page(): void
    {
        Product::factory()->create([
            'name' => 'Canva Pro Annual License',
            'status' => 'active',
            'is_catalog' => true,
        ]);

        $response = $this->get(route('catalog'));

        $response->assertOk();
        $response->assertSee('Product');
        $response->assertSee('Catalog');
        $response->assertSee('Canva Pro Annual License');
    }

    public function test_public_user_can_view_catalog_product_detail_page(): void
    {
        $product = Product::factory()->create([
            'name' => 'Elementor Pro Agency License',
            'slug' => 'elementor-pro-agency-license',
            'status' => 'active',
            'is_catalog' => true,
            'description' => '<p>Special WordPress Page Builder License with <strong>Unlimited Features</strong>.</p>',
            'price' => 1020,
        ]);

        $response = $this->get(route('catalog.product.show', $product->slug));

        $response->assertOk();
        $response->assertSee('Elementor Pro Agency License');
        $response->assertSee('Back to Catalog');
        $response->assertSee('Buy Now');
        $response->assertSee('Special WordPress Page Builder License', false);
        $response->assertSee('<strong>Unlimited Features</strong>', false);
    }

    public function test_inactive_product_returns_404_on_catalog_detail(): void
    {
        $product = Product::factory()->create([
            'name' => 'Inactive Software',
            'slug' => 'inactive-software',
            'status' => 'inactive',
            'is_catalog' => true,
        ]);

        $response = $this->get(route('catalog.product.show', $product->slug));

        $response->assertNotFound();
    }
}
