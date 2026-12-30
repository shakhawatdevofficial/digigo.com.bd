@extends('layouts.admin')

@section('title', 'Visitor '.$visitor->ip)

@php
    $card = 'bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700/80 shadow-xs';
    $place = implode(', ', array_unique(array_filter([$visitor->city, $visitor->region, $visitor->country]))) ?: 'Unknown location';
    $time = fn ($date) => $date->format('d M Y, h:i A');
    $facts = [
        'Internet provider' => $visitor->isp ?? 'Unknown',
        'Device' => ucfirst($visitor->device).' · '.$visitor->os.' · '.$visitor->browser,
        'Came from' => $visitor->source === \App\Models\Visitor::DIRECT ? 'Direct (typed the address or a bookmark)' : $visitor->source,
        'First page' => $visitor->first_path,
        'Last page' => $visitor->last_path,
        'Pages opened' => number_format($visitor->page_views),
        'First visit' => $time($visitor->first_seen_at),
        'Last seen' => $visitor->is_online ? 'Online now' : $time($visitor->last_seen_at).' ('.$visitor->last_seen_at->diffForHumans().')',
    ];
@endphp

@section('content')
<div class="space-y-6">
    <a href="{{ route('admin.visitors.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-brand-600 dark:text-slate-400">
        <i class="fa-solid fa-arrow-left"></i> All visitors
    </a>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start">
        <div class="xl:col-span-3 space-y-6 min-w-0">
            <!-- Who -->
            <section class="{{ $card }} p-5">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-brand-50 dark:bg-slate-700 text-brand-600 dark:text-brand-300 flex items-center justify-center text-lg shrink-0">
                        <i class="{{ $visitor->device_icon }}"></i>
                    </div>
                    <div class="min-w-0">
                        <h1 class="flex items-center gap-2 text-base sm:text-lg font-black text-slate-900 dark:text-white">
                            @include('admin.visitors.partials.flag', ['code' => $visitor->country_code]) <span>{{ $place }}</span>
                        </h1>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-mono break-all mt-0.5">{{ $visitor->ip }}</p>
                    </div>
                    @if($visitor->is_online)
                        <span class="ml-auto inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Online</span>
                    @endif
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 mt-6 text-xs">
                    @foreach($facts as $label => $value)
                        <div class="min-w-0">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5 break-words">{{ $value }}</dd>
                        </div>
                    @endforeach
                    <div class="sm:col-span-2 min-w-0">
                        <dt class="text-slate-400">Account</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800 dark:text-slate-100 break-words">
                            @if($visitor->user)
                                <a href="{{ route('admin.users.edit', $visitor->user) }}" class="text-brand-600 dark:text-brand-400 hover:underline">{{ $visitor->user->name }}</a>
                                <span class="font-normal text-slate-500 dark:text-slate-400">· {{ $visitor->user->email }}{{ $visitor->user->phone ? ' · '.$visitor->user->phone : '' }}</span>
                            @else
                                Guest
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="mt-5 p-3 rounded-lg bg-slate-50 dark:bg-slate-900/60 border border-slate-100 dark:border-slate-700">
                    <p class="text-[11px] text-slate-400">Browser (user agent)</p>
                    <p class="text-[11px] font-mono text-slate-600 dark:text-slate-300 break-all mt-1">{{ $visitor->user_agent }}</p>
                </div>
            </section>

            <!-- Products -->
            <section class="{{ $card }} p-5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Products viewed</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ $visitor->user ? 'Everything '.$visitor->user->name.' looked at, on all their devices' : 'Everything this visitor looked at' }}</p>
                <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-700/70">
                    @forelse($products as $row)
                        <li class="flex items-center gap-3 py-2.5 text-xs">
                            <span class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-700 flex items-center justify-center overflow-hidden shrink-0">
                                @if($row->product->thumbnail_url)
                                    <img src="{{ $row->product->thumbnail_url }}" alt="" loading="lazy" class="w-full h-full object-cover">
                                @else
                                    <i class="fa-solid fa-box text-slate-400"></i>
                                @endif
                            </span>
                            <span class="min-w-0">
                                <a href="{{ route('product.show', $row->product->slug) }}" target="_blank" class="block truncate font-bold text-slate-800 dark:text-slate-100 hover:text-brand-600">{{ $row->product->name }}</a>
                                <span class="text-[11px] text-slate-400">Last viewed {{ \Illuminate\Support\Carbon::parse($row->last_viewed_at)->diffForHumans() }}</span>
                            </span>
                            <span class="ml-auto whitespace-nowrap font-bold text-slate-900 dark:text-white">{{ number_format($row->total) }} {{ Str::plural('view', $row->total) }}</span>
                        </li>
                    @empty
                        <li class="py-6 text-center text-xs text-slate-400">No product pages opened yet.</li>
                    @endforelse
                </ul>
            </section>

            @if($otherDevices->isNotEmpty())
                <section class="{{ $card }} p-5">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Other devices of this user</h2>
                    <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-700/70">
                        @foreach($otherDevices as $device)
                            <li>
                                <a href="{{ route('admin.visitors.show', $device) }}" class="flex items-center gap-3 py-2.5 text-xs text-slate-600 dark:text-slate-300 hover:text-brand-600">
                                    <i class="{{ $device->device_icon }} w-4 text-center text-slate-400"></i>
                                    <span class="font-semibold">{{ $device->os }} · {{ $device->browser }}</span>
                                    <span class="truncate text-slate-400">{{ $device->location }}</span>
                                    <span class="ml-auto whitespace-nowrap text-slate-400">{{ $device->last_seen_at->diffForHumans() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <!-- Pages -->
        <section class="{{ $card }} p-5 xl:col-span-2 min-w-0">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Pages visited</h2>
                <p class="text-[11px] text-slate-400">Latest {{ number_format($pageViews->count()) }} of {{ number_format($visitor->page_views) }}</p>
            </div>
            <ol class="mt-3 divide-y divide-slate-100 dark:divide-slate-700/70 max-h-[720px] overflow-y-auto">
                @forelse($pageViews as $view)
                    <li class="flex items-start justify-between gap-3 py-2.5 pr-2 text-xs">
                        <span class="min-w-0">
                            <span class="block font-semibold text-slate-800 dark:text-slate-100 break-all">{{ $view->path }}</span>
                            @if($view->title)<span class="block text-[11px] text-slate-400 truncate">{{ $view->title }}</span>@endif
                            {{-- Shared device: say who was logged in when it was not the account above --}}
                            @if($view->user_id && $view->user_id !== $visitor->user_id)<span class="block text-[11px] text-amber-600 dark:text-amber-400">Logged in as {{ $view->user?->name }}</span>@endif
                        </span>
                        <time datetime="{{ $view->created_at->toIso8601String() }}" title="{{ $time($view->created_at) }}" class="whitespace-nowrap text-[11px] text-slate-400">{{ $view->created_at->diffForHumans(short: true) }}</time>
                    </li>
                @empty
                    <li class="py-6 text-center text-xs text-slate-400">No pages in the log.</li>
                @endforelse
            </ol>
        </section>
    </div>

    <p class="text-[11px] text-slate-400 dark:text-slate-500 text-center">Locations are estimates based on the IP address.</p>
</div>
@endsection
