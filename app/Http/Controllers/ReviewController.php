<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReviewController extends Controller
{
    /**
     * Store a newly created product review with optional multiple photos.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        // Check review eligibility
        if (! $product->canUserReview($user)) {
            return back()->with('error', 'You are not eligible to review this product yet. For physical items, your order must be completed/delivered. For digital products, payment must be completed.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:3', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // 5MB max each
        ]);

        // Find qualifying order ID
        $order = Order::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhere('customer_email', $user->email);
        })->whereHas('items', function ($itemQ) use ($product) {
            $itemQ->where('product_id', $product->id);
        })->latest()->first();

        // Handle multiple image uploads
        $imagePaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                if ($photo->isValid()) {
                    $filename = 'review_'.Str::random(16).'.'.$photo->getClientOriginalExtension();
                    $path = $photo->storeAs('reviews', $filename, 'public');
                    $imagePaths[] = $path;
                }
            }
        }

        // Create or update existing user review for this product
        $existing = Review::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existingImages = $existing->images ?: [];
            $allImages = array_merge($existingImages, $imagePaths);

            $existing->update([
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
                'images' => ! empty($allImages) ? $allImages : null,
                'status' => 'approved',
            ]);

            // Notify admin about review edit
            AdminNotification::create([
                'type' => 'review',
                'title' => 'Review Edited on '.$product->name,
                'message' => 'Customer '.$user->name.' updated their review for "'.$product->name.'" ('.$validated['rating'].' stars).',
                'link' => route('admin.reviews.index'),
                'data' => [
                    'review_id' => $existing->id,
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'rating' => $validated['rating'],
                    'action' => 'edited',
                ],
            ]);

            $message = 'Your review has been updated successfully!';
        } else {
            $review = Review::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'order_id' => $order?->id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
                'images' => ! empty($imagePaths) ? $imagePaths : null,
                'status' => 'approved',
            ]);

            // Notify admin about new review
            AdminNotification::create([
                'type' => 'review',
                'title' => 'New Review on '.$product->name,
                'message' => 'Customer '.$user->name.' posted a '.$validated['rating'].'-star review on "'.$product->name.'".',
                'link' => route('admin.reviews.index'),
                'data' => [
                    'review_id' => $review->id,
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'rating' => $validated['rating'],
                    'action' => 'created',
                ],
            ]);

            $message = 'Thank you! Your product review has been submitted successfully.';
        }

        // Recalculate average rating & reviews count on product
        $product->recalculateRating();

        return back()->with('success', $message);
    }

    /**
     * Delete a review (Customer deleting their own review or Admin deleting).
     */
    public function destroy(Review $review): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || ($user->id !== $review->user_id && $user->role !== 'admin')) {
            abort(403, 'Unauthorized action.');
        }

        $product = $review->product;

        // Delete uploaded review images from public disk
        if (is_array($review->images)) {
            foreach ($review->images as $path) {
                if (! str_starts_with($path, 'http') && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $review->delete();

        $product?->recalculateRating();

        return back()->with('success', 'Review deleted successfully.');
    }
}
