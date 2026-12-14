@extends('layouts.admin')

@section('title', 'Product Catalog - DigiGo')

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
            <i class="fa-solid fa-rectangle-list text-brand-600 dark:text-brand-400 text-2xl"></i>
            <span>Product Catalog</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Manage all products designated for your store's featured catalog.
        </p>
    </div>

    <div class="flex items-center gap-2.5">
        <a href="{{ route('admin.catalog.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-800 hover:bg-brand-700 text-white dark:bg-brand-600 dark:hover:bg-brand-700 text-sm font-semibold rounded-lg shadow-sm transition cursor-pointer">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Add Products to Catalog</span>
        </a>
    </div>
</div>

<!-- Metrics Quick Summary Cards -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">In Catalog</span>
            <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-rectangle-list"></i>
            </span>
        </div>
        <p class="text-2xl font-black text-slate-900 dark:text-white mt-2" id="metricTotalCatalog">
            {{ number_format($metrics['catalog_total'] ?? 0) }}
        </p>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Physical Items</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-box"></i>
            </span>
        </div>
        <p class="text-2xl font-black text-slate-900 dark:text-white mt-2">
            {{ number_format($metrics['catalog_physical'] ?? 0) }}
        </p>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Digital / Subscriptions</span>
            <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 dark:bg-purple-950/60 dark:text-purple-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-bolt"></i>
            </span>
        </div>
        <p class="text-2xl font-black text-slate-900 dark:text-white mt-2">
            {{ number_format($metrics['catalog_digital'] ?? 0) }}
        </p>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Store Products</span>
            <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-boxes-stacked"></i>
            </span>
        </div>
        <p class="text-2xl font-black text-slate-900 dark:text-white mt-2">
            {{ number_format($metrics['all_products'] ?? 0) }}
        </p>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="mb-6 p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
    <form action="{{ route('admin.catalog.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
        <!-- Search Input -->
        <div class="lg:col-span-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </div>
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search catalog by name, SKU, or slug..."
                   class="w-full h-10 pl-9 pr-4 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 focus:bg-white text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-100 dark:focus:border-brand-500 transition">
        </div>

        <!-- Product Type Filter -->
        <div class="lg:col-span-2">
            <select name="product_type" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Types</option>
                <option value="physical" {{ request('product_type') === 'physical' ? 'selected' : '' }}>📦 Physical</option>
                <option value="digital" {{ request('product_type') === 'digital' ? 'selected' : '' }}>⚡ Digital / Sub</option>
            </select>
        </div>

        <!-- Category Filter -->
        <div class="lg:col-span-2">
            <select name="category_id" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Status Filter -->
        <div class="lg:col-span-2">
            <select name="status" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            </select>
        </div>

        <!-- Actions -->
        <div class="lg:col-span-2 flex items-center gap-2">
            <button type="submit" class="flex-1 h-10 bg-slate-800 hover:bg-slate-900 text-white text-xs sm:text-sm font-semibold rounded-lg transition dark:bg-slate-700 dark:hover:bg-slate-600">
                Filter
            </button>
            @if(request()->anyFilled(['search', 'product_type', 'category_id', 'status']))
                <a href="{{ route('admin.catalog.index') }}" class="px-3 h-10 flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm rounded-lg transition dark:bg-slate-800 dark:text-slate-300" title="Reset Filters">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Products Table Card -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm min-w-[900px]">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 dark:bg-slate-950 dark:border-slate-800 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                <tr>
                    <th class="px-5 py-3.5 min-w-[280px]">Product</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Type</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Category & Brand</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Price</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Product Status</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Catalog Status</th>
                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody id="catalogTableBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($products as $product)
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition" id="catalog-row-{{ $product->id }}">
                        <!-- Product Column (Thumbnail + Title + Badges) -->
                        <td class="px-5 py-3.5">
                            <div class="flex items-start gap-3">
                                @if ($product->thumbnail_url)
                                    <img src="{{ $product->thumbnail_url }}"
                                         alt="{{ $product->name }}"
                                         class="w-12 h-12 rounded-lg object-cover border border-slate-200 dark:border-slate-700 shadow-xs shrink-0 bg-slate-50 dark:bg-slate-800">
                                @else
                                    <div class="w-12 h-12 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-400 shrink-0">
                                        <i class="fa-regular fa-image text-lg"></i>
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="font-bold text-slate-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400 transition text-sm">
                                            {{ $product->name }}
                                        </a>
                                        @if($product->is_featured)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800" title="Featured product">
                                                <i class="fa-solid fa-star text-[8px] text-amber-500"></i>
                                                Featured
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-400">
                                        <span class="font-mono text-slate-500 dark:text-slate-400 max-w-[220px] truncate" title="{{ $product->slug }}">{{ $product->slug }}</span>
                                        @if($product->sku)
                                            <span>•</span>
                                            <span class="whitespace-nowrap font-mono">SKU: {{ $product->sku }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Product Type Column -->
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if ($product->isPhysical())
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
                                    <i class="fa-solid fa-box text-[10px]"></i>
                                    Physical
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800">
                                    <i class="fa-solid fa-bolt text-[10px]"></i>
                                    Digital / Sub
                                </span>
                            @endif
                        </td>

                        <!-- Category & Brand -->
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <div class="text-xs">
                                <p class="font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $product->category->name ?? 'Uncategorized' }}
                                </p>
                                @if($product->brand)
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        <i class="fa-solid fa-tag text-[9px] mr-1"></i>{{ $product->brand->name }}
                                    </p>
                                @endif
                            </div>
                        </td>

                        <!-- Price Column -->
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <div>
                                @if($product->sale_price && $product->sale_price < $product->price)
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="font-extrabold text-brand-700 dark:text-brand-400 text-sm">৳{{ number_format($product->sale_price) }}</span>
                                        <span class="text-slate-400 line-through text-xs">৳{{ number_format($product->price) }}</span>
                                    </div>
                                    <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-100 dark:bg-rose-950/50 dark:text-rose-400 dark:border-rose-900">
                                        -{{ $product->discount_percentage }}%
                                    </span>
                                @else
                                    <span class="font-bold text-slate-900 dark:text-white text-sm">৳{{ number_format($product->price) }}</span>
                                @endif
                            </div>
                        </td>

                        <!-- Status Column -->
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if ($product->status === 'active')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[11px] font-bold uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 rounded-full border border-emerald-200 dark:border-emerald-800">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Active
                                </span>
                            @elseif ($product->status === 'inactive')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[11px] font-bold uppercase bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 rounded-full border border-slate-200 dark:border-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    Inactive
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[11px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 rounded-full border border-amber-200 dark:border-amber-800">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Draft
                                </span>
                            @endif
                        </td>

                        <!-- Catalog Switch Column -->
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <label class="relative inline-flex items-center cursor-pointer select-none" title="Toggle catalog status">
                                <input type="checkbox"
                                       class="sr-only peer js-catalog-index-toggle"
                                       data-url="{{ route('admin.catalog.toggle', $product) }}"
                                       data-product-name="{{ $product->name }}"
                                       data-row-id="catalog-row-{{ $product->id }}"
                                       checked>
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-brand-600 transition-colors"></div>
                                <span class="ml-2.5 text-xs font-bold text-emerald-600 dark:text-emerald-400 js-toggle-label">
                                    In Catalog
                                </span>
                            </label>
                        </td>

                        <!-- Actions -->
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="p-2 text-slate-500 hover:text-brand-600 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition" title="Edit Product">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>

                                <button type="button"
                                        class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition cursor-pointer js-remove-from-catalog"
                                        data-url="{{ route('admin.catalog.toggle', $product) }}"
                                        data-product-name="{{ $product->name }}"
                                        data-row-id="catalog-row-{{ $product->id }}"
                                        title="Remove from Catalog">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr id="emptyCatalogRow">
                        <td colspan="7" class="px-5 py-16 text-center text-slate-400 dark:text-slate-500">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 flex items-center justify-center text-brand-600 dark:text-brand-400 mb-4">
                                    <i class="fa-solid fa-rectangle-list text-2xl"></i>
                                </div>
                                <p class="text-base font-bold text-slate-800 dark:text-slate-200">No products in catalog</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1 max-w-sm">
                                    Add existing products into your catalog to highlight them.
                                </p>
                                <a href="{{ route('admin.catalog.create') }}" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-brand-800 hover:bg-brand-700 text-white rounded-lg text-xs font-semibold transition dark:bg-brand-600 dark:hover:bg-brand-700">
                                    <i class="fa-solid fa-plus text-[10px]"></i>
                                    <span>Add Products to Catalog</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if ($products->hasPages())
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const totalCatalogMetric = document.getElementById('metricTotalCatalog');

    const handleCatalogToggle = async (url, isCatalog, rowId, productName, checkbox = null) => {
        if (checkbox) checkbox.disabled = true;

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ is_catalog: isCatalog })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                if (totalCatalogMetric && data.catalog_count !== undefined) {
                    totalCatalogMetric.textContent = data.catalog_count;
                }

                if (window.showAdminToast) {
                    window.showAdminToast(data.message, 'success');
                }

                // If removed from catalog, smoothly fade out row
                if (!isCatalog) {
                    const row = document.getElementById(rowId);
                    if (row) {
                        row.classList.add('opacity-30', 'scale-[0.98]', 'transition-all', 'duration-300');
                        setTimeout(() => {
                            row.remove();
                            // Check if tbody is now empty
                            const tbody = document.getElementById('catalogTableBody');
                            if (tbody && tbody.querySelectorAll('tr[id^="catalog-row-"]').length === 0) {
                                window.location.reload();
                            }
                        }, 350);
                    }
                }
            } else {
                throw new Error(data.message || 'Failed to update catalog status.');
            }
        } catch (err) {
            if (checkbox) {
                checkbox.checked = !isCatalog;
            }
            if (window.showAdminToast) {
                window.showAdminToast(err.message || 'Error updating status.', 'error');
            }
        } finally {
            if (checkbox) checkbox.disabled = false;
        }
    };

    // Toggle switch listener
    document.addEventListener('change', (e) => {
        const checkbox = e.target.closest('.js-catalog-index-toggle');
        if (!checkbox) return;

        const url = checkbox.getAttribute('data-url');
        const rowId = checkbox.getAttribute('data-row-id');
        const productName = checkbox.getAttribute('data-product-name');
        const isChecked = checkbox.checked;

        handleCatalogToggle(url, isChecked, rowId, productName, checkbox);
    });

    // Remove button listener
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-remove-from-catalog');
        if (!btn) return;

        const url = btn.getAttribute('data-url');
        const rowId = btn.getAttribute('data-row-id');
        const productName = btn.getAttribute('data-product-name');

        if (confirm(`Remove '${productName}' from the catalog?`)) {
            handleCatalogToggle(url, false, rowId, productName);
        }
    });
});
</script>
@endpush

