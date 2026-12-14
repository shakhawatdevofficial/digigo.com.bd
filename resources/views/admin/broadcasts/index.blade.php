@extends('layouts.admin')

@section('title', 'Promotional Broadcasts - DigiGo Admin')

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
            <i class="fa-solid fa-bullhorn text-purple-600 dark:text-purple-400"></i>
            <span>Promotional Broadcasts</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Send bulk marketing emails and in-app portal notifications with attached products and anti-spam delay scheduling.
        </p>
    </div>

    <div>
        <a href="{{ route('admin.broadcasts.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-800 hover:bg-brand-700 text-white dark:bg-brand-600 dark:hover:bg-brand-700 text-sm font-semibold rounded-lg shadow-sm transition cursor-pointer">
            <i class="fa-solid fa-paper-plane text-xs"></i>
            <span>Create New Broadcast</span>
        </a>
    </div>
</div>

<!-- Stats Overview Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Campaigns</p>
            <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($stats['total_campaigns'] ?? 0) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950 dark:text-purple-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-bullhorn"></i>
        </div>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Active Subscribers</p>
            <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($stats['active_subscribers'] ?? 0) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-envelope-circle-check"></i>
        </div>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Registered Users</p>
            <p class="text-2xl font-black text-blue-600 dark:text-blue-400 mt-1">{{ number_format($stats['registered_users'] ?? 0) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950 dark:text-blue-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Dispatches</p>
            <p class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ number_format($stats['total_sent'] ?? 0) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950 dark:text-amber-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-paper-plane"></i>
        </div>
    </div>
</div>

<!-- Campaigns Table Card -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 font-semibold uppercase tracking-wider text-[11px]">
                    <th class="py-3 px-4">Campaign Title</th>
                    <th class="py-3 px-4">Channel</th>
                    <th class="py-3 px-4">Audience</th>
                    <th class="py-3 px-4">Delay Setting</th>
                    <th class="py-3 px-4">Products</th>
                    <th class="py-3 px-4">Dispatched</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">Created Date</th>
                    <th class="py-3 px-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                @forelse($campaigns as $camp)
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                        <!-- Title & Excerpt -->
                        <td class="py-3 px-4 max-w-xs">
                            <a href="{{ route('admin.broadcasts.show', $camp->id) }}" class="font-bold text-slate-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400 line-clamp-1">
                                {{ $camp->title }}
                            </a>
                            @if($camp->short_description)
                                <p class="text-[11px] text-slate-400 line-clamp-1 mt-0.5">
                                    {{ $camp->short_description }}
                                </p>
                            @endif
                        </td>

                        <!-- Channel -->
                        <td class="py-3 px-4 whitespace-nowrap">
                            @if($camp->channel === 'both')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300">
                                    <i class="fa-solid fa-envelope text-[9px]"></i> + <i class="fa-solid fa-bell text-[9px]"></i> Both
                                </span>
                            @elseif($camp->channel === 'email')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300">
                                    <i class="fa-solid fa-envelope text-[9px]"></i> Email Only
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                    <i class="fa-solid fa-bell text-[9px]"></i> In-App Only
                                </span>
                            @endif
                        </td>

                        <!-- Target Audience -->
                        <td class="py-3 px-4 whitespace-nowrap text-xs text-slate-600 dark:text-slate-300 capitalize">
                            @if($camp->target_audience === 'subscribers')
                                <span class="font-semibold text-emerald-700 dark:text-emerald-400">Subscribers</span>
                            @elseif($camp->target_audience === 'users')
                                <span class="font-semibold text-blue-700 dark:text-blue-400">Registered Users</span>
                            @else
                                <span class="font-semibold text-purple-700 dark:text-purple-400">Everyone</span>
                            @endif
                        </td>

                        <!-- Delay Setting -->
                        <td class="py-3 px-4 whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">
                            @if($camp->email_delay === 'random_1_5')
                                <span>1–5s Random</span>
                            @elseif($camp->email_delay === 'random_5_10')
                                <span>5–10s Random</span>
                            @elseif($camp->email_delay === 'none')
                                <span class="text-slate-400 italic">No Delay</span>
                            @else
                                <span>{{ $camp->email_delay }}s Delay</span>
                            @endif
                        </td>

                        <!-- Attached Products -->
                        <td class="py-3 px-4 whitespace-nowrap text-xs">
                            @php
                                $prodCount = is_array($camp->product_ids) ? count($camp->product_ids) : 0;
                            @endphp
                            @if($prodCount > 0)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 font-bold text-slate-700 dark:text-slate-300">
                                    <i class="fa-solid fa-tag text-[10px] text-brand-600"></i> {{ $prodCount }} {{ Str::plural('Product', $prodCount) }}
                                </span>
                            @else
                                <span class="text-slate-400 italic">None</span>
                            @endif
                        </td>

                        <!-- Sent Count -->
                        <td class="py-3 px-4 whitespace-nowrap text-xs font-bold text-slate-800 dark:text-slate-200">
                            {{ number_format($camp->sent_count) }}
                        </td>

                        <!-- Status -->
                        <td class="py-3 px-4 whitespace-nowrap">
                            @if($camp->status === 'completed')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                    <i class="fa-solid fa-circle-check text-[9px]"></i> Completed
                                </span>
                            @elseif($camp->status === 'processing')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                                    <i class="fa-solid fa-spinner fa-spin text-[9px]"></i> Sending...
                                </span>
                            @elseif($camp->status === 'queued')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                    <i class="fa-solid fa-clock text-[9px]"></i> Queued
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                                    <i class="fa-solid fa-triangle-exclamation text-[9px]"></i> Failed
                                </span>
                            @endif
                        </td>

                        <!-- Date -->
                        <td class="py-3 px-4 whitespace-nowrap text-slate-400 text-xs">
                            {{ $camp->created_at->format('M d, Y') }}
                            <span class="block text-[10px] text-slate-400">{{ $camp->created_at->format('h:i A') }}</span>
                        </td>

                        <!-- Actions -->
                        <td class="py-3 px-4 whitespace-nowrap text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.broadcasts.show', $camp->id) }}" class="p-2 text-slate-500 hover:text-brand-600 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition" title="View Broadcast Details">
                                    <i class="fa-solid fa-eye"></i>
                                </a>

                                <button type="button"
                                        class="js-custom-delete p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition cursor-pointer"
                                        data-action="{{ route('admin.broadcasts.destroy', $camp->id) }}"
                                        data-title="Delete Broadcast Log"
                                        data-message="Are you sure you want to delete this broadcast log? This action cannot be undone."
                                        title="Delete Log">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center">
                            <div class="w-12 h-12 rounded-full bg-purple-50 dark:bg-purple-950 text-purple-600 dark:text-purple-400 flex items-center justify-center mx-auto text-xl mb-3">
                                <i class="fa-solid fa-bullhorn"></i>
                            </div>
                            <h4 class="font-bold text-slate-800 dark:text-slate-200 text-sm">No broadcasts sent yet</h4>
                            <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1 mb-4">
                                Start promoting your best digital & physical products to your subscribers and users.
                            </p>
                            <a href="{{ route('admin.broadcasts.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-800 hover:bg-brand-700 text-white dark:bg-brand-600 text-xs font-bold rounded-lg transition">
                                <i class="fa-solid fa-plus text-[10px]"></i> Create First Campaign
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($campaigns->hasPages())
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">
            {{ $campaigns->links() }}
        </div>
    @endif
</div>
@endsection

