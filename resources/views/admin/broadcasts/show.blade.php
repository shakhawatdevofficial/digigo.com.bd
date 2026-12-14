@extends('layouts.admin')

@section('title', 'Broadcast Details - DigiGo Admin')

@section('admin_content')
<!-- Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
            <a href="{{ route('admin.broadcasts.index') }}" class="hover:text-brand-600 transition flex items-center gap-1">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                <span>Broadcasts</span>
            </a>
            <span>/</span>
            <span class="text-slate-800 dark:text-slate-200">Campaign Details</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
            <i class="fa-solid fa-bullhorn text-purple-600 dark:text-purple-400"></i>
            <span>{{ $broadcast->title }}</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Dispatched on {{ $broadcast->created_at->format('M d, Y h:i A') }} ({{ $broadcast->created_at->diffForHumans() }})
        </p>
    </div>

    <div class="flex items-center gap-2">
        <button type="button"
                class="js-custom-delete px-3.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950 dark:hover:bg-rose-900 dark:text-rose-300 text-xs font-bold border border-rose-200 dark:border-rose-900 transition cursor-pointer flex items-center gap-1.5"
                data-action="{{ route('admin.broadcasts.destroy', $broadcast->id) }}"
                data-title="Delete Broadcast Log"
                data-message="Are you sure you want to delete this broadcast log? This action cannot be undone."
                title="Delete Log">
            <i class="fa-solid fa-trash-can"></i>
            <span>Delete Log</span>
        </button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    
    <!-- Left: Email Template Preview (8 cols) -->
    <div class="lg:col-span-8 space-y-4">
        <div class="p-4 bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800 mb-4 px-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-envelope-open text-purple-600"></i> Delivered Email Content
                </span>
                <span class="text-xs text-slate-400 font-mono">HTML Template View</span>
            </div>
            
            <div class="bg-white rounded-xl shadow-xs overflow-hidden">
                @include('emails.broadcast_promotional', ['campaign' => $broadcast, 'products' => $products, 'unsubscribeUrl' => $unsubscribeUrl])
            </div>
        </div>
    </div>

    <!-- Right: Campaign Metrics & Info (4 cols) -->
    <div class="lg:col-span-4 space-y-6">
        
        <!-- Summary Stats Card -->
        <div class="p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs space-y-4">
            <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-chart-pie text-brand-600"></i>
                <span>Delivery Statistics</span>
            </h3>

            <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                    <span class="text-slate-400">Status:</span>
                    @if($broadcast->status === 'completed')
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                            <i class="fa-solid fa-circle-check text-[10px]"></i> Completed
                        </span>
                    @elseif($broadcast->status === 'processing')
                        <span class="font-bold text-blue-600 dark:text-blue-400 flex items-center gap-1">
                            <i class="fa-solid fa-spinner fa-spin text-[10px]"></i> Processing
                        </span>
                    @elseif($broadcast->status === 'queued')
                        <span class="font-bold text-amber-600 dark:text-amber-400 flex items-center gap-1">
                            <i class="fa-solid fa-clock text-[10px]"></i> Queued
                        </span>
                    @else
                        <span class="font-bold text-rose-600 dark:text-rose-400 flex items-center gap-1">
                            <i class="fa-solid fa-triangle-exclamation text-[10px]"></i> Failed
                        </span>
                    @endif
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                    <span class="text-slate-400">Total Dispatched:</span>
                    <span class="font-black text-slate-900 dark:text-white text-sm">
                        {{ number_format($broadcast->sent_count) }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                    <span class="text-slate-400">Delivery Channel:</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200 capitalize">
                        {{ $broadcast->channel }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                    <span class="text-slate-400">Target Audience:</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200 capitalize">
                        {{ $broadcast->target_audience }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-2 border-b border-slate-100 dark:border-slate-800">
                    <span class="text-slate-400">Anti-Spam Delay:</span>
                    <span class="font-semibold text-slate-700 dark:text-slate-300">
                        @if($broadcast->email_delay === 'random_1_5')
                            1–5s Random
                        @elseif($broadcast->email_delay === 'random_5_10')
                            5–10s Random
                        @elseif($broadcast->email_delay === 'none')
                            No Delay
                        @else
                            {{ $broadcast->email_delay }}s Delay
                        @endif
                    </span>
                </div>

                <div class="flex items-center justify-between py-2">
                    <span class="text-slate-400">Author:</span>
                    <span class="font-semibold text-slate-800 dark:text-slate-200">
                        {{ $broadcast->author->name ?? 'Admin' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Attached Products Showcase List -->
        @if($products->isNotEmpty())
            <div class="p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs space-y-3">
                <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-tags text-brand-600"></i>
                    <span>Attached Products ({{ $products->count() }})</span>
                </h3>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($products as $prod)
                        <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if($prod->thumbnail)
                                    <img src="{{ $prod->thumbnail_url }}" alt="{{ $prod->name }}" class="w-8 h-8 rounded-lg object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('product.show', $prod->slug) }}" target="_blank" class="text-xs font-bold text-slate-800 dark:text-slate-200 hover:text-brand-600 dark:hover:text-brand-400 truncate block">
                                        {{ $prod->name }}
                                    </a>
                                    <span class="text-[10px] text-slate-400">৳{{ number_format($prod->effective_price, 2) }}</span>
                                </div>
                            </div>
                            <a href="{{ route('product.show', $prod->slug) }}" target="_blank" class="text-slate-400 hover:text-brand-600 text-xs shrink-0" title="View Storefront">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

