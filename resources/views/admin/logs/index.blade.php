@extends('layouts.admin')

@section('title', 'System Logs - DigiGo Admin')

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
            <i class="fa-solid fa-file-waveform text-rose-600 dark:text-rose-400"></i>
            <span>System Logs</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Live inspection of <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-xs font-mono text-slate-700 dark:text-slate-300">storage/logs/laravel.log</code>. View, search, download, or clear application logs.
        </p>
    </div>

    <!-- Actions (Refresh, Download, Clear) -->
    <div class="flex items-center gap-2.5 flex-wrap">
        <a href="{{ route('admin.logs.index') }}" 
           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs sm:text-sm font-semibold shadow-xs transition" 
           title="Reload latest logs">
            <i class="fa-solid fa-arrows-rotate text-xs"></i>
            <span>Refresh</span>
        </a>

        @if($fileSizeBytes > 0)
            <a href="{{ route('admin.logs.download') }}" 
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition" 
               title="Download raw laravel.log file">
                <i class="fa-solid fa-cloud-arrow-down text-xs"></i>
                <span>Download Log</span>
            </a>

            <form action="{{ route('admin.logs.clear') }}" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="button"
                        data-action="{{ route('admin.logs.clear') }}"
                        data-title="Clear Application Logs?"
                        data-message="Are you sure you want to empty the laravel.log file? All current log entries will be permanently cleared."
                        data-confirm-text="Yes, Clear Logs"
                        data-type="danger"
                        class="js-custom-confirm js-custom-delete inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer"
                        title="Empty laravel.log">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                    <span>Clear Logs</span>
                </button>
            </form>
        @endif
    </div>
</div>

<!-- Flash Notifications -->
@if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3 text-sm dark:bg-emerald-950/50 dark:border-emerald-800 dark:text-emerald-300">
        <i class="fa-solid fa-circle-check text-emerald-600 shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-3 text-sm dark:bg-rose-950/50 dark:border-rose-800 dark:text-rose-300">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 shrink-0"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

