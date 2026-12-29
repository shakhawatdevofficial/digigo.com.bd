<!-- Center: Search Input Bar with AJAX Suggestions Dropdown -->
<div class="hidden md:flex flex-1 max-w-xl mx-4 relative" id="desktopSearchWrapper">
    <form action="{{ route('search') }}" method="GET" class="relative w-full" id="desktopSearchForm">
        <input type="text" name="q" id="desktopSearchInput" value="{{ request('q') }}"
            placeholder="{{ setting('header_search_placeholder', 'Search for AI tools, software, gift cards, subscriptions...') }}"
            class="w-full h-11 pl-5 pr-20 rounded-full border border-slate-300 bg-white text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 transition shadow-sm"
            autocomplete="off">
        <!-- Desktop Search Spinner & Clear Button -->
        <div class="absolute right-12 top-1/2 -translate-y-1/2 flex items-center gap-1 text-slate-400">
            <span id="desktopSearchSpinner" class="hidden">
                <i class="fa-solid fa-circle-notch fa-spin text-xs text-blue-600"></i>
            </span>
            <button type="button" id="desktopSearchClear" class="hidden hover:text-slate-600 transition" aria-label="Clear search input">
                <i class="fa-solid fa-circle-xmark text-sm"></i>
            </button>
        </div>
        <button type="submit"
            class="absolute right-1.5 top-1.5 w-8 h-8 rounded-full bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center transition shadow-sm"
            aria-label="Submit Search">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>
    </form>
    <!-- Desktop Dropdown Search Suggestions -->
    <div id="desktopSearchSuggestions"
        class="hidden absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-2xl border border-slate-200 z-50 overflow-hidden max-h-[460px] overflow-y-auto">
    </div>
</div>
