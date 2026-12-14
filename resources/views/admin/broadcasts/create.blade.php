@extends('layouts.admin')

@section('title', 'Create Promotional Broadcast - DigiGo Admin')

@push('styles')
<!-- Quill.js Rich Text Editor CSS -->
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<style>
    .ql-toolbar.ql-snow {
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
        border-color: #e2e8f0;
        background-color: #f8fafc;
    }
    .ql-container.ql-snow {
        border-bottom-left-radius: 0.75rem;
        border-bottom-right-radius: 0.75rem;
        border-color: #e2e8f0;
        min-height: 280px;
        font-family: inherit;
        font-size: 0.95rem;
    }
    .dark .ql-toolbar.ql-snow {
        border-color: #334155;
        background-color: #1e293b;
    }
    .dark .ql-container.ql-snow {
        border-color: #334155;
        color: #f8fafc;
        background-color: #0f172a;
    }
    .dark .ql-snow .ql-stroke { stroke: #94a3b8; }
    .dark .ql-snow .ql-fill { fill: #94a3b8; }
    .dark .ql-snow .ql-picker { color: #94a3b8; }
</style>
@endpush

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.broadcasts.index') }}" class="w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 transition">
            <i class="fa-solid fa-arrow-left text-sm"></i>
        </a>
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
                <i class="fa-solid fa-bullhorn text-purple-600 dark:text-purple-400"></i>
                <span>New Promotional Broadcast</span>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Design promotional messages, select showcase products, and dispatch via background queues with anti-spam delays.
            </p>
        </div>
    </div>

    <!-- Live Preview Action -->
    <div class="flex items-center gap-2">
        <button type="button" onclick="openBroadcastPreview()" class="px-4 py-2.5 rounded-lg border border-purple-200 dark:border-purple-800 bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/60 dark:hover:bg-purple-900/60 text-purple-700 dark:text-purple-300 text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer shadow-xs">
            <i class="fa-solid fa-eye text-xs"></i>
            <span>Live Preview</span>
        </button>
    </div>
</div>

<form action="{{ route('admin.broadcasts.store') }}" method="POST" id="broadcastForm">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left: Main Content (8 cols) -->
        <div class="lg:col-span-8 space-y-6">
            
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-6">
                
                <!-- Campaign Title -->
                <div>
                    <label for="title" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Campaign Title / Subject <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="title"
                           id="title"
                           value="{{ old('title') }}"
                           required
                           placeholder="e.g. 🔥 Weekend Mega Deal: Up to 50% Off on ChatGPT Plus & Antivirus!"
                           class="w-full px-4 py-2.5 bg-slate-50 border @error('title') border-rose-500 @else border-slate-200 @enderror rounded-xl text-sm text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white focus:outline-none focus:border-brand-600 dark:focus:border-brand-500 transition font-medium">
                    @error('title')
                        <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Short Description / Preheader -->
                <div>
                    <label for="short_description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Short Description / Subheading <span class="text-slate-400 font-normal lowercase">(Shown in in-app notification & email preheader)</span>
                    </label>
                    <textarea name="short_description"
                              id="short_description"
                              rows="2"
                              placeholder="e.g. Enjoy up to 50% off for all digital and physical products. Limited time offer, don't miss out!"
                              class="w-full px-4 py-2.5 bg-slate-50 border @error('short_description') border-rose-500 @else border-slate-200 @enderror rounded-xl text-sm text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white focus:outline-none focus:border-brand-600 dark:focus:border-brand-500 transition leading-relaxed">{{ old('short_description') }}</textarea>
                    @error('short_description')
                        <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notification Target URL / Action Link -->
                <div>
                    <label for="action_url" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2 flex items-center justify-between">
                        <span>Target Action Link / Notification URL</span>
                        <span class="text-slate-400 font-normal lowercase">(Optional redirect link)</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-link text-xs"></i>
                        </div>
                        <input type="text"
                               name="action_url"
                               id="action_url"
                               value="{{ old('action_url') }}"
                               placeholder="e.g. https://digigo.com.bd/shop or /category/ai-tools (Leave blank for default homepage/product link)"
                               class="w-full h-11 pl-9 pr-4 text-xs sm:text-sm bg-slate-50 border @error('action_url') border-rose-500 @else border-slate-200 @enderror rounded-xl text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white focus:outline-none focus:border-brand-600 dark:focus:border-brand-500 transition font-mono">
                    </div>
                    <span class="text-[11px] text-slate-400 mt-1.5 block">
                        <i class="fa-solid fa-arrow-turn-up text-[10px] mr-1 text-brand-600"></i>
                        When a customer clicks the in-app notification or the email's main action button, they will be redirected to this URL.
                    </span>
                    @error('action_url')
                        <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Rich Text Description (Optional) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Detailed Promotional Message <span class="text-xs font-normal text-slate-400 lowercase">(optional)</span>
                    </label>
                    <div id="quillEditor">{!! old('description') !!}</div>
                    <!-- Hidden textarea without HTML5 'required' attribute to prevent browser submission blockage -->
                    <textarea name="description" id="hiddenDescription" style="display:none;">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Promotional Products Multi-Select Card -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                            <i class="fa-solid fa-tags text-brand-600"></i>
                            <span>Attach Featured Products (Optional)</span>
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Selected items will be beautifully embedded with live price, photo, and direct "Buy Now" link in the email.
                        </p>
                    </div>

                    <!-- Search products filter -->
                    <div class="w-full sm:w-56">
                        <input type="text"
                               id="productSearchInput"
                               placeholder="Filter products list..."
                               class="w-full h-8 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                    </div>
                </div>

                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/80 pr-1 space-y-1" id="productsListContainer">
                    @forelse($products as $prod)
                        <label class="product-item-row flex items-center justify-between p-2.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 transition cursor-pointer" data-name="{{ strtolower($prod->name) }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <input type="checkbox"
                                       name="product_ids[]"
                                       value="{{ $prod->id }}"
                                       {{ in_array($prod->id, old('product_ids', [])) ? 'checked' : '' }}
                                       class="rounded text-brand-600 focus:ring-brand-500 h-4 w-4">

                                @if($prod->thumbnail)
                                    <img src="{{ $prod->thumbnail_url }}" alt="{{ $prod->name }}" class="w-9 h-9 rounded-lg object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                                @else
                                    <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400 text-xs shrink-0">
                                        <i class="fa-solid fa-box"></i>
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate">
                                        {{ $prod->name }}
                                    </p>
                                    <span class="text-[10px] uppercase font-bold text-slate-400">
                                        {{ $prod->product_type === 'digital' ? '⚡ Digital' : '📦 Physical' }}
                                    </span>
                                </div>
                            </div>

                            <div class="text-right whitespace-nowrap pl-2">
                                <span class="text-xs font-extrabold text-slate-900 dark:text-white">
                                    ৳{{ number_format($prod->effective_price, 2) }}
                                </span>
                                @if($prod->old_price && $prod->old_price > $prod->effective_price)
                                    <span class="block text-[10px] text-slate-400 line-through">
                                        ৳{{ number_format($prod->old_price, 2) }}
                                    </span>
                                @endif
                            </div>
                        </label>
                    @empty
                        <p class="text-xs text-slate-400 py-4 text-center">No products found in catalog.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right: Dispatch Settings (4 cols) -->
        <div class="lg:col-span-4 space-y-6">
            
            <!-- Delivery Channel Card -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-4">
                <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-satellite-dish text-brand-600"></i>
                    <span>Delivery Channel *</span>
                </h3>

                <div class="space-y-2.5">
                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition cursor-pointer">
                        <input type="radio" name="channel" value="both" {{ old('channel', 'both') === 'both' ? 'checked' : '' }} class="mt-0.5 text-brand-600 focus:ring-brand-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                <i class="fa-solid fa-envelope text-blue-600 text-xs"></i> + <i class="fa-solid fa-bell text-amber-500 text-xs"></i> Both (Email + In-App)
                            </span>
                            <span class="text-[11px] text-slate-400 block mt-0.5">Maximum reach across inboxes and portal notifications.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition cursor-pointer">
                        <input type="radio" name="channel" value="email" {{ old('channel') === 'email' ? 'checked' : '' }} class="mt-0.5 text-brand-600 focus:ring-brand-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                <i class="fa-solid fa-envelope text-blue-600 text-xs"></i> Email Only
                            </span>
                            <span class="text-[11px] text-slate-400 block mt-0.5">Sends styled HTML email to subscriber inboxes.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition cursor-pointer">
                        <input type="radio" name="channel" value="notification" {{ old('channel') === 'notification' ? 'checked' : '' }} class="mt-0.5 text-brand-600 focus:ring-brand-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                <i class="fa-solid fa-bell text-amber-500 text-xs"></i> In-App Notification Only
                            </span>
                            <span class="text-[11px] text-slate-400 block mt-0.5">Pops up immediately in registered customer dashboards.</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Target Audience Card -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-4">
                <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-users text-brand-600"></i>
                    <span>Target Audience *</span>
                </h3>

                <select name="target_audience" id="targetAudienceSelect" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-brand-600 text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white font-medium">
                    <option value="subscribers" {{ old('target_audience', 'subscribers') === 'subscribers' ? 'selected' : '' }}>
                        Active Subscribers ({{ number_format($activeSubscribersCount) }} recipients)
                    </option>
                    <option value="users" {{ old('target_audience') === 'users' ? 'selected' : '' }}>
                        Registered Users ({{ number_format($registeredUsersCount) }} recipients)
                    </option>
                    <option value="all" {{ old('target_audience') === 'all' ? 'selected' : '' }}>
                        Everyone (Subscribers & Users combined)
                    </option>
                </select>

                <div class="p-3 bg-purple-50 dark:bg-purple-950/40 border border-purple-100 dark:border-purple-900 rounded-xl flex items-center justify-between text-xs">
                    <span class="text-purple-800 dark:text-purple-300 font-semibold">Estimated Audience:</span>
                    <span class="font-black text-purple-900 dark:text-purple-200 text-sm" id="estimatedAudienceCount">
                        {{ number_format($activeSubscribersCount) }}
                    </span>
                </div>
            </div>

            <!-- Anti-Spam Queue Delay Card with Custom Seconds Support -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-4">
                <div>
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                        <span>Anti-Spam Email Throttling *</span>
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Staggers outgoing emails to prevent Gmail/Outlook rate-limiting and protect domain reputation.
                    </p>
                </div>

                <select name="email_delay" id="emailDelaySelect" onchange="toggleCustomDelayInput(this.value)" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-brand-600 text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white font-medium">
                    <option value="random_1_5" {{ old('email_delay', 'random_1_5') === 'random_1_5' ? 'selected' : '' }}>
                        ⚡ Random 1 – 5 Seconds per email (Recommended)
                    </option>
                    <option value="random_5_10" {{ old('email_delay') === 'random_5_10' ? 'selected' : '' }}>
                        🛡️ Random 5 – 10 Seconds per email (High Safety)
                    </option>
                    <option value="2" {{ old('email_delay') === '2' ? 'selected' : '' }}>
                        Fixed 2 Seconds per email
                    </option>
                    <option value="5" {{ old('email_delay') === '5' ? 'selected' : '' }}>
                        Fixed 5 Seconds per email
                    </option>
                    <option value="10" {{ old('email_delay') === '10' ? 'selected' : '' }}>
                        Fixed 10 Seconds per email
                    </option>
                    <option value="custom" {{ old('email_delay') === 'custom' || is_numeric(old('email_delay')) ? 'selected' : '' }}>
                        ⏱️ Custom Interval (Specify Exact Seconds)
                    </option>
                    <option value="none" {{ old('email_delay') === 'none' ? 'selected' : '' }}>
                        Immediate (No Delay)
                    </option>
                </select>

                <!-- Custom Delay Input (shown when 'custom' is selected) -->
                <div id="customDelayContainer" class="{{ old('email_delay') === 'custom' || is_numeric(old('email_delay')) ? '' : 'hidden' }} p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2">
                    <label for="custom_delay_seconds" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        Exact Delay per Email (Seconds):
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="number"
                               name="custom_delay_seconds"
                               id="custom_delay_seconds"
                               min="1"
                               max="600"
                               value="{{ old('custom_delay_seconds', is_numeric(old('email_delay')) ? old('email_delay') : 15) }}"
                               placeholder="e.g. 15"
                               class="w-32 h-10 px-3 text-sm bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:border-brand-600 text-slate-900 dark:text-white font-bold">
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold">seconds between emails</span>
                    </div>
                    <span class="text-[10px] text-slate-400 block">
                        Example: 15s means 4 emails/min. 30s means 2 emails/min.
                    </span>
                </div>

                <div class="text-[11px] text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/50 p-2.5 rounded-lg border border-slate-100 dark:border-slate-800 leading-relaxed">
                    <i class="fa-solid fa-info-circle text-blue-500 mr-1"></i>
                    In-app portal notifications are dispatched immediately without delay. The throttle applies only to outgoing emails.
                </div>
            </div>

            <!-- Submit Action Card -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-3">
                <button type="submit" id="submitBroadcastBtn" class="w-full py-3.5 px-4 bg-brand-800 hover:bg-brand-700 text-white dark:bg-brand-600 dark:hover:bg-brand-700 text-sm font-bold rounded-xl shadow-md transition cursor-pointer flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                    <span>Launch Broadcast</span>
                </button>

                <button type="button" onclick="openBroadcastPreview()" class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 text-xs font-semibold rounded-xl transition cursor-pointer">
                    <i class="fa-solid fa-eye text-xs mr-1"></i> Preview First
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Modal: Live Preview Modal -->
<div id="previewModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-3xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden animate-in fade-in duration-200">
        
        <!-- Modal Top Bar -->
        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-slate-800/40">
            <div class="flex items-center gap-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-eye text-purple-600"></i> Broadcast Preview
                </span>
                
                <!-- Tab Switchers -->
                <div class="flex items-center bg-slate-200 dark:bg-slate-800 rounded-lg p-0.5 text-xs">
                    <button type="button" id="tabBtnEmail" onclick="switchPreviewTab('email')" class="px-3 py-1 font-bold rounded-md bg-white text-brand-600 shadow-xs dark:bg-slate-700 dark:text-white transition">
                        Email View
                    </button>
                    <button type="button" id="tabBtnNotif" onclick="switchPreviewTab('notif')" class="px-3 py-1 font-semibold text-slate-600 dark:text-slate-300 transition">
                        In-App Notification
                    </button>
                </div>
            </div>

            <button type="button" onclick="closeBroadcastPreview()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Modal Body (Preview Container) -->
        <div class="p-4 sm:p-6 overflow-y-auto flex-1 bg-slate-100 dark:bg-slate-950">
            
            <!-- Email Preview Screen -->
            <div id="previewEmailScreen">
                <div id="previewEmailLoading" class="py-16 text-center text-slate-400">
                    <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 text-purple-600"></i>
                    <p class="text-xs font-medium">Generating email preview...</p>
                </div>
                <div id="previewEmailContent" class="hidden w-full rounded-xl overflow-hidden shadow-sm bg-white">
                    <iframe id="previewEmailFrame" class="w-full h-[640px] border-0" style="width: 100%; min-height: 620px; display: block;"></iframe>
                </div>
            </div>

            <!-- In-App Notification Preview Screen -->
            <div id="previewNotifScreen" class="hidden max-w-md mx-auto py-6">
                <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-lg space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa-solid fa-bell text-amber-500"></i> In-App Notification
                        </span>
                        <span class="text-[10px] text-slate-400 font-medium">Just now</span>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center shrink-0 text-base">
                            <i class="fa-solid fa-bullhorn"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="font-bold text-slate-900 dark:text-white text-xs leading-snug" id="notifPreviewTitle">
                                Campaign Title Preview
                            </h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed" id="notifPreviewDesc">
                                Short description / excerpt preview text...
                            </p>
                        </div>
                    </div>

                    <div class="pt-2 text-right">
                        <a href="javascript:void(0)" id="notifPreviewActionLink" class="inline-block px-3 py-1 rounded-lg bg-blue-600 text-white text-[11px] font-bold">
                            View Offer →
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2 bg-slate-50/50 dark:bg-slate-800/40">
            <button type="button" onclick="closeBroadcastPreview()" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                Close Preview
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- Quill.js 2.0.3 -->
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
    // Initialize Quill Editor
    const quill = new Quill('#quillEditor', {
        theme: 'snow',
        placeholder: 'Write your promotional message here... Highlight discounts, coupon codes, and special customer deals.',
        modules: {
            toolbar: [
                [{ 'header': [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ 'color': [] }, { 'background': [] }],
                [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                [{ 'align': [] }],
                ['link', 'clean']
            ]
        }
    });

    // Toggle custom delay input
    function toggleCustomDelayInput(val) {
        const container = document.getElementById('customDelayContainer');
        if (!container) return;
        if (val === 'custom') {
            container.classList.remove('hidden');
            document.getElementById('custom_delay_seconds')?.focus();
        } else {
            container.classList.add('hidden');
        }
    }

    // Handle form submit reliably without browser validation freeze
    const form = document.getElementById('broadcastForm');
    const hiddenDesc = document.getElementById('hiddenDescription');
    const submitBtn = document.getElementById('submitBroadcastBtn');
    let isConfirmed = false;

    form.addEventListener('submit', function(e) {
        if (isConfirmed) {
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Launching Broadcast...';
            submitBtn.classList.add('pointer-events-none', 'opacity-75');
            return true;
        }

        e.preventDefault();

        // Sync quill html into hidden textarea (optional description)
        const cleanText = quill.getText().trim();
        hiddenDesc.value = cleanText.length > 0 ? quill.root.innerHTML : '';

        const titleInput = document.getElementById('title');
        if (!titleInput.value.trim()) {
            titleInput.focus();
            if (typeof window.showAdminToast === 'function') {
                window.showAdminToast('Please enter a campaign title.', 'error');
            }
            return false;
        }

        if (typeof window.showAdminConfirm === 'function') {
            window.showAdminConfirm({
                title: 'Launch Broadcast Campaign?',
                message: 'Are you sure you want to launch this promotional broadcast? It will be processed safely in the background via queue jobs.',
                confirmText: 'Launch Broadcast',
                type: 'primary',
                onConfirm: function() {
                    isConfirmed = true;
                    form.submit();
                }
            });
        } else {
            isConfirmed = true;
            form.submit();
        }
    });

    // Product search filter
    const productSearchInput = document.getElementById('productSearchInput');
    productSearchInput?.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        document.querySelectorAll('.product-item-row').forEach(row => {
            const name = row.getAttribute('data-name') || '';
            if (name.includes(query)) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        });
    });

    // Target Audience count estimation
    const audienceSelect = document.getElementById('targetAudienceSelect');
    const estimatedCount = document.getElementById('estimatedAudienceCount');
    const activeSubs = {{ $activeSubscribersCount }};
    const registeredUsers = {{ $registeredUsersCount }};

    audienceSelect?.addEventListener('change', function() {
        if (this.value === 'subscribers') {
            estimatedCount.textContent = Number(activeSubs).toLocaleString();
        } else if (this.value === 'users') {
            estimatedCount.textContent = Number(registeredUsers).toLocaleString();
        } else {
            estimatedCount.textContent = Number(activeSubs + registeredUsers).toLocaleString();
        }
    });

    // Live Preview Logic
    const previewModal = document.getElementById('previewModal');
    const emailLoading = document.getElementById('previewEmailLoading');
    const emailContent = document.getElementById('previewEmailContent');
    const notifTitle = document.getElementById('notifPreviewTitle');
    const notifDesc = document.getElementById('notifPreviewDesc');
    const notifActionLink = document.getElementById('notifPreviewActionLink');

    function openBroadcastPreview() {
        previewModal.classList.remove('hidden');
        emailLoading.classList.remove('hidden');
        emailLoading.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-2xl mb-2 text-purple-600"></i><p class="text-xs font-medium">Generating email preview...</p>';
        emailContent.classList.add('hidden');
        switchPreviewTab('email');

        const titleVal = document.getElementById('title').value || 'Exclusive Promotional Deals';
        const shortDescVal = document.getElementById('short_description').value || 'Special offers curated for our valued customers.';
        const actionUrlVal = document.getElementById('action_url').value || '';
        const descHtml = quill.root.innerHTML;
        const channelVal = document.querySelector('input[name="channel"]:checked')?.value || 'both';

        // Gather checked product ids
        const productIds = [];
        document.querySelectorAll('input[name="product_ids[]"]:checked').forEach(cb => {
            productIds.push(cb.value);
        });

        notifTitle.textContent = titleVal;
        notifDesc.textContent = shortDescVal;
        if (notifActionLink) {
            notifActionLink.title = actionUrlVal ? 'Redirects to: ' + actionUrlVal : 'Redirects to default deal link';
        }

        // AJAX call to render email preview
        fetch("{{ route('admin.broadcasts.preview') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                title: titleVal,
                short_description: shortDescVal,
                description: descHtml,
                channel: channelVal,
                action_url: actionUrlVal,
                product_ids: productIds
            })
        })
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            if (data.success) {
                const iframe = document.getElementById('previewEmailFrame');
                if (iframe) {
                    const doc = iframe.contentDocument || iframe.contentWindow.document;
                    doc.open();
                    doc.write(data.email_html);
                    doc.close();
                }
                emailLoading.classList.add('hidden');
                emailContent.classList.remove('hidden');
            } else {
                throw new Error(data.message || 'Failed to render preview');
            }
        })
        .catch(err => {
            console.error(err);
            emailLoading.innerHTML = '<div class="py-8 text-center text-rose-500 text-xs font-semibold"><i class="fa-solid fa-triangle-exclamation text-2xl mb-2 text-rose-500 block"></i> Could not generate preview. Please try again.</div>';
        });
    }

    function closeBroadcastPreview() {
        previewModal.classList.add('hidden');
    }

    function switchPreviewTab(tab) {
        const btnEmail = document.getElementById('tabBtnEmail');
        const btnNotif = document.getElementById('tabBtnNotif');
        const screenEmail = document.getElementById('previewEmailScreen');
        const screenNotif = document.getElementById('previewNotifScreen');

        if (tab === 'email') {
            btnEmail.className = 'px-3 py-1 font-bold rounded-md bg-white text-brand-600 shadow-xs dark:bg-slate-700 dark:text-white transition';
            btnNotif.className = 'px-3 py-1 font-semibold text-slate-600 dark:text-slate-300 transition';
            screenEmail.classList.remove('hidden');
            screenNotif.classList.add('hidden');
        } else {
            btnNotif.className = 'px-3 py-1 font-bold rounded-md bg-white text-brand-600 shadow-xs dark:bg-slate-700 dark:text-white transition';
            btnEmail.className = 'px-3 py-1 font-semibold text-slate-600 dark:text-slate-300 transition';
            screenNotif.classList.remove('hidden');
            screenEmail.classList.add('hidden');
        }
    }
</script>
@endpush
