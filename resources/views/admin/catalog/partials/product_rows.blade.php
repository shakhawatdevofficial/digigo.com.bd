@forelse ($products as $product)
    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition" id="product-row-{{ $product->id }}">
        <!-- Product Thumbnail & Details -->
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
                        <a href="{{ route('admin.products.edit', $product) }}"
                           target="_blank"
                           class="font-bold text-slate-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400 transition text-sm">
                            {{ $product->name }}
                        </a>
                        @if($product->is_featured)
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800">
                                <i class="fa-solid fa-star text-[8px] text-amber-500"></i>
                                Featured
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 mt-1 text-[11px] text-slate-400">
                        <span class="font-mono text-slate-500 dark:text-slate-400 max-w-[200px] truncate">{{ $product->slug }}</span>
                        @if($product->sku)
                            <span>•</span>
                            <span class="whitespace-nowrap font-mono">SKU: {{ $product->sku }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </td>

        <!-- Type -->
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

        <!-- Price -->
        <td class="px-5 py-3.5 whitespace-nowrap">
            <div>
                @if($product->sale_price && $product->sale_price < $product->price)
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-extrabold text-brand-700 dark:text-brand-400 text-sm">৳{{ number_format($product->sale_price) }}</span>
                        <span class="text-slate-400 line-through text-xs">৳{{ number_format($product->price) }}</span>
                    </div>
                @else
                    <span class="font-bold text-slate-900 dark:text-white text-sm">৳{{ number_format($product->price) }}</span>
                @endif
            </div>
        </td>

        <!-- Status -->
        <td class="px-5 py-3.5 whitespace-nowrap">
            @if ($product->status === 'active')
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 text-[11px] font-bold uppercase bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 rounded-full border border-emerald-200 dark:border-emerald-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Active
                </span>
            @elseif ($product->status === 'inactive')
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 text-[11px] font-bold uppercase bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 rounded-full border border-slate-200 dark:border-slate-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                    Inactive
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 text-[11px] font-bold uppercase bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300 rounded-full border border-amber-200 dark:border-amber-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    Draft
                </span>
            @endif
        </td>

        <!-- Catalog Switch Action -->
        <td class="px-5 py-3.5 text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-3">
                <label class="relative inline-flex items-center cursor-pointer select-none" title="Toggle catalog status">
                    <input type="checkbox"
                           class="sr-only peer js-catalog-toggle"
                           data-url="{{ route('admin.catalog.toggle', $product) }}"
                           data-product-name="{{ $product->name }}"
                           data-product-id="{{ $product->id }}"
                           {{ $product->is_catalog ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-brand-600 transition-colors"></div>
                    <span class="ml-2.5 text-xs font-semibold js-catalog-toggle-badge {{ $product->is_catalog ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-400 dark:text-slate-500' }}">
                        {{ $product->is_catalog ? 'In Catalog' : 'Add' }}
                    </span>
                </label>

                <a href="{{ route('admin.products.edit', $product) }}"
                   target="_blank"
                   class="p-1.5 text-slate-400 hover:text-brand-600 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition"
                   title="Edit Product">
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                </a>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="px-5 py-12 text-center text-slate-400 dark:text-slate-500">
            <div class="flex flex-col items-center justify-center">
                <i class="fa-solid fa-magnifying-glass text-3xl mb-3 text-slate-300 dark:text-slate-600"></i>
                <p class="text-base font-semibold text-slate-700 dark:text-slate-300">No matching products found</p>
                <p class="text-xs text-slate-400 mt-1">Try adjusting your search keyword or filters.</p>
            </div>
        </td>
    </tr>
@endforelse

