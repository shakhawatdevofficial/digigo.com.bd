@extends('layouts.admin')

@section('title', 'Add Products to Catalog - DigiGo')

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('admin.catalog.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 flex items-center gap-1.5 transition">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Back to Catalog</span>
            </a>
            <span class="text-slate-300 dark:text-slate-600">/</span>
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Add to Catalog</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
            <span>Add Products to Catalog</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Search products and toggle them on/off to include them in the catalog.
        </p>
    </div>

    <div class="flex items-center gap-2.5">
        <a href="{{ route('admin.catalog.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold rounded-lg shadow-xs transition">
            <i class="fa-solid fa-rectangle-list text-xs"></i>
            <span>View Catalog (<span id="inCatalogCount">{{ $metrics['in_catalog'] ?? 0 }}</span>)</span>
        </a>
    </div>
</div>

<!-- AJAX Search & Filter Card -->
<div class="mb-6 p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
        <!-- Live Search Input -->
        <div class="lg:col-span-5 relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-xs" id="searchIcon"></i>
                <i class="fa-solid fa-spinner fa-spin text-xs text-brand-600 hidden" id="searchSpinner"></i>
            </div>
            <input type="text"
                   id="catalogSearchInput"
                   value="{{ request('search') }}"
                   placeholder="Type to search name, SKU, or slug..."
                   autocomplete="off"
                   class="w-full h-10 pl-9 pr-9 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 focus:bg-white text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-100 dark:focus:border-brand-500 transition">
            <button type="button"
                    id="clearSearchBtn"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hidden cursor-pointer"
                    title="Clear search">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <!-- Category Filter -->
        <div class="lg:col-span-3">
            <select id="catalogCategoryFilter" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Product Type Filter -->
        <div class="lg:col-span-2">
            <select id="catalogTypeFilter" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Types</option>
                <option value="physical" {{ request('product_type') === 'physical' ? 'selected' : '' }}>📦 Physical</option>
                <option value="digital" {{ request('product_type') === 'digital' ? 'selected' : '' }}>⚡ Digital / Sub</option>
            </select>
        </div>

        <!-- Catalog Status Filter -->
        <div class="lg:col-span-2">
            <select id="catalogStatusFilter" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Statuses</option>
                <option value="not_in_catalog" {{ request('catalog_status') === 'not_in_catalog' ? 'selected' : '' }}>Not in Catalog</option>
                <option value="in_catalog" {{ request('catalog_status') === 'in_catalog' ? 'selected' : '' }}>In Catalog</option>
            </select>
        </div>
    </div>
</div>

<!-- Products Table Card -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs overflow-hidden relative">
    <!-- Table Loading Overlay -->
    <div id="tableLoadingOverlay" class="absolute inset-0 bg-white/70 dark:bg-slate-900/70 backdrop-blur-xs flex items-center justify-center z-10 hidden transition-opacity">
        <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900 text-white dark:bg-slate-800 rounded-xl shadow-lg text-xs font-semibold">
            <i class="fa-solid fa-spinner fa-spin text-brand-400"></i>
            <span>Searching products...</span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm min-w-[850px]">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 dark:bg-slate-950 dark:border-slate-800 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                <tr>
                    <th class="px-5 py-3.5 min-w-[280px]">Product</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Type</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Category & Brand</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Price</th>
                    <th class="px-5 py-3.5 whitespace-nowrap">Product Status</th>
                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Catalog Switch</th>
                </tr>
            </thead>
            <tbody id="catalogProductTbody" class="divide-y divide-slate-100 dark:divide-slate-800">
                @include('admin.catalog.partials.product_rows', ['products' => $products])
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="catalogPaginationContainer" class="p-4 border-t border-slate-100 dark:border-slate-800">
        {{ $products->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('catalogSearchInput');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    const categoryFilter = document.getElementById('catalogCategoryFilter');
    const typeFilter = document.getElementById('catalogTypeFilter');
    const statusFilter = document.getElementById('catalogStatusFilter');
    const tbody = document.getElementById('catalogProductTbody');
    const paginationContainer = document.getElementById('catalogPaginationContainer');
    const tableLoadingOverlay = document.getElementById('tableLoadingOverlay');
    const searchIcon = document.getElementById('searchIcon');
    const searchSpinner = document.getElementById('searchSpinner');
    const inCatalogCountBadge = document.getElementById('inCatalogCount');

    let debounceTimer = null;
    let currentAbortController = null;
    let currentPage = 1;

    const toggleClearBtn = () => {
        if (searchInput.value.trim().length > 0) {
            clearSearchBtn.classList.remove('hidden');
        } else {
            clearSearchBtn.classList.add('hidden');
        }
    };

    toggleClearBtn();

    clearSearchBtn?.addEventListener('click', () => {
        searchInput.value = '';
        toggleClearBtn();
        currentPage = 1;
        performSearch();
    });

    // Perform AJAX Search
    const performSearch = (page = 1) => {
        currentPage = page;
        if (currentAbortController) {
            currentAbortController.abort();
        }
        currentAbortController = new AbortController();

        searchIcon.classList.add('hidden');
        searchSpinner.classList.remove('hidden');
        tableLoadingOverlay.classList.remove('hidden');

        const params = new URLSearchParams({
            search: searchInput.value.trim(),
            category_id: categoryFilter.value,
            product_type: typeFilter.value,
            catalog_status: statusFilter.value,
            page: currentPage
        });

        fetch(`{{ route('admin.catalog.search') }}?${params.toString()}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: currentAbortController.signal
        })
        .then(response => {
            if (!response.ok) throw new Error('Failed to load products');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                tbody.innerHTML = data.html;
                paginationContainer.innerHTML = data.pagination || '';
                if (data.in_catalog_count !== undefined && inCatalogCountBadge) {
                    inCatalogCountBadge.textContent = data.in_catalog_count;
                }
                bindPaginationClicks();
            }
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                console.error(err);
                if (window.showAdminToast) {
                    window.showAdminToast('Failed to fetch search results.', 'error');
                }
            }
        })
        .finally(() => {
            searchIcon.classList.remove('hidden');
            searchSpinner.classList.add('hidden');
            tableLoadingOverlay.classList.add('hidden');
        });
    };

    // Live Debounce Search
    searchInput?.addEventListener('input', () => {
        toggleClearBtn();
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            performSearch(1);
        }, 300);
    });

    // Dropdowns trigger instant search
    categoryFilter?.addEventListener('change', () => performSearch(1));
    typeFilter?.addEventListener('change', () => performSearch(1));
    statusFilter?.addEventListener('change', () => performSearch(1));

    // Handle AJAX Pagination clicks
    const bindPaginationClicks = () => {
        const pageLinks = paginationContainer.querySelectorAll('a');
        pageLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const url = new URL(link.href);
                const page = url.searchParams.get('page') || 1;
                performSearch(page);
                window.scrollTo({ top: tbody.offsetTop - 120, behavior: 'smooth' });
            });
        });
    };

    bindPaginationClicks();

    // Event delegation for Switch Toggle
    document.addEventListener('change', async (e) => {
        const toggle = e.target.closest('.js-catalog-toggle');
        if (!toggle) return;

        const url = toggle.getAttribute('data-url');
        const productName = toggle.getAttribute('data-product-name');
        const badge = toggle.parentElement.querySelector('.js-catalog-toggle-badge');
        const isChecked = toggle.checked;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        // Optimistic UI update
        toggle.disabled = true;
        if (badge) {
            badge.textContent = isChecked ? 'In Catalog' : 'Add';
            if (isChecked) {
                badge.className = 'ml-2.5 text-xs font-bold text-emerald-600 dark:text-emerald-400 js-catalog-toggle-badge';
            } else {
                badge.className = 'ml-2.5 text-xs font-semibold text-slate-400 dark:text-slate-500 js-catalog-toggle-badge';
            }
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    is_catalog: isChecked
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                if (inCatalogCountBadge && data.catalog_count !== undefined) {
                    inCatalogCountBadge.textContent = data.catalog_count;
                }
                if (window.showAdminToast) {
                    window.showAdminToast(data.message, 'success');
                }
            } else {
                throw new Error(data.message || 'Failed to update catalog status.');
            }
        } catch (err) {
            // Revert state
            toggle.checked = !isChecked;
            if (badge) {
                badge.textContent = !isChecked ? 'In Catalog' : 'Add';
                if (!isChecked) {
                    badge.className = 'ml-2.5 text-xs font-bold text-emerald-600 dark:text-emerald-400 js-catalog-toggle-badge';
                } else {
                    badge.className = 'ml-2.5 text-xs font-semibold text-slate-400 dark:text-slate-500 js-catalog-toggle-badge';
                }
            }
            if (window.showAdminToast) {
                window.showAdminToast(err.message || 'Something went wrong.', 'error');
            }
        } finally {
            toggle.disabled = false;
        }
    });
});
</script>
@endpush

