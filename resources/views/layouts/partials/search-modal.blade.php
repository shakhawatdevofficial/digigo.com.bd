<!-- Mobile Fullscreen Search Modal -->
<div id="mobileSearchModal"
    class="fixed inset-0 bg-white z-50 opacity-0 pointer-events-none -translate-y-2 transition-all duration-200 overflow-y-auto p-4 [&.active]:opacity-100 [&.active]:pointer-events-auto [&.active]:translate-y-0"
    aria-hidden="true">
    <div class="flex items-center justify-between pb-4 border-b border-slate-200">
        <a href="{{ url('/') }}" class="flex items-center gap-2">
            <img src="{{ default_site_logo() }}" alt="{{ setting('site_name', 'DigiGo') }}"
                class="h-8 w-auto max-w-[160px] object-contain">
        </a>
        <button type="button"
            class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center js-search-modal-close"
            aria-label="Close search">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>
    <div class="pt-4 space-y-4">
        <form action="{{ route('search') }}" method="GET" class="relative" id="mobileSearchForm">
            <input type="text" name="q" id="mobileSearchInput"
                class="w-full h-12 pl-4 pr-11 rounded-xl border border-slate-300 text-sm focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 transition"
                placeholder="Search for products..." autocomplete="off">
            <!-- Mobile Search Spinner & Clear Button -->
            <div class="absolute right-3.5 top-1/2 -translate-y-1/2 flex items-center gap-1.5 text-slate-400">
                <span id="mobileSearchSpinner" class="hidden">
                    <i class="fa-solid fa-circle-notch fa-spin text-sm text-blue-600"></i>
                </span>
                <button type="button" id="mobileSearchClear" class="hidden hover:text-slate-600 transition" aria-label="Clear search input">
                    <i class="fa-solid fa-circle-xmark text-base"></i>
                </button>
            </div>
        </form>

        <!-- Search Suggestions Container (Mobile) -->
        <div id="mobileSearchSuggestions" class="hidden space-y-3">
            <div class="flex items-center justify-between text-xs font-bold text-slate-400 tracking-wider uppercase">
                <span>SUGGESTIONS</span>
                <span id="mobileSearchCount" class="text-[11px] font-medium text-slate-400"></span>
            </div>
            <div id="mobileSuggestionsList" class="space-y-2"></div>
        </div>

        <div id="mobilePopularRequests">
            <div class="text-xs font-bold text-slate-500 tracking-wider uppercase mb-3">POPULAR REQUESTS</div>
            @php
                $popularProducts = \App\Models\Product::where('status', 'active')
                    ->orderByDesc('is_featured')
                    ->orderByDesc('id')
                    ->take(6)
                    ->get(['name', 'slug']);
            @endphp
            <div class="flex flex-wrap gap-2">
                @foreach($popularProducts as $popProd)
                    <a href="{{ url('/shop?q=' . urlencode($popProd->name)) }}"
                        class="popular-tag-btn px-3 py-1.5 rounded-full bg-slate-100 hover:bg-blue-50 text-xs font-semibold text-slate-700 hover:text-blue-700 transition uppercase">{{ Str::limit($popProd->name, 22) }}</a>
                @endforeach
            </div>
        </div>
    </div>
</div>
