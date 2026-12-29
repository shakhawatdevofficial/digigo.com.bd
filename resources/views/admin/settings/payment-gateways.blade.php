@extends('layouts.admin')

@section('title', 'Payment Gateway Settings')

@section('admin_content')
@php
    $inputClass = 'w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-800 dark:text-slate-100 focus:outline-none focus:border-brand-600 focus:bg-white dark:focus:bg-slate-900 transition';
    $labelClass = 'block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider';
    // After a failed save show what the admin submitted: an unchecked box is absent from old input
    $isResubmission = $errors->any();
    $gateways = [
        [
            'field' => 'payment_dgepay_enabled',
            'name' => 'DGePay',
            'enabled' => $isResubmission ? (bool) old('payment_dgepay_enabled') : $dgepayEnabled,
        ],
        [
            'field' => 'payment_moneybag_enabled',
            'name' => 'Moneybag',
            'enabled' => $isResubmission ? (bool) old('payment_moneybag_enabled') : $moneybagEnabled,
        ],
    ];
@endphp
<form action="{{ route('admin.settings.payment-gateways.update') }}" method="POST" class="space-y-6">
    @csrf
    @method('PUT')

    <!-- Top Action & Breadcrumb Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-brand-600 transition">Dashboard</a>
                <span>/</span>
                <span>Configuration</span>
                <span>/</span>
                <span class="text-slate-800 dark:text-slate-200 font-medium">Payment Gateways</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Payment Gateways</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Choose which online payment gateways customers see at checkout.</p>
        </div>

        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
            <i class="fa-solid fa-floppy-disk text-xs"></i>
            <span>Save Settings</span>
        </button>
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex items-start gap-3 text-emerald-800 dark:text-emerald-300 text-sm shadow-xs">
            <i class="fa-solid fa-circle-check text-lg shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5"></i>
            <p class="text-xs mt-1">{{ session('success') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm shadow-xs space-y-1">
            <div class="flex items-center gap-2 font-bold text-rose-700 dark:text-rose-400">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                <span>Settings were not saved:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-600 dark:text-rose-300 pl-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Gateway Switches -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        <div class="flex items-center gap-2 mb-4 pb-2 border-b border-slate-100 dark:border-slate-800">
            <i class="fa-solid fa-toggle-on text-brand-600 dark:text-brand-400"></i>
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Checkout Gateways</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach($gateways as $gateway)
                <label class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">
                    <span>
                        <span class="block text-sm font-bold text-slate-800 dark:text-slate-100">{{ $gateway['name'] }}</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Show at checkout</span>
                    </span>
                    <input type="checkbox"
                           name="{{ $gateway['field'] }}"
                           value="1"
                           {{ $gateway['enabled'] ? 'checked' : '' }}
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500 w-5 h-5 cursor-pointer">
                </label>
            @endforeach
        </div>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-3">
            You can keep both on, but at least one must stay on. Cash on Delivery is not affected.
        </p>
    </div>

    <!-- Moneybag Credentials -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        <div class="flex items-center gap-2 mb-4 pb-2 border-b border-slate-100 dark:border-slate-800">
            <i class="fa-solid fa-key text-brand-600 dark:text-brand-400"></i>
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Moneybag Connection</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="moneybag_mode" class="{{ $labelClass }} mb-1.5">Mode <span class="text-rose-500">*</span></label>
                <select id="moneybag_mode" name="moneybag_mode" class="{{ $inputClass }}">
                    <option value="live" {{ old('moneybag_mode', $moneybagMode) === 'live' ? 'selected' : '' }}>Live (real payments)</option>
                    <option value="sandbox" {{ old('moneybag_mode', $moneybagMode) === 'sandbox' ? 'selected' : '' }}>Sandbox (testing only)</option>
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Live and Sandbox need different API keys. In Sandbox, test payments mark orders as paid.</p>
            </div>

            @foreach([
                ['field' => 'moneybag_api_key', 'label' => 'API Key', 'saved' => $hasApiKey, 'hint' => 'Merchant API key from your Moneybag portal. Stored encrypted.'],
                ['field' => 'moneybag_webhook_secret', 'label' => 'Webhook Secret', 'saved' => $hasWebhookSecret, 'hint' => 'Signing secret of the webhook you create in the Moneybag portal. Stored encrypted.'],
            ] as $credential)
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="{{ $credential['field'] }}" class="{{ $labelClass }}">{{ $credential['label'] }}</label>
                        @if($credential['saved'])
                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                                <i class="fa-solid fa-shield-halved"></i> Configured
                            </span>
                        @endif
                    </div>
                    <input type="password"
                           id="{{ $credential['field'] }}"
                           name="{{ $credential['field'] }}"
                           placeholder="{{ $credential['saved'] ? 'Leave blank to keep the current one' : 'Not set' }}"
                           autocomplete="new-password"
                           class="{{ $inputClass }} font-mono">
                    <p class="text-[11px] text-slate-400 mt-1">{{ $credential['hint'] }}</p>
                </div>
            @endforeach

            <div>
                <label for="moneybag_webhook_url" class="{{ $labelClass }} mb-1.5">Webhook URL</label>
                <input type="text" id="moneybag_webhook_url" value="{{ route('payment.moneybag.webhook') }}" readonly onclick="this.select()" class="{{ $inputClass }} font-mono">
                <p class="text-[11px] text-slate-400 mt-1">Add this in the Moneybag portal so payments are confirmed even if the customer closes the browser.</p>
            </div>
        </div>
    </div>
</form>
@endsection
