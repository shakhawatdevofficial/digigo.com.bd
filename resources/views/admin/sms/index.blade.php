@extends('layouts.admin')

@section('title', 'SMS Promotion - Promotional SMS Campaign')

@section('content')
<div class="space-y-6">
    <!-- Top Header Banner & Stats -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-600 to-indigo-500 text-white flex items-center justify-center shadow-lg shadow-brand-500/20">
                    <i class="fa-solid fa-comment-sms text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white">SMS Promotion Engine</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Send promotional and product marketing SMS via GenNet Push Gateway (mobilesms.store)</p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Balance Card -->
            <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/60">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider block">SMS Balance</span>
                    <span class="text-sm font-bold text-slate-900 dark:text-white">
                        @if(isset($balanceInfo['balance']) && $balanceInfo['balance'] !== null)
                            {{ number_format($balanceInfo['balance'], 2) }} <span class="text-[10px] font-normal text-slate-400">BDT</span>
                        @else
                            <span class="text-amber-500 text-xs">Token needed / Inactive</span>
                        @endif
                    </span>
                </div>
            </div>

            <!-- API Configuration Modal Trigger -->
            <button type="button" id="openSettingsBtn" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-50 text-brand-700 dark:bg-slate-800 dark:text-brand-400 border border-brand-200 dark:border-slate-700 hover:bg-brand-100 transition font-semibold text-xs">
                <i class="fa-solid fa-sliders"></i>
                <span>API Settings</span>
            </button>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 flex items-start gap-3">
            <i class="fa-solid fa-circle-check mt-0.5 text-base"></i>
            <div>
                <p class="font-semibold text-sm">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 flex items-start gap-3">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-base"></i>
            <div>
                <p class="font-semibold text-sm">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- Main Workspace Grid (Left: Form, Right: Live Recipient Preview) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left Side: Compose & Setup (7 Columns) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                    <i class="fa-regular fa-paper-plane text-brand-600"></i>
                    <span>Compose Promotional Campaign</span>
                </h2>

                <form action="{{ route('admin.sms.send') }}" method="POST" id="smsForm">
                    @csrf
                    <input type="hidden" name="uploaded_numbers_json" id="uploadedNumbersInput" value="[]">

                    <!-- Campaign Title -->
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Campaign Title <span class="text-slate-400 font-normal">(Optional, for tracking)</span>
                        </label>
                        <input type="text" name="title" id="campaignTitle" placeholder="e.g. Winter Flash Sale Promo" class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2.5 text-slate-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <!-- Recipient Selection Dropdown -->
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Recipient Type <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select name="recipient_type" id="recipientTypeSelect" class="w-full text-sm font-medium rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2.5 text-slate-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:outline-none appearance-none pr-10">
                                <option value="all_customers" selected>👥 All Registered Customers</option>
                                <option value="custom">✍️ Custom Phone Numbers (Comma Separated)</option>
                                <option value="excel_csv">📊 Upload Excel / CSV File</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-400">
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Conditional Option 1: All Customers Notice -->
                    <div id="boxAllCustomers" class="mb-4 p-4 rounded-xl bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/60 text-xs text-blue-900 dark:text-blue-300">
                        <div class="flex items-center gap-2 font-semibold mb-1">
                            <i class="fa-solid fa-users"></i>
                            <span>All Registered Customers Target</span>
                        </div>
                        <p class="text-blue-700 dark:text-blue-400 leading-relaxed">
                            সিস্টেমে রেজিস্টার্ড সকল কাস্টমারের ফোন নম্বর নেওয়া হবে (অ্যাডমিন অ্যাকাউন্ট স্বয়ংক্রিয়ভাবে বাদ দেওয়া হয়েছে)।
                        </p>
                    </div>

                    <!-- Conditional Option 2: Custom Numbers Input Field -->
                    <div id="boxCustomNumbers" class="mb-4 hidden">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Enter Phone Numbers <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[11px] text-slate-400">Separate with comma (,) or new line</span>
                        </div>
                        <textarea name="custom_numbers" id="customNumbersInput" rows="3" placeholder="01700000000, 01800000000, 01900000000" class="w-full text-sm font-mono rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-3 text-slate-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
                    </div>

                    <!-- Conditional Option 3: Excel/CSV Upload Area -->
                    <div id="boxExcelCsv" class="mb-4 p-4 rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 hidden">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                            <div>
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block">Upload Recipient File (.csv, .xlsx, .xls)</span>
                                <span class="text-[11px] text-slate-400">Excel বা CSV ফাইলে যেকোনো কলামে নম্বর থাকলে পার্স হবে</span>
                            </div>
                            <a href="{{ route('admin.sms.download-template') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 text-[11px] font-semibold hover:bg-emerald-100 transition whitespace-nowrap self-start">
                                <i class="fa-solid fa-file-csv"></i>
                                <span>Download Sample Template</span>
                            </a>
                        </div>

                        <div class="flex items-center gap-3">
                            <input type="file" id="csvFileInput" accept=".csv, .xlsx, .xls" class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 dark:file:bg-slate-700 dark:file:text-brand-400 hover:file:bg-brand-100 cursor-pointer">
                            <span id="fileUploadSpinner" class="text-xs text-brand-600 hidden items-center gap-1 font-semibold whitespace-nowrap">
                                <i class="fa-solid fa-spinner fa-spin"></i> Parsing...
                            </span>
                        </div>
                    </div>

                    <!-- SMS Message Content -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                SMS Body / Content <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-2 text-[11px] font-mono">
                                <span id="encodingBadge" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-semibold">
                                    English (GSM)
                                </span>
                                <span class="text-slate-500"><strong id="charCountLabel">0</strong> chars</span>
                                <span class="text-brand-600 font-bold">(<span id="smsPartLabel">1</span> SMS part)</span>
                            </div>
                        </div>
                        <textarea name="message" id="smsContentInput" rows="5" required placeholder="Type your promotional message here... e.g. প্রিয় গ্রাহক, আমাদের স্পেশাল অফারে যেকোনো কেনাকাটায় পাচ্ছেন ২০% ছাড়! ভিজিট করুন..." class="w-full text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-3 text-slate-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
                    </div>

                    <!-- Queue Delay Notice -->
                    <div class="flex items-center gap-3 p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/60 mb-6 text-xs text-amber-800 dark:text-amber-300">
                        <i class="fa-solid fa-hourglass-half text-amber-600 text-base"></i>
                        <div>
                            <span class="font-bold">Queue Random Delay (10 to 15 seconds):</span>
                            <span>টেলিকম ও গেটওয়ের অ্যান্টি-স্প্যাম সুরক্ষা নিশ্চিত করতে প্রতি SMS-এর মাঝে দৈবচয়নভাবে (Randomly) ১০ থেকে ১৫ সেকেন্ডের বিরতি রাখা হবে।</span>
                        </div>
                    </div>

                    <!-- Send Action Button -->
                    <div class="flex items-center justify-between pt-2">
                        <button type="submit" id="submitCampaignBtn" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-brand-600 text-white font-bold text-sm shadow-lg shadow-brand-500/25 hover:bg-brand-700 disabled:opacity-50 disabled:cursor-not-allowed transition">
                            <span id="submitBtnNormalText" class="flex items-center gap-2">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span>Start SMS Campaign (<span id="btnRecipientCount">0</span> Recipients)</span>
                            </span>
                            <span id="submitBtnLoadingText" class="hidden items-center gap-2">
                                <i class="fa-solid fa-spinner fa-spin"></i>
                                <span>Queueing Campaign...</span>
                            </span>
                        </button>

                        <button type="button" id="clearFormBtn" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200">
                            Clear Form
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right Side: Live Recipient Preview & Mobile Simulation (5 Columns) -->
        <div class="lg:col-span-5 space-y-6">
            
            <!-- Recipient Preview Box -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-list-check"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Recipients Preview</h3>
                            <p class="text-[11px] text-slate-400">Total Valid Numbers</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-50 text-brand-700 dark:bg-slate-800 dark:text-brand-400 border border-brand-200 dark:border-slate-700">
                        <span id="previewCountBadge">0</span> Recipients
                    </span>
                </div>

                <!-- Preview Numbers Scrollable List -->
                <div id="previewListContainer" class="h-64 overflow-y-auto space-y-1.5 pr-1 font-mono text-xs">
                    <!-- Populated dynamically -->
                </div>
            </div>

            <!-- Mobile Screen Preview -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
                    <i class="fa-solid fa-mobile-screen text-slate-400 text-sm"></i>
                    <h3 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">Mobile Handset Preview</h3>
                </div>

                <!-- Phone Mockup Frame -->
                <div class="mx-auto w-full max-w-[280px] bg-slate-100 dark:bg-slate-950 border-4 border-slate-800 rounded-[28px] p-3 shadow-inner">
                    <div class="w-16 h-3 bg-slate-800 rounded-full mx-auto mb-3"></div>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-3 min-h-[140px] flex flex-col justify-between border border-slate-200 dark:border-slate-800">
                        <div class="text-[10px] text-center text-slate-400 mb-2 font-mono">Today {{ date('h:i A') }}</div>
                        <div id="mobileSmsBubble" class="bg-brand-50 dark:bg-brand-950/50 border border-brand-200 dark:border-brand-900/60 text-slate-800 dark:text-slate-200 text-xs p-2.5 rounded-xl rounded-tl-none whitespace-pre-wrap leading-relaxed">Your promotional SMS message will appear right here...</div>
                        <div class="mt-2 text-right">
                            <span class="text-[9px] text-slate-400">Delivered</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Campaign History Table -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-brand-600"></i>
                    <span>Recent Campaigns History</span>
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Monitor queue sending progress and delivery records</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 dark:text-slate-400">
                <thead class="bg-slate-50 dark:bg-slate-800/60 uppercase text-[10px] font-bold text-slate-500 tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Campaign</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Progress (Sent / Failed)</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($campaigns as $camp)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                {{ $camp->title }}
                                <span class="block text-[11px] font-normal text-slate-400 truncate max-w-xs">{{ Str::limit($camp->message, 45) }}</span>
                            </td>
                            <td class="px-4 py-3 uppercase text-[10px] font-semibold text-slate-500">
                                {{ str_replace('_', ' ', $camp->recipient_type) }}
                            </td>
                            <td class="px-4 py-3 font-bold text-slate-800 dark:text-slate-200">
                                {{ $camp->total_recipients }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-emerald-600 font-semibold">{{ $camp->sent_count }} sent</span>
                                    <span>/</span>
                                    <span class="text-rose-500 font-semibold">{{ $camp->failed_count }} failed</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if($camp->status === 'completed')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Completed</span>
                                @elseif($camp->status === 'processing')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300 animate-pulse">Processing (10-15s delay)</span>
                                @elseif($camp->status === 'pending')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">In Queue</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300">Failed</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-400">
                                {{ $camp->created_at->format('d M, Y h:i A') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                                কোনো পূর্ববর্তী ক্যাম্পেইনের রেকর্ড পাওয়া যায়নি।
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($campaigns->hasPages())
            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800">
                {{ $campaigns->links() }}
            </div>
        @endif
    </div>

    <!-- API Settings Modal (Vanilla CSS + JS for 100% reliable opening and closing) -->
    <div id="settingsModal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg p-6 shadow-2xl relative">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-key text-brand-600"></i>
                    <h3 class="font-bold text-slate-900 dark:text-white">GenNet Push SMS Settings</h3>
                </div>
                <button type="button" id="closeSettingsBtn" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('admin.sms.settings.update') }}" method="POST">
                @csrf
                <div class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">API Base URL</label>
                        <input type="url" name="sms_base_url" value="{{ $savedBaseUrl }}" required class="w-full text-xs font-mono rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-slate-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <span class="text-[10px] text-slate-400 mt-1 block">Default: https://mobilesms.store</span>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">API Token (`api_token`)</label>
                        <input type="password" name="sms_api_token" value="{{ $savedApiToken }}" placeholder="$2y$12$..." required class="w-full text-xs font-mono rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-slate-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Sender ID / Brand Masking (`sid`)</label>
                        <input type="text" name="sms_sid" value="{{ $savedSid }}" placeholder="e.g. Fdet team" required class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-slate-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 mt-6 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" id="cancelSettingsBtn" class="px-4 py-2 rounded-xl text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 text-white font-bold text-xs shadow-md shadow-brand-500/20 hover:bg-brand-700 transition">
                        Save Gateway Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const settingsModal = document.getElementById('settingsModal');
    const openSettingsBtn = document.getElementById('openSettingsBtn');
    const closeSettingsBtn = document.getElementById('closeSettingsBtn');
    const cancelSettingsBtn = document.getElementById('cancelSettingsBtn');

    function openModal() {
        settingsModal.classList.remove('hidden');
        settingsModal.classList.add('flex');
    }

    function closeModal() {
        settingsModal.classList.add('hidden');
        settingsModal.classList.remove('flex');
    }

    if (openSettingsBtn) openSettingsBtn.addEventListener('click', openModal);
    if (closeSettingsBtn) closeSettingsBtn.addEventListener('click', closeModal);
    if (cancelSettingsBtn) cancelSettingsBtn.addEventListener('click', closeModal);

    // Close on backdrop click
    settingsModal.addEventListener('click', function(e) {
        if (e.target === settingsModal) {
            closeModal();
        }
    });

    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !settingsModal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Form & Recipient Handling
    const recipientTypeSelect = document.getElementById('recipientTypeSelect');
    const boxAllCustomers = document.getElementById('boxAllCustomers');
    const boxCustomNumbers = document.getElementById('boxCustomNumbers');
    const boxExcelCsv = document.getElementById('boxExcelCsv');
    const customNumbersInput = document.getElementById('customNumbersInput');
    const csvFileInput = document.getElementById('csvFileInput');
    const fileUploadSpinner = document.getElementById('fileUploadSpinner');
    const uploadedNumbersInput = document.getElementById('uploadedNumbersInput');
    const previewListContainer = document.getElementById('previewListContainer');
    const previewCountBadge = document.getElementById('previewCountBadge');
    const btnRecipientCount = document.getElementById('btnRecipientCount');
    const smsContentInput = document.getElementById('smsContentInput');
    const mobileSmsBubble = document.getElementById('mobileSmsBubble');
    const charCountLabel = document.getElementById('charCountLabel');
    const smsPartLabel = document.getElementById('smsPartLabel');
    const encodingBadge = document.getElementById('encodingBadge');
    const submitCampaignBtn = document.getElementById('submitCampaignBtn');
    const smsForm = document.getElementById('smsForm');
    const submitBtnNormalText = document.getElementById('submitBtnNormalText');
    const submitBtnLoadingText = document.getElementById('submitBtnLoadingText');
    const clearFormBtn = document.getElementById('clearFormBtn');

    let currentPreviewNumbers = [];
    let customDebounceTimeout = null;

    function renderPreviewList(numbers, isLoading = false) {
        currentPreviewNumbers = numbers || [];
        previewCountBadge.textContent = currentPreviewNumbers.length;
        btnRecipientCount.textContent = currentPreviewNumbers.length;

        if (isLoading) {
            previewListContainer.innerHTML = `
                <div class="h-full flex flex-col items-center justify-center text-slate-400 py-12">
                    <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 text-brand-600"></i>
                    <span>Fetching recipients...</span>
                </div>
            `;
            return;
        }

        if (currentPreviewNumbers.length === 0) {
            previewListContainer.innerHTML = `
                <div class="h-full flex flex-col items-center justify-center text-slate-400 py-12 text-center">
                    <i class="fa-regular fa-address-book text-3xl mb-2 stroke-[1.5]"></i>
                    <span class="text-xs">কোনো প্রাপক নম্বর পাওয়া যায়নি</span>
                    <span class="text-[10px] text-slate-400 mt-1">কাস্টম নম্বর লিখুন অথবা এক্সেল ফাইল আপলোড করুন</span>
                </div>
            `;
            return;
        }

        let html = '';
        currentPreviewNumbers.forEach((num, idx) => {
            html += `
                <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 text-slate-700 dark:text-slate-300">
                    <div class="flex items-center gap-2.5">
                        <span class="text-[10px] text-slate-400 w-5">${idx + 1}.</span>
                        <span class="font-semibold">${num}</span>
                    </div>
                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 font-sans font-medium">Valid</span>
                </div>
            `;
        });
        previewListContainer.innerHTML = html;
    }

    function fetchServerPreview(type) {
        renderPreviewList([], true);
        fetch(`{{ route('admin.sms.preview-recipients') }}?recipient_type=${type}`)
            .then(res => res.json())
            .then(data => {
                renderPreviewList(data.numbers || []);
            })
            .catch(err => {
                console.error(err);
                renderPreviewList([]);
            });
    }

    function parseCustomNumbers() {
        const text = customNumbersInput.value.trim();
        if (!text) {
            renderPreviewList([]);
            return;
        }
        const parts = text.split(/[\r\n,]+/);
        const valid = [];
        const seen = {};

        parts.forEach(p => {
            let cleaned = p.replace(/[^0-9]/g, '');
            if (cleaned.startsWith('01') && cleaned.length === 11) {
                cleaned = '88' + cleaned;
            } else if (cleaned.startsWith('1') && cleaned.length === 10) {
                cleaned = '880' + cleaned;
            }

            if (/^8801[3-9]\d{8}$/.test(cleaned) && !seen[cleaned]) {
                seen[cleaned] = true;
                valid.push(cleaned);
            }
        });

        renderPreviewList(valid);
    }

    function onRecipientTypeChange() {
        const val = recipientTypeSelect.value;
        boxAllCustomers.classList.add('hidden');
        boxCustomNumbers.classList.add('hidden');
        boxExcelCsv.classList.add('hidden');

        if (val === 'all_customers') {
            boxAllCustomers.classList.remove('hidden');
            fetchServerPreview('all_customers');
        } else if (val === 'custom') {
            boxCustomNumbers.classList.remove('hidden');
            parseCustomNumbers();
        } else if (val === 'excel_csv') {
            boxExcelCsv.classList.remove('hidden');
            try {
                const stored = JSON.parse(uploadedNumbersInput.value || '[]');
                renderPreviewList(stored);
            } catch(e) {
                renderPreviewList([]);
            }
        }
    }

    recipientTypeSelect.addEventListener('change', onRecipientTypeChange);

    customNumbersInput.addEventListener('input', function () {
        clearTimeout(customDebounceTimeout);
        customDebounceTimeout = setTimeout(parseCustomNumbers, 300);
    });

    // File Upload handling
    csvFileInput.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('file', file);
        formData.append('_token', '{{ csrf_token() }}');

        fileUploadSpinner.classList.remove('hidden');
        fileUploadSpinner.classList.add('flex');

        fetch('{{ route('admin.sms.parse-csv') }}', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            fileUploadSpinner.classList.add('hidden');
            fileUploadSpinner.classList.remove('flex');

            if (data.success) {
                uploadedNumbersInput.value = JSON.stringify(data.all_numbers || []);
                renderPreviewList(data.all_numbers || []);
                alert(`ফাইল থেকে ${data.count} টি সঠিক মোবাইল নম্বর লোড করা হয়েছে!`);
            } else {
                alert('ফাইল প্রসেসিং ব্যর্থ হয়েছে। অনুগ্রহ করে সঠিক ফাইল দিন।');
            }
        })
        .catch(err => {
            fileUploadSpinner.classList.add('hidden');
            fileUploadSpinner.classList.remove('flex');
            alert('ফাইল আপলোড সমস্যা: ' + err.message);
        });
    });

    // SMS Message Typing & Parts Calculation
    function updateSmsParts() {
        const text = smsContentInput.value;
        charCountLabel.textContent = text.length;

        mobileSmsBubble.textContent = text.trim() ? text : 'Your promotional SMS message will appear right here...';

        const isUnicode = /[^\u0000-\u00ff]/.test(text);

        if (isUnicode) {
            encodingBadge.textContent = 'Bangla (Unicode)';
            encodingBadge.classList.add('text-indigo-600', 'dark:text-indigo-400');
            const parts = text.length === 0 ? 1 : (text.length <= 70 ? 1 : Math.ceil(text.length / 67));
            smsPartLabel.textContent = parts;
        } else {
            encodingBadge.textContent = 'English (GSM)';
            encodingBadge.classList.remove('text-indigo-600', 'dark:text-indigo-400');
            const parts = text.length === 0 ? 1 : (text.length <= 160 ? 1 : Math.ceil(text.length / 153));
            smsPartLabel.textContent = parts;
        }
    }

    smsContentInput.addEventListener('input', updateSmsParts);

    // Submit Loading State
    smsForm.addEventListener('submit', function (e) {
        if (currentPreviewNumbers.length === 0) {
            e.preventDefault();
            alert('কোনো প্রাপক নম্বর পাওয়া যায়নি! অনুগ্রহ করে সঠিক নম্বর দিন।');
            return;
        }
        if (!smsContentInput.value.trim()) {
            e.preventDefault();
            alert('অনুগ্রহ করে SMS-এর বিষয়বস্তু লিখুন।');
            return;
        }

        submitCampaignBtn.disabled = true;
        submitBtnNormalText.classList.add('hidden');
        submitBtnLoadingText.classList.remove('hidden');
        submitBtnLoadingText.classList.add('flex');
    });

    if (clearFormBtn) {
        clearFormBtn.addEventListener('click', function () {
            document.getElementById('campaignTitle').value = '';
            customNumbersInput.value = '';
            csvFileInput.value = '';
            uploadedNumbersInput.value = '[]';
            smsContentInput.value = '';
            updateSmsParts();
            onRecipientTypeChange();
        });
    }

    // Initial load
    fetchServerPreview('all_customers');
    updateSmsParts();
});
</script>
@endsection
