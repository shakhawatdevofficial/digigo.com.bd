@extends('layouts.admin')

@section('title', 'Product Reviews Management - DigiGo Admin')

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
            <i class="fa-solid fa-star text-amber-500"></i>
            <span>Customer Reviews</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Monitor, moderate, edit, and delete customer product reviews to maintain rating authenticity and protect store reputation.
        </p>
    </div>
</div>

<!-- Stats Overview Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Reviews</p>
            <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950 dark:text-blue-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-comments"></i>
        </div>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Average Rating</p>
            <p class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1 flex items-center gap-1.5">
                {{ $stats['avg_rating'] ?: '5.0' }}
                <i class="fa-solid fa-star text-base"></i>
            </p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950 dark:text-amber-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-chart-line"></i>
        </div>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">5-Star Reviews</p>
            <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($stats['five_star'] ?? 0) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-award"></i>
        </div>
    </div>

    <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Low Ratings (1-2★)</p>
            <p class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ number_format($stats['low_star'] ?? 0) }}</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950 dark:text-rose-400 flex items-center justify-center text-base">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
    </div>
</div>

<!-- Search & Filters -->
<div class="mb-6 p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
    <form action="{{ route('admin.reviews.index') }}" method="GET" class="flex flex-col sm:flex-row sm:items-center gap-3">
        <!-- Search Input -->
        <div class="relative flex-1">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </div>
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search by customer, product name, or review comment..."
                   class="w-full h-10 pl-9 pr-4 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 focus:bg-white text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-100 dark:focus:border-brand-500 transition">
        </div>

        <!-- Rating Filter -->
        <div class="w-full sm:w-48">
            <select name="rating" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Ratings</option>
                <option value="5" {{ request('rating') === '5' ? 'selected' : '' }}>5 Stars ★★★★★</option>
                <option value="4" {{ request('rating') === '4' ? 'selected' : '' }}>4 Stars ★★★★☆</option>
                <option value="3" {{ request('rating') === '3' ? 'selected' : '' }}>3 Stars ★★★☆☆</option>
                <option value="2" {{ request('rating') === '2' ? 'selected' : '' }}>2 Stars ★★☆☆☆</option>
                <option value="1" {{ request('rating') === '1' ? 'selected' : '' }}>1 Star ★☆☆☆☆</option>
                <option value="low" {{ request('rating') === 'low' ? 'selected' : '' }}>Low Ratings (1-2★)</option>
            </select>
        </div>

        <!-- Buttons -->
        <div class="flex items-center gap-2 shrink-0">
            <button type="submit" class="h-10 px-4 bg-brand-800 hover:bg-brand-700 text-white dark:bg-brand-600 dark:hover:bg-brand-700 text-xs sm:text-sm font-semibold rounded-lg transition cursor-pointer flex items-center gap-2">
                <i class="fa-solid fa-filter text-xs"></i>
                <span>Filter</span>
            </button>
            @if(request()->hasAny(['search', 'rating', 'product_id']))
                <a href="{{ route('admin.reviews.index') }}" class="h-10 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 text-xs sm:text-sm font-semibold rounded-lg transition cursor-pointer flex items-center justify-center" title="Reset Filters">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Reviews Table Card -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 font-semibold uppercase tracking-wider text-[11px]">
                    <th class="py-3 px-4">Customer</th>
                    <th class="py-3 px-4">Product</th>
                    <th class="py-3 px-4">Rating</th>
                    <th class="py-3 px-4">Comment & Attachments</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">Date</th>
                    <th class="py-3 px-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                @forelse($reviews as $rev)
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                        <!-- Customer -->
                        <td class="py-3 px-4 align-top">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-brand-50 text-brand-700 dark:bg-slate-800 dark:text-brand-300 font-extrabold flex items-center justify-center text-xs uppercase shrink-0">
                                    {{ substr($rev->user->name ?? 'U', 0, 1) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 dark:text-white truncate">
                                        {{ $rev->user->name ?? 'Unknown Customer' }}
                                    </p>
                                    <p class="text-[11px] text-slate-400 truncate">
                                        {{ $rev->user->email ?? 'No email' }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        <!-- Product -->
                        <td class="py-3 px-4 align-top">
                            @if($rev->product)
                                <div class="flex items-center gap-2 max-w-[220px]">
                                    @if($rev->product->thumbnail)
                                        <img src="{{ $rev->product->thumbnail_url }}" alt="{{ $rev->product->name }}" class="w-8 h-8 rounded object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                                    @endif
                                    <a href="{{ route('product.show', $rev->product->slug) }}" target="_blank" class="font-medium text-slate-800 dark:text-slate-200 hover:text-brand-600 dark:hover:text-brand-400 line-clamp-2 leading-snug">
                                        {{ $rev->product->name }}
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] ml-1 opacity-60"></i>
                                    </a>
                                </div>
                            @else
                                <span class="text-slate-400 italic">Deleted Product</span>
                            @endif
                        </td>

                        <!-- Rating Stars -->
                        <td class="py-3 px-4 align-top whitespace-nowrap">
                            <div class="flex items-center gap-1 text-amber-400 text-xs">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-solid fa-star {{ $i <= $rev->rating ? 'text-amber-400' : 'text-slate-200 dark:text-slate-700' }}"></i>
                                @endfor
                                <span class="font-black text-slate-800 dark:text-slate-200 ml-1.5 text-xs">({{ $rev->rating }}.0)</span>
                            </div>
                        </td>

                        <!-- Comment & Photos -->
                        <td class="py-3 px-4 align-top max-w-md">
                            <p class="text-slate-700 dark:text-slate-300 text-xs leading-relaxed break-words">
                                {{ $rev->comment }}
                            </p>
                            @if(!empty($rev->image_urls))
                                <div class="flex items-center gap-2 mt-2 flex-wrap">
                                    @foreach($rev->image_urls as $img)
                                        <a href="{{ $img }}" target="_blank" class="w-10 h-10 rounded border border-slate-200 dark:border-slate-700 overflow-hidden shrink-0 hover:opacity-80 transition block">
                                            <img src="{{ $img }}" alt="Review photo" class="w-full h-full object-cover">
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </td>

                        <!-- Status Badge -->
                        <td class="py-3 px-4 align-top whitespace-nowrap">
                            @if($rev->status === 'approved')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                    <i class="fa-solid fa-circle-check text-[9px]"></i> Approved
                                </span>
                            @elseif($rev->status === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border border-rose-200 dark:border-rose-900">
                                    <i class="fa-solid fa-circle-xmark text-[9px]"></i> Rejected
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border border-amber-200 dark:border-amber-900">
                                    <i class="fa-solid fa-clock text-[9px]"></i> Pending
                                </span>
                            @endif
                        </td>

                        <!-- Date -->
                        <td class="py-3 px-4 align-top whitespace-nowrap text-slate-400 text-xs">
                            {{ $rev->created_at->format('M d, Y') }}
                            <span class="block text-[10px] text-slate-400">{{ $rev->created_at->format('h:i A') }}</span>
                        </td>

                        <!-- Actions -->
                        <td class="py-3 px-4 align-top whitespace-nowrap text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.reviews.edit', $rev->id) }}" class="p-2 text-slate-500 hover:text-brand-600 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition" title="Edit Review">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>

                                <button type="button"
                                        class="js-custom-delete p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition cursor-pointer"
                                        data-action="{{ route('admin.reviews.destroy', $rev->id) }}"
                                        data-title="Delete Customer Review"
                                        data-message="Are you sure you want to permanently delete this customer review? The product average rating will be recalculated automatically."
                                        title="Delete Review">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center">
                            <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto text-xl mb-3">
                                <i class="fa-regular fa-star"></i>
                            </div>
                            <h4 class="font-bold text-slate-800 dark:text-slate-200 text-sm">No reviews found</h4>
                            <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1">
                                No customer reviews match your active filter criteria.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if($reviews->hasPages())
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">
            {{ $reviews->links() }}
        </div>
    @endif
</div>
@endsection
