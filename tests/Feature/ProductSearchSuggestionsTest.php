<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_query_returns_empty_suggestions(): void
    {
        $response = $this->getJson(route('search.suggestions', ['q' => '']));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'products' => [],
            'total' => 0,
        ]);
    }

    public function test_returns_matching_active_products_with_name_image_price_and_url(): void
    {
        $category = Category::create([
            'name' => 'Artificial Intelligence',
            'slug' => 'artificial-intelligence',
            'status' => 'active',
        ]);

        $brand = Brand::create([
            'name' => 'OpenAI',
            'slug' => 'openai',
            'status' => 'active',
        ]);

        $product = Product::create([
            'name' => 'ChatGPT Plus Subscription',
            'slug' => 'chatgpt-plus-subscription',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'product_type' => 'digital',
            'price' => 2500,
            'sale_price' => 2000,
            'status' => 'active',
            'thumbnail' => 'product_image/chatgpt.png',
        ]);

        $response = $this->getJson(route('search.suggestions', ['q' => 'ChatGPT']));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'products' => [
                '*' => [
                    'id',
                    'name',
                    'slug',
                    'url',
                    'thumbnail',
                    'price',
                    'formatted_price',
                    'old_price',
                    'formatted_old_price',
                    'category',
                    'is_in_stock',
                ],
            ],
            'total',
            'view_all_url',
        ]);

        $response->assertJson([
            'success' => true,
            'total' => 1,
            'products' => [
                [
                    'id' => $product->id,
                    'name' => 'ChatGPT Plus Subscription',
                    'slug' => 'chatgpt-plus-subscription',
                    'url' => route('product.show', 'chatgpt-plus-subscription'),
                    'price' => 2000,
                    'formatted_price' => '৳2,000',
                    'old_price' => 2500,
                    'formatted_old_price' => '৳2,500',
                    'category' => 'Artificial Intelligence',
                ],
            ],
        ]);
    }

    public function test_inactive_products_are_excluded_from_suggestions(): void
    {
        $category = Category::create([
            'name' => 'Design',
            'slug' => 'design',
            'status' => 'active',
        ]);

        Product::create([
            'name' => 'Canva Inactive Account',
            'slug' => 'canva-inactive-account',
            'category_id' => $category->id,
            'product_type' => 'digital',
            'price' => 500,
            'status' => 'inactive',
        ]);

        $response = $this->getJson(route('search.suggestions', ['q' => 'Canva']));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'products' => [],
            'total' => 0,
        ]);
    }

    public function test_clicking_suggestion_url_leads_to_product_details_page(): void
    {
        $category = Category::create([
            'name' => 'VPN Services',
            'slug' => 'vpn-services',
            'status' => 'active',
        ]);

        $product = Product::create([
            'name' => 'Surfshark VPN 1 Year',
            'slug' => 'surfshark-vpn-1-year',
            'category_id' => $category->id,
            'product_type' => 'digital',
            'price' => 1800,
            'status' => 'active',
        ]);

        $suggestionsResponse = $this->getJson(route('search.suggestions', ['q' => 'Surfshark']));
        $suggestionsResponse->assertStatus(200);
        $url = $suggestionsResponse->json('products.0.url');

        $this->assertEquals(route('product.show', $product->slug), $url);

        $pageResponse = $this->get($url);
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Surfshark VPN 1 Year');
    }
}
