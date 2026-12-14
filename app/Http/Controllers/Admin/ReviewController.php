<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Display a listing of all customer reviews with search and filter.
     */
    public function index(Request $request): View
    {
        $query = Review::with(['user', 'product', 'order'])->latest();

        // Search by customer name, email, product name, or review text
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by star rating
        if ($rating = $request->query('rating')) {
            if ($rating === 'low') {
                $query->whereIn('rating', [1, 2]);
            } elseif (in_array((int) $rating, [1, 2, 3, 4, 5], true)) {
                $query->where('rating', (int) $rating);
            }
        }

        // Filter by product ID
        if ($productId = $request->query('product_id')) {
            $query->where('product_id', $productId);
        }

        $reviews = $query->paginate(15)->withQueryString();

        // Calculate statistics
        $stats = [
            'total' => Review::count(),
            'avg_rating' => round((float) Review::avg('rating'), 1),
            'five_star' => Review::where('rating', 5)->count(),
            'four_star' => Review::where('rating', 4)->count(),
            'three_star' => Review::where('rating', 3)->count(),
            'low_star' => Review::whereIn('rating', [1, 2])->count(),
        ];

        return view('admin.reviews.index', compact('reviews', 'stats'));
    }

    /**
     * Show the form for editing a review.
     */
    public function edit(Review $review): View
    {
        $review->load(['user', 'product']);

        return view('admin.reviews.edit', compact('review'));
    }

    /**
     * Update the specified review.
     */
    public function update(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:3', 'max:3000'],
            'status' => ['required', 'in:approved,pending,rejected'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string'],
        ]);

        $images = $review->images ?: [];

        // Handle image removals if requested by admin
        if (! empty($validated['remove_images'])) {
            foreach ($validated['remove_images'] as $imgToRemove) {
                if (($key = array_search($imgToRemove, $images, true)) !== false) {
                    unset($images[$key]);
                    if (! str_starts_with($imgToRemove, 'http') && Storage::disk('public')->exists($imgToRemove)) {
                        Storage::disk('public')->delete($imgToRemove);
                    }
                }
            }
            $images = array_values($images);
        }

        $review->update([
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
            'status' => $validated['status'],
            'images' => ! empty($images) ? $images : null,
        ]);

        // Recalculate product rating
        $review->product?->recalculateRating();

        return redirect()->route('admin.reviews.index')
            ->with('success', 'Review updated successfully.');
    }

    /**
     * Remove the specified review from storage.
     */
    public function destroy(Review $review): RedirectResponse
    {
        $product = $review->product;

        // Clean up attached images
        if (is_array($review->images)) {
            foreach ($review->images as $path) {
                if (! str_starts_with($path, 'http') && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $review->delete();

        // Recalculate product average rating
        $product?->recalculateRating();

        return redirect()->route('admin.reviews.index')
            ->with('success', 'Review deleted successfully.');
    }
}