<!-- Stats Overview Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5 mb-6">
    <!-- Log File Size -->
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">File Size</p>
            <p class="text-xl font-black text-slate-900 dark:text-white mt-1">{{ $fileSizeFormatted }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-hard-drive"></i>
        </div>
    </div>

    <!-- Total Log Records -->
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total Entries</p>
            <p class="text-xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($levelCounts['all']) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950 dark:text-purple-400 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-list-ol"></i>
        </div>
    </div>

    <!-- Errors Count -->
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Errors & Critical</p>
            <p class="text-xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ number_format($levelCounts['error']) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950 dark:text-rose-400 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
    </div>

    <!-- Warnings Count -->
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Warnings</p>
            <p class="text-xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ number_format($levelCounts['warning']) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950 dark:text-amber-400 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-circle-exclamation"></i>
        </div>
    </div>

    <!-- Last Activity -->
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between col-span-2 lg:col-span-1">
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Last Activity</p>
            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 mt-1 truncate" title="{{ $lastModified ? $lastModified->toDateTimeString() : 'N/A' }}">
                {{ $lastModified ? $lastModified->diffForHumans() : 'No entries' }}
            </p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
    </div>
</div>

<!-- Filters Bar -->
<div class="mb-5 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
    <!-- Level Filter Tabs -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
        <a href="{{ route('admin.logs.index', array_filter(['search' => $currentSearch])) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $currentLevel === '' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
            <span>All</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentLevel === '' ? 'bg-white/20 text-white dark:bg-slate-900/20 dark:text-slate-900' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                {{ $levelCounts['all'] }}
            </span>
        </a>

        <a href="{{ route('admin.logs.index', array_filter(['level' => 'error', 'search' => $currentSearch])) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $currentLevel === 'error' ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <span>Error</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentLevel === 'error' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                {{ $levelCounts['error'] }}
            </span>
        </a>

        <a href="{{ route('admin.logs.index', array_filter(['level' => 'warning', 'search' => $currentSearch])) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $currentLevel === 'warning' ? 'bg-amber-600 text-white' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            <span>Warning</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentLevel === 'warning' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                {{ $levelCounts['warning'] }}
            </span>
        </a>

        <a href="{{ route('admin.logs.index', array_filter(['level' => 'info', 'search' => $currentSearch])) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $currentLevel === 'info' ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
            <span>Info</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentLevel === 'info' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                {{ $levelCounts['info'] }}
            </span>
        </a>

        <a href="{{ route('admin.logs.index', array_filter(['level' => 'debug', 'search' => $currentSearch])) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $currentLevel === 'debug' ? 'bg-slate-700 text-white' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
            <span>Debug</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentLevel === 'debug' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                {{ $levelCounts['debug'] }}
            </span>
        </a>
    </div>

    <!-- Search Form -->
    <form action="{{ route('admin.logs.index') }}" method="GET" class="flex items-center gap-2">
        @if($currentLevel)
            <input type="hidden" name="level" value="{{ $currentLevel }}">
        @endif
        <div class="relative w-full sm:w-72">
            <input type="text"
                   name="search"
                   value="{{ $currentSearch }}"
                   placeholder="Search message, trace, timestamp..."
                   class="w-full h-9 pl-9 pr-8 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg focus:outline-none focus:border-brand-600 dark:text-white">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-xs text-slate-400"></i>
            @if($currentSearch)
                <a href="{{ route('admin.logs.index', array_filter(['level' => $currentLevel])) }}" 
                   class="absolute right-2.5 top-2 text-xs text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                   title="Clear search">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </div>
        <button type="submit" class="h-9 px-3.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xs transition shrink-0 cursor-pointer">
            Filter
        </button>
    </form>
</div>

<!-- Log Entries Feed -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
    @if($entries->isEmpty())
        <!-- Empty Clean State -->
        <div class="py-16 text-center px-4">
            <div class="w-16 h-16 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-2xl mx-auto mb-3">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white">
                {{ $currentSearch || $currentLevel ? 'No matching log entries found' : 'Application log is clean!' }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                {{ $currentSearch || $currentLevel ? 'Try adjusting your search query or level filters to view other events.' : 'There are currently no recorded logs or the log file has been cleared.' }}
            </p>
            @if($currentSearch || $currentLevel)
                <a href="{{ route('admin.logs.index') }}" class="inline-block mt-4 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Reset Filters
                </a>
            @endif
        </div>
    @else
        <!-- Entries List -->
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($entries as $index => $log)
                @php
                    $lvl = strtolower($log['level']);
                    $isError = in_array($lvl, ['error', 'critical', 'alert', 'emergency']);
                    $isWarning = in_array($lvl, ['warning', 'notice']);
                    $isInfo = $lvl === 'info';
                @endphp
                <div class="p-4 sm:p-5 hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                    
                    <!-- Top Meta Row -->
                    <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <!-- Level Pill Badge -->
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wider border {{ 
                                $isError ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-900' : (
                                $isWarning ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-900' : (
                                $isInfo ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-900' : 
                                'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700')) }}">
                                <i class="fa-solid {{ $isError ? 'fa-triangle-exclamation' : ($isWarning ? 'fa-circle-exclamation' : ($isInfo ? 'fa-circle-info' : 'fa-bug')) }} text-[10px]"></i>
                                <span>{{ $log['level'] }}</span>
                            </span>

                            <!-- Environment Badge -->
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                {{ $log['env'] }}
                            </span>

                            <!-- Timestamp -->
                            <span class="text-xs text-slate-400 dark:text-slate-500 font-mono flex items-center gap-1">
                                <i class="fa-regular fa-clock text-[10px]"></i>
                                <span>{{ $log['timestamp'] }}</span>
                            </span>
                        </div>

                        <!-- Quick Copy Message Button -->
                        <button type="button" 
                                onclick="copyLogMessage(this, {{ json_encode($log['message']) }})"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition cursor-pointer"
                                title="Copy log message">
                            <i class="fa-regular fa-copy"></i>
                            <span>Copy</span>
                        </button>
                    </div>

                    <!-- Main Message Headline -->
                    <div class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-slate-100 leading-relaxed font-mono break-words">
                        {{ $log['message'] }}
                    </div>

                    <!-- Collapsible Stack Trace / Context (if available) -->
                    @if(!empty($log['stack']))
                        <div class="mt-3">
                            <button type="button"
                                    onclick="toggleStackTrace('{{ $log['id'] }}', this)"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline cursor-pointer">
                                <i class="fa-solid fa-chevron-right text-[10px] transition-transform duration-200" id="chevron-{{ $log['id'] }}"></i>
                                <span id="label-{{ $log['id'] }}">Show Stack Trace</span>
                            </button>

                            <div id="trace-{{ $log['id'] }}" class="hidden mt-2 relative">
                                <button type="button"
                                        onclick="copyLogMessage(this, {{ json_encode($log['message'] . "\n\n" . $log['stack']) }})"
                                        class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded bg-slate-800 text-slate-300 hover:text-white text-[10px] font-mono font-semibold transition cursor-pointer">
                                    <i class="fa-regular fa-copy mr-1"></i> Copy Full Trace
                                </button>
                                <pre class="p-3.5 bg-slate-950 text-slate-200 rounded-xl text-[11px] font-mono leading-relaxed overflow-x-auto max-h-96 border border-slate-800 whitespace-pre-wrap select-all">{{ $log['stack'] }}</pre>
                            </div>
                        </div>
                    @endif

                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        @if($entries->hasPages())
            <div class="p-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                {{ $entries->links() }}
            </div>
        @endif
    @endif
</div>

@push('scripts')
<script>
    function toggleStackTrace(id, btn) {
        const trace = document.getElementById('trace-' + id);
        const chevron = document.getElementById('chevron-' + id);
        const label = document.getElementById('label-' + id);
        if (!trace) return;

        const isHidden = trace.classList.contains('hidden');
        if (isHidden) {
            trace.classList.remove('hidden');
            chevron?.classList.add('rotate-90');
            if (label) label.textContent = 'Hide Stack Trace';
        } else {
            trace.classList.add('hidden');
            chevron?.classList.remove('rotate-90');
            if (label) label.textContent = 'Show Stack Trace';
        }
    }

    function copyLogMessage(btn, text) {
        if (!text) return;
        navigator.clipboard.writeText(text).then(() => {
            if (typeof window.showAdminToast === 'function') {
                window.showAdminToast('Copied to clipboard!', 'success');
            }
        });
    }
</script>
@endpush
@endsection

