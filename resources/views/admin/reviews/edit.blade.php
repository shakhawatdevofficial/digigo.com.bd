@extends('layouts.admin')

@section('title', 'Edit Customer Review - DigiGo Admin')

@section('admin_content')
<!-- Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
            <a href="{{ route('admin.reviews.index') }}" class="hover:text-brand-600 transition flex items-center gap-1">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                <span>Customer Reviews</span>
            </a>
            <span>/</span>
            <span class="text-slate-800 dark:text-slate-200">Edit Review</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white flex items-center gap-2.5">
            <i class="fa-solid fa-pen-to-square text-brand-600 dark:text-brand-400"></i>
            <span>Edit Customer Review</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Moderate rating, filter improper language, remove inappropriate attachments, or change review status.
        </p>
    </div>

    <div class="flex items-center gap-2">
        <button type="button"
                class="js-custom-delete px-3.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950 dark:hover:bg-rose-900 dark:text-rose-300 text-xs font-bold border border-rose-200 dark:border-rose-900 transition cursor-pointer flex items-center gap-1.5"
                data-action="{{ route('admin.reviews.destroy', $review->id) }}"
                data-title="Delete Customer Review"
                data-message="Are you sure you want to permanently delete this review? This action cannot be undone."
                title="Delete Review">
            <i class="fa-solid fa-trash-can"></i>
            <span>Delete Review</span>
        </button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column: Review Form -->
    <div class="lg:col-span-2">
        <div class="p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
            <form action="{{ route('admin.reviews.update', $review->id) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Rating Selection -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Rating Stars *
                    </label>
                    <div class="flex items-center gap-2">
                        <select name="rating" id="adminRatingSelect" class="h-10 px-3 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white font-bold">
                            @for($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" {{ old('rating', $review->rating) == $i ? 'selected' : '' }}>
                                    {{ $i }} {{ $i === 1 ? 'Star' : 'Stars' }} ({{ str_repeat('★', $i) . str_repeat('☆', 5 - $i) }})
                                </option>
                            @endfor
                        </select>
                        <span class="text-xs text-slate-400">Current Rating: <strong>{{ $review->rating }}/5</strong></span>
                    </div>
                    @error('rating')
                        <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Review Status -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Review Moderation Status *
                    </label>
                    <select name="status" class="w-full sm:w-64 h-10 px-3 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white font-medium">
                        <option value="approved" {{ old('status', $review->status) === 'approved' ? 'selected' : '' }}>Approved (Visible on Store)</option>
                        <option value="pending" {{ old('status', $review->status) === 'pending' ? 'selected' : '' }}>Pending Moderation</option>
                        <option value="rejected" {{ old('status', $review->status) === 'rejected' ? 'selected' : '' }}>Rejected (Hidden from Store)</option>
                    </select>
                    @error('status')
                        <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Review Comment -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Review Comment & Feedback *
                    </label>
                    <textarea name="comment"
                              rows="6"
                              required
                              class="w-full p-4 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:bg-white focus:outline-none focus:border-brand-600 text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-100 transition">{{ old('comment', $review->comment) }}</textarea>
                    <span class="text-[11px] text-slate-400 mt-1 block">
                        Admin can clean inappropriate content, offensive language, or spam URLs.
                    </span>
                    @error('comment')
                        <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Attached Photos (with removal option) -->
                @if(!empty($review->images) && is_array($review->images))
                    <div class="pt-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                            Customer Attached Photos (Check to remove)
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach($review->images as $path)
                                @php
                                    $imgUrl = str_starts_with($path, 'http') ? $path : \Illuminate\Support\Facades\Storage::disk('public')->url($path);
                                @endphp
                                <div class="relative border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden group bg-slate-100 dark:bg-slate-800 p-1">
                                    <img src="{{ $imgUrl }}" alt="Attachment" class="w-full h-24 object-cover rounded-lg">
                                    <label class="mt-2 flex items-center gap-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400 cursor-pointer p-1">
                                        <input type="checkbox" name="remove_images[]" value="{{ $path }}" class="rounded text-rose-600 focus:ring-rose-500">
                                        <span>Remove this photo</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Form Submit Buttons -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                    <a href="{{ route('admin.reviews.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold text-xs sm:text-sm transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-800 hover:bg-brand-700 text-white dark:bg-brand-600 dark:hover:bg-brand-700 font-bold text-xs sm:text-sm shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-check mr-1.5"></i> Update Review
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Meta Information -->
    <div class="space-y-6">
        <!-- Customer Profile Card -->
        <div class="p-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs space-y-4">
            <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-user text-brand-600"></i>
                <span>Reviewer Details</span>
            </h3>
            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-slate-400 block text-[11px]">Customer Name:</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200 text-sm">{{ $review->user->name ?? 'Guest User' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Customer Email:</span>
                    <span class="text-slate-700 dark:text-slate-300">{{ $review->user->email ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Submitted On:</span>
                    <span class="text-slate-700 dark:text-slate-300 font-medium">
                        {{ $review->created_at->format('M d, Y h:i A') }} ({{ $review->created_at->diffForHumans() }})
                    </span>
                </div>
                @if($review->updated_at && $review->updated_at->ne($review->created_at))
                    <div>
                        <span class="text-slate-400 block text-[11px]">Last Updated On:</span>
                        <span class="text-amber-600 dark:text-amber-400 font-medium">
                            {{ $review->updated_at->format('M d, Y h:i A') }} ({{ $review->updated_at->diffForHumans() }})
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Product Card -->
        <div class="p-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs space-y-4">
            <h3 class="font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-box text-brand-600"></i>
                <span>Reviewed Product</span>
            </h3>
            @if($review->product)
                <div class="flex items-start gap-3">
                    @if($review->product->thumbnail)
                        <img src="{{ $review->product->thumbnail_url }}" alt="{{ $review->product->name }}" class="w-14 h-14 rounded-lg object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                    @endif
                    <div class="min-w-0">
                        <a href="{{ route('product.show', $review->product->slug) }}" target="_blank" class="font-bold text-slate-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400 text-xs block leading-snug line-clamp-2">
                            {{ $review->product->name }}
                        </a>
                        <p class="text-[11px] text-slate-400 mt-1">
                            Current Avg: <strong>{{ number_format((float)$review->product->rating, 1) }} ★</strong> ({{ $review->product->reviews_count }} reviews)
                        </p>
                    </div>
                </div>
            @else
                <p class="text-xs text-slate-400 italic">Associated product has been removed.</p>
            @endif
        </div>
    </div>
</div>
@endsection
