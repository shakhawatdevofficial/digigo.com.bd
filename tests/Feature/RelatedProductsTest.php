<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatedProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_shows_several_digital_related_products_with_plan_prices(): void
    {
        $category = Category::create(['name' => 'Streaming', 'slug' => 'streaming', 'status' => 'active']);

        foreach (['one', 'two', 'three'] as $slug) {
            $product = Product::create([
                'category_id' => $category->id,
                'name' => "Screen {$slug}",
                'slug' => "screen-{$slug}",
                'price' => 500,
                'status' => 'active',
                'product_type' => 'digital',
            ]);
            $product->plans()->create(['name' => '1 Month', 'price' => 321]);
        }

        $this->get(route('product.show', 'screen-one'))
            ->assertOk()
            ->assertSee('Screen two')
            ->assertSee('Screen three')
            ->assertSee('321');
    }
}
