<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Display a listing of products that are in the catalog.
     */
    public function index(Request $request): View
    {
        $query = Product::query()
            ->where('is_catalog', true)
            ->with(['category', 'brand', 'plans']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($productType = $request->input('product_type')) {
            $query->where('product_type', $productType);
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        $metrics = [
            'catalog_total' => Product::where('is_catalog', true)->count(),
            'catalog_physical' => Product::where('is_catalog', true)->where('product_type', 'physical')->count(),
            'catalog_digital' => Product::where('is_catalog', true)->where('product_type', 'digital')->count(),
            'all_products' => Product::count(),
        ];

        return view('admin.catalog.index', compact('products', 'categories', 'brands', 'metrics'));
    }

    /**
     * Show the page to add products to the catalog (with live search & switch toggle).
     */
    public function create(Request $request): View
    {
        $query = Product::query()->with(['category', 'brand']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($productType = $request->input('product_type')) {
            $query->where('product_type', $productType);
        }

        if ($catalogStatus = $request->input('catalog_status')) {
            if ($catalogStatus === 'in_catalog') {
                $query->where('is_catalog', true);
            } elseif ($catalogStatus === 'not_in_catalog') {
                $query->where('is_catalog', false);
            }
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        $metrics = [
            'in_catalog' => Product::where('is_catalog', true)->count(),
            'total' => Product::count(),
        ];

        return view('admin.catalog.create', compact('products', 'categories', 'metrics'));
    }

    /**
     * AJAX live search endpoint for adding products to catalog.
     */
    public function search(Request $request): JsonResponse
    {
        $query = Product::query()->with(['category', 'brand']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($productType = $request->input('product_type')) {
            $query->where('product_type', $productType);
        }

        if ($catalogStatus = $request->input('catalog_status')) {
            if ($catalogStatus === 'in_catalog') {
                $query->where('is_catalog', true);
            } elseif ($catalogStatus === 'not_in_catalog') {
                $query->where('is_catalog', false);
            }
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        $html = view('admin.catalog.partials.product_rows', compact('products'))->render();
        $paginationHtml = $products->hasPages() ? $products->links()->render() : '';

        return response()->json([
            'success' => true,
            'html' => $html,
            'pagination' => $paginationHtml,
            'total' => $products->total(),
            'in_catalog_count' => Product::where('is_catalog', true)->count(),
        ]);
    }

    /**
     * Toggle the is_catalog status of a product (AJAX switch supported).
     */
    public function toggle(Product $product, Request $request): RedirectResponse|JsonResponse
    {
        if ($request->has('is_catalog')) {
            $product->is_catalog = $request->boolean('is_catalog');
        } else {
            $product->is_catalog = ! $product->is_catalog;
        }

        $product->save();

        Cache::forget('admin_sidebar_counts');

        $message = $product->is_catalog
            ? "'{$product->name}' added to catalog successfully."
            : "'{$product->name}' removed from catalog.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_catalog' => (bool) $product->is_catalog,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'catalog_count' => Product::where('is_catalog', true)->count(),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}

