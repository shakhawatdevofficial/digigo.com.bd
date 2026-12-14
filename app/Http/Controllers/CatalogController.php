<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Display the public product catalog page.
     */
    public function index(Request $request): View
    {
        $query = Product::query()
            ->where('is_catalog', true)
            ->where('status', 'active')
            ->with(['category', 'brand', 'plans']);

        // Optional category filtering
        if ($categorySlug = $request->input('category')) {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        // Optional search query
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $catalogProducts = $query->latest()->paginate(12)->withQueryString();

        // Top showcase products for hero pedestal (fallback to latest catalog or digital products)
        $heroProducts = Product::where('is_catalog', true)
            ->where('status', 'active')
            ->take(5)
            ->get();

        if ($heroProducts->isEmpty()) {
            $heroProducts = Product::where('status', 'active')
                ->where('product_type', 'digital')
                ->take(5)
                ->get();
        }

        $categories = Category::where('status', 'active')
            ->has('products')
            ->orderBy('name')
            ->get();

        return view('catalog.index', compact('catalogProducts', 'heroProducts', 'categories'));
    }

    /**
     * Display the dedicated catalog product detail page.
     */
    public function show(string $slug): View
    {
        $product = Product::with(['category', 'brand', 'plans', 'reviews.user'])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $defaultPlan = $product->plans->where('is_default', true)->first() ?: $product->plans->first();
        $effectivePrice = $defaultPlan ? $defaultPlan->effective_price : $product->effective_price;
        $oldPrice = $defaultPlan ? ($defaultPlan->sale_price ? $defaultPlan->price : null) : ($product->sale_price ? $product->price : null);

        return view('catalog.show', compact('product', 'defaultPlan', 'effectivePrice', 'oldPrice'));
    }
}
