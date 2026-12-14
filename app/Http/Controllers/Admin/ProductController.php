<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    /**
     * Display a listing of products with filtering.
     */
    public function index(Request $request): View
    {
        $query = Product::query()->with(['category', 'brand', 'plans']);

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

        if ($brandId = $request->input('brand_id')) {
            $query->where('brand_id', $brandId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($request->filled('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        // Count metrics for header cards
        $metrics = [
            'total' => Product::count(),
            'physical' => Product::where('product_type', 'physical')->count(),
            'digital' => Product::where('product_type', 'digital')->count(),
            'low_stock' => Product::where('product_type', 'physical')->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
        ];

        return view('admin.products.index', compact('products', 'categories', 'brands', 'metrics'));
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products.create', compact('categories', 'brands'));
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['has_plans'] = $request->boolean('has_plans');

        // Generate unique slug
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        } else {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        $baseSlug = $validated['slug'];
        $count = 1;
        while (Product::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$baseSlug}-{$count}";
            $count++;
        }

        // Clean features array
        if (! empty($validated['features']) && is_array($validated['features'])) {
            $validated['features'] = array_values(array_filter(array_map('trim', $validated['features'])));
        } else {
            $validated['features'] = null;
        }

        // Handle thumbnail upload
        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('products/thumbnails', 'public');
        }

        // Handle gallery images upload
        if ($request->hasFile('gallery')) {
            $galleryPaths = [];
            foreach ($request->file('gallery') as $image) {
                $galleryPaths[] = $image->store('products/gallery', 'public');
            }
            $validated['gallery'] = $galleryPaths;
        } else {
            $validated['gallery'] = null;
        }

        // Handle digital file upload
        if ($request->hasFile('download_file')) {
            $validated['download_file'] = $request->file('download_file')->store('products/digital_files', 'public');
        }

        $plansData = $request->input('plans', []);

        DB::transaction(function () use ($validated, $plansData) {
            $product = Product::create($validated);

            // If digital product with multiple subscription plans
            if ($product->isDigital() && $product->has_plans && ! empty($plansData) && is_array($plansData)) {
                $sort = 0;
                foreach ($plansData as $plan) {
                    if (empty($plan['name']) || ! isset($plan['price'])) {
                        continue;
                    }
                    ProductPlan::create([
                        'product_id' => $product->id,
                        'name' => $plan['name'],
                        'validity' => $plan['validity'] ?? null,
                        'price' => $plan['price'],
                        'sale_price' => ! empty($plan['sale_price']) ? $plan['sale_price'] : null,
                        'stock_quantity' => $plan['stock_quantity'] ?? 0,
                        'sku' => $plan['sku'] ?? null,
                        'is_default' => ! empty($plan['is_default']),
                        'sort_order' => $sort++,
                    ]);
                }
            }
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        $product->load('plans');
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories', 'brands'));
    }

    /**
     * Update the specified product in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['has_plans'] = $request->boolean('has_plans');

        // Generate unique slug except current
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        } else {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        $baseSlug = $validated['slug'];
        $count = 1;
        while (Product::where('slug', $validated['slug'])->where('id', '!=', $product->id)->exists()) {
            $validated['slug'] = "{$baseSlug}-{$count}";
            $count++;
        }

        // Clean features array
        if (! empty($validated['features']) && is_array($validated['features'])) {
            $validated['features'] = array_values(array_filter(array_map('trim', $validated['features'])));
        } else {
            $validated['features'] = null;
        }

        // Handle thumbnail update
        if ($request->hasFile('thumbnail')) {
            if ($product->thumbnail && Storage::disk('public')->exists($product->thumbnail)) {
                Storage::disk('public')->delete($product->thumbnail);
            }
            $validated['thumbnail'] = $request->file('thumbnail')->store('products/thumbnails', 'public');
        }

        // Handle gallery updates & removals
        $existingGallery = is_array($product->gallery) ? $product->gallery : [];
        if ($request->filled('remove_gallery_images')) {
            $toRemove = (array) $request->input('remove_gallery_images');
            foreach ($toRemove as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
            $existingGallery = array_values(array_diff($existingGallery, $toRemove));
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $image) {
                $existingGallery[] = $image->store('products/gallery', 'public');
            }
        }
        $validated['gallery'] = ! empty($existingGallery) ? $existingGallery : null;

        // Handle digital download file update
        if ($request->hasFile('download_file')) {
            if ($product->download_file && Storage::disk('public')->exists($product->download_file)) {
                Storage::disk('public')->delete($product->download_file);
            }
            $validated['download_file'] = $request->file('download_file')->store('products/digital_files', 'public');
        }

        $plansData = $request->input('plans', []);

        DB::transaction(function () use ($product, $validated, $plansData) {
            $product->update($validated);

            // Sync subscription plans
            if ($product->isDigital() && $product->has_plans) {
                $keptPlanIds = [];
                $sort = 0;

                foreach ($plansData as $plan) {
                    if (empty($plan['name']) || ! isset($plan['price'])) {
                        continue;
                    }

                    $planAttributes = [
                        'name' => $plan['name'],
                        'validity' => $plan['validity'] ?? null,
                        'price' => $plan['price'],
                        'sale_price' => ! empty($plan['sale_price']) ? $plan['sale_price'] : null,
                        'stock_quantity' => $plan['stock_quantity'] ?? 0,
                        'sku' => $plan['sku'] ?? null,
                        'is_default' => ! empty($plan['is_default']),
                        'sort_order' => $sort++,
                    ];

                    if (! empty($plan['id'])) {
                        $existingPlan = ProductPlan::where('product_id', $product->id)->where('id', $plan['id'])->first();
                        if ($existingPlan) {
                            $existingPlan->update($planAttributes);
                            $keptPlanIds[] = $existingPlan->id;

                            continue;
                        }
                    }

                    $newPlan = $product->plans()->create($planAttributes);
                    $keptPlanIds[] = $newPlan->id;
                }

                // Delete plans that were removed by admin
                $product->plans()->whereNotIn('id', $keptPlanIds)->delete();
            } else {
                // If has_plans was toggled off or product type is physical, remove any plans
                $product->plans()->delete();
            }
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        // Delete thumbnail
        if ($product->thumbnail && Storage::disk('public')->exists($product->thumbnail)) {
            Storage::disk('public')->delete($product->thumbnail);
        }

        // Delete gallery images
        if (is_array($product->gallery)) {
            foreach ($product->gallery as $galleryImage) {
                if (Storage::disk('public')->exists($galleryImage)) {
                    Storage::disk('public')->delete($galleryImage);
                }
            }
        }

        // Delete downloadable file
        if ($product->download_file && Storage::disk('public')->exists($product->download_file)) {
            Storage::disk('public')->delete($product->download_file);
        }

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    /**
     * Export products catalog to CSV / Excel compatible format.
     */
    public function export(Request $request): StreamedResponse
    {
        $query = Product::query()->with(['category', 'brand', 'plans']);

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

        if ($brandId = $request->input('brand_id')) {
            $query->where('brand_id', $brandId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $products = $query->latest()->get();

        $filename = 'products_catalog_'.now()->format('Y_m_d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($products) {
            $handle = fopen('php://output', 'w');
            // Add UTF-8 BOM for Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'Product Name',
                'Slug',
                'SKU',
                'Type',
                'Category',
                'Brand',
                'Regular Price (BDT)',
                'Sale Price (BDT)',
                'Effective Price (BDT)',
                'Stock Quantity',
                'Low Stock Alert Threshold',
                'Status',
                'Is Featured',
                'Has Plans',
                'Plans Count',
                'Plans List',
                'Digital Delivery Type',
                'Validity',
                'Rating',
                'Reviews Count',
                'Created At',
            ]);

            foreach ($products as $prod) {
                $plansList = $prod->plans->map(function ($plan) {
                    return "{$plan->name} (BDT {$plan->price})";
                })->join(' | ');

                fputcsv($handle, [
                    $prod->id,
                    $prod->name,
                    $prod->slug,
                    $prod->sku ?? 'N/A',
                    strtoupper($prod->product_type),
                    $prod->category->name ?? 'Uncategorized',
                    $prod->brand->name ?? 'N/A',
                    $prod->price,
                    $prod->sale_price ?? 'N/A',
                    $prod->effective_price,
                    $prod->stock_quantity ?? 0,
                    $prod->low_stock_threshold ?? 5,
                    strtoupper($prod->status),
                    $prod->is_featured ? 'Yes' : 'No',
                    $prod->has_plans ? 'Yes' : 'No',
                    $prod->plans->count(),
                    $plansList ?: 'N/A',
                    $prod->digital_delivery_type ? str_replace('_', ' ', $prod->digital_delivery_type) : 'N/A',
                    $prod->default_validity ?? 'N/A',
                    $prod->rating ?? 0,
                    $prod->reviews_count ?? 0,
                    $prod->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Download a sample CSV template for bulk product import.
     */
    public function downloadImportTemplate(): StreamedResponse
    {
        $filename = 'products_import_template.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'name',
                'product_type',
                'category',
                'brand',
                'price',
                'sale_price',
                'cost_price',
                'sku',
                'stock_quantity',
                'low_stock_threshold',
                'status',
                'is_featured',
                'short_description',
                'description',
                'features',
                'thumbnail_url',
                'gallery_urls',
                'digital_delivery_type',
                'default_validity',
                'download_link',
                'shipping_charge',
                'weight',
                'dimensions',
                'color',
                'warranty_period',
            ]);

            // Sample Physical Product Row
            fputcsv($handle, [
                'Wireless Mechanical Keyboard',
                'physical',
                'Gadgets & Accessories',
                'Logitech',
                '4500',
                '3990',
                '3000',
                'KB-WL-001',
                '25',
                '5',
                'active',
                'yes',
                'Compact 75% wireless mechanical keyboard with RGB.',
                'Full product description goes here.',
                'Bluetooth 5.1 | Hot-swappable | RGB Backlight',
                'https://via.placeholder.com/600x600.png?text=Main+Image',
                'https://via.placeholder.com/600x600.png?text=Gallery+1 | https://via.placeholder.com/600x600.png?text=Gallery+2',
                '',
                '',
                '',
                '80',
                '750g',
                '31x12x4 cm',
                'Matte Black',
                '1 Year Official Warranty',
            ]);

            // Sample Digital Product Row
            fputcsv($handle, [
                'Canva Pro 1 Year',
                'digital',
                'Design & Creative',
                'Canva',
                '1200',
                '799',
                '400',
                'DIGI-CANVA-1Y',
                '999',
                '5',
                'active',
                'no',
                '1 Year Canva Pro team invite on your personal email.',
                'Full digital product description goes here.',
                'Instant Activation | All Pro Templates | Background Remover',
                'https://via.placeholder.com/600x600.png?text=Canva+Pro',
                'https://via.placeholder.com/600x600.png?text=Canva+1, https://via.placeholder.com/600x600.png?text=Canva+2',
                'credentials',
                '1 Year',
                '',
                '',
                '',
                '',
                '',
                '',
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Bulk import products from an uploaded CSV file.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        // Allow extra execution time for downloading remote product images
        @set_time_limit(300);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Unable to open the uploaded CSV file.');
        }

        $rawHeaders = fgetcsv($handle);
        if (! $rawHeaders) {
            fclose($handle);

            return redirect()->route('admin.products.index')
                ->with('error', 'The uploaded CSV file is empty.');
        }

        // Strip UTF-8 BOM from first header if present and normalize header names
        $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', $rawHeaders[0]);
        $headers = array_map(function ($header) {
            return strtolower(trim(str_replace([' ', '-'], '_', (string) $header)));
        }, $rawHeaders);

        $importedCount = 0;
        $skippedCount = 0;

        while (($row = fgetcsv($handle)) !== false) {
            // Skip completely blank lines
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $data = [];
            foreach ($headers as $index => $key) {
                $data[$key] = isset($row[$index]) ? trim((string) $row[$index]) : '';
            }

            $name = $data['name'] ?? ($data['product_name'] ?? '');
            $priceRaw = $data['price'] ?? ($data['regular_price'] ?? '');

            if ($name === '' || $priceRaw === '' || ! is_numeric($priceRaw)) {
                $skippedCount++;

                continue;
            }

            $productType = strtolower($data['product_type'] ?? ($data['type'] ?? 'physical'));
            if (! in_array($productType, ['physical', 'digital'], true)) {
                $productType = 'physical';
            }

            // Generate unique slug
            $baseSlug = Str::slug($name) ?: 'product';
            $slug = $baseSlug;
            $count = 1;
            while (Product::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$count}";
                $count++;
            }

            // Resolve or create Category
            $categoryId = null;
            $categoryName = $data['category'] ?? '';
            if ($categoryName !== '') {
                $category = Category::where('name', $categoryName)
                    ->orWhere('slug', Str::slug($categoryName))
                    ->first();

                if (! $category) {
                    $catSlug = Str::slug($categoryName) ?: 'category';
                    $catBase = $catSlug;
                    $catIdx = 1;
                    while (Category::where('slug', $catSlug)->exists()) {
                        $catSlug = "{$catBase}-{$catIdx}";
                        $catIdx++;
                    }
                    $category = Category::create([
                        'name' => $categoryName,
                        'slug' => $catSlug,
                        'is_active' => true,
                    ]);
                }
                $categoryId = $category->id;
            }

            // Resolve or create Brand
            $brandId = null;
            $brandName = $data['brand'] ?? '';
            if ($brandName !== '') {
                $brand = Brand::where('name', $brandName)
                    ->orWhere('slug', Str::slug($brandName))
                    ->first();

                if (! $brand) {
                    $brandSlug = Str::slug($brandName) ?: 'brand';
                    $brandBase = $brandSlug;
                    $brandIdx = 1;
                    while (Brand::where('slug', $brandSlug)->exists()) {
                        $brandSlug = "{$brandBase}-{$brandIdx}";
                        $brandIdx++;
                    }
                    $brand = Brand::create([
                        'name' => $brandName,
                        'slug' => $brandSlug,
                        'is_active' => true,
                    ]);
                }
                $brandId = $brand->id;
            }

            // Parse features (pipe or comma separated)
            $features = null;
            if (! empty($data['features'])) {
                $delimiter = str_contains($data['features'], '|') ? '|' : ',';
                $features = array_values(array_filter(array_map('trim', explode($delimiter, $data['features']))));
            }

            // Download Main Thumbnail Image from URL
            $thumbnailUrl = $data['thumbnail_url'] ?? ($data['image_url'] ?? ($data['thumbnail'] ?? ''));
            $thumbnailPath = $this->downloadImageFromUrl($thumbnailUrl, 'products/thumbnails');

            // Download Additional / Gallery Images from URLs
            $galleryPaths = [];
            $galleryRaw = $data['gallery_urls'] ?? ($data['additional_images'] ?? ($data['gallery'] ?? ''));
            if ($galleryRaw !== '') {
                $urls = preg_split('/[|,]+/', $galleryRaw);
                if (is_array($urls)) {
                    foreach ($urls as $url) {
                        $url = trim($url);
                        if ($url === '') {
                            continue;
                        }
                        $downloaded = $this->downloadImageFromUrl($url, 'products/gallery');
                        if ($downloaded !== null) {
                            $galleryPaths[] = $downloaded;
                        }
                    }
                }
            }

            $status = strtolower($data['status'] ?? 'active');
            if (! in_array($status, ['active', 'draft', 'inactive'], true)) {
                $status = 'active';
            }

            $isFeatured = in_array(strtolower($data['is_featured'] ?? ''), ['1', 'true', 'yes', 'y'], true);

            Product::create([
                'name' => $name,
                'slug' => $slug,
                'product_type' => $productType,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'thumbnail' => $thumbnailPath,
                'gallery' => ! empty($galleryPaths) ? $galleryPaths : null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'features' => $features,
                'price' => (float) $priceRaw,
                'sale_price' => isset($data['sale_price']) && is_numeric($data['sale_price']) ? (float) $data['sale_price'] : null,
                'cost_price' => isset($data['cost_price']) && is_numeric($data['cost_price']) ? (float) $data['cost_price'] : null,
                'sku' => ($data['sku'] ?? '') !== '' ? $data['sku'] : null,
                'stock_quantity' => isset($data['stock_quantity']) && is_numeric($data['stock_quantity']) ? (int) $data['stock_quantity'] : 0,
                'low_stock_threshold' => isset($data['low_stock_threshold']) && is_numeric($data['low_stock_threshold']) ? (int) $data['low_stock_threshold'] : 5,
                'status' => $status,
                'is_featured' => $isFeatured,
                'digital_delivery_type' => $productType === 'digital' && ($data['digital_delivery_type'] ?? '') !== '' ? $data['digital_delivery_type'] : null,
                'default_validity' => $productType === 'digital' && ($data['default_validity'] ?? '') !== '' ? $data['default_validity'] : null,
                'download_link' => $productType === 'digital' && ($data['download_link'] ?? '') !== '' ? $data['download_link'] : null,
                'shipping_charge' => isset($data['shipping_charge']) && is_numeric($data['shipping_charge']) ? (float) $data['shipping_charge'] : null,
                'weight' => ($data['weight'] ?? '') !== '' ? $data['weight'] : null,
                'dimensions' => ($data['dimensions'] ?? '') !== '' ? $data['dimensions'] : null,
                'color' => ($data['color'] ?? '') !== '' ? $data['color'] : null,
                'warranty_period' => ($data['warranty_period'] ?? '') !== '' ? $data['warranty_period'] : null,
                'has_plans' => false,
            ]);

            $importedCount++;
        }

        fclose($handle);

        $message = "{$importedCount} product(s) imported successfully.";
        if ($skippedCount > 0) {
            $message .= " {$skippedCount} row(s) were skipped due to missing name or invalid price.";
        }

        return redirect()->route('admin.products.index')->with('success', $message);
    }

    /**
     * Download an image from a remote URL and store it on the public disk.
     */
    private function downloadImageFromUrl(?string $url, string $directory): ?string
    {
        if (empty($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        try {
            $response = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ])
                ->get($url);

            if (! $response->successful()) {
                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            $extensionMap = [
                'image/jpeg' => 'jpg',
                'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];

            $extension = null;
            foreach ($extensionMap as $mime => $ext) {
                if (str_contains($contentType, $mime)) {
                    $extension = $ext;

                    break;
                }
            }

            if ($extension === null) {
                $pathExt = strtolower((string) pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                if (in_array($pathExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $extension = $pathExt === 'jpeg' ? 'jpg' : $pathExt;
                } else {
                    $extension = 'jpg';
                }
            }

            $filename = Str::random(40).'.'.$extension;
            $storagePath = "{$directory}/{$filename}";

            Storage::disk('public')->put($storagePath, $response->body());

            return $storagePath;
        } catch (\Throwable $e) {
            Log::warning('Bulk product import failed to download image.', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
