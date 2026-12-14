<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReviewManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private User $otherCustomer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@digigo.test',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'user',
            'name' => 'Rahim Ahmed',
            'email' => 'rahim@digigo.test',
        ]);

        $this->otherCustomer = User::factory()->create([
            'role' => 'user',
            'name' => 'Karim Hasan',
            'email' => 'karim@digigo.test',
        ]);

        $category = Category::factory()->create([
            'name' => 'Streaming & OTT',
        ]);

        $this->product = Product::factory()->create([
            'name' => 'Netflix 4K UHD 1 Month',
            'product_type' => 'digital',
            'category_id' => $category->id,
            'price' => 350,
            'rating' => 5.0,
            'reviews_count' => 0,
        ]);

        // Customer has a qualifying paid digital order
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'customer_phone' => '01700000000',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'street_address' => 'Mirpur, Dhaka',
            'subtotal' => 350,
            'delivery_charge' => 0,
            'total' => 350,
            'payment_method' => 'dgepay',
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'title' => $this->product->name,
            'product_type' => 'digital',
            'unit_price' => 350,
            'quantity' => 1,
            'subtotal' => 350,
        ]);
    }

    public function test_customer_new_review_creates_admin_notification(): void
    {
        $response = $this->actingAs($this->customer)->post(route('product.review.store', $this->product->id), [
            'rating' => 5,
            'comment' => 'Great service! Fast activation within 5 minutes.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'rating' => 5,
        ]);

        // Check AdminNotification
        $this->assertDatabaseHas('admin_notifications', [
            'type' => 'review',
            'title' => 'New Review on '.$this->product->name,
            'is_read' => false,
        ]);

        $notification = AdminNotification::where('type', 'review')->latest()->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Rahim Ahmed', $notification->message);
        $this->assertStringContainsString('5-star', $notification->message);
    }

    public function test_customer_editing_review_creates_admin_notification_about_edit(): void
    {
        // 1. Initial review
        $review = Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'rating' => 5,
            'comment' => 'Initial positive review.',
            'status' => 'approved',
        ]);

        // 2. Customer updates/edits review
        $response = $this->actingAs($this->customer)->post(route('product.review.store', $this->product->id), [
            'rating' => 2,
            'comment' => 'Service stopped working after 3 days. Updating my review.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 2,
            'comment' => 'Service stopped working after 3 days. Updating my review.',
        ]);

        // Check Admin Notification specifies review was edited
        $this->assertDatabaseHas('admin_notifications', [
            'type' => 'review',
            'title' => 'Review Edited on '.$this->product->name,
        ]);

        $notification = AdminNotification::where('title', 'like', '%Review Edited%')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Rahim Ahmed', $notification->message);
        $this->assertEquals('edited', $notification->data['action'] ?? null);
    }

    public function test_customer_can_delete_their_own_review_and_recalculates_rating(): void
    {
        $review = Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'rating' => 1,
            'comment' => 'I want to delete this later.',
            'status' => 'approved',
        ]);

        $this->product->recalculateRating();
        $this->assertEquals(1.0, (float) $this->product->fresh()->rating);

        $response = $this->actingAs($this->customer)->delete(route('product.review.destroy', $review->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('reviews', [
            'id' => $review->id,
        ]);

        $this->assertEquals(0, $this->product->fresh()->reviews_count);
    }

    public function test_customer_cannot_delete_another_users_review(): void
    {
        $review = Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'rating' => 5,
            'comment' => 'Customer Rahim review.',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->otherCustomer)->delete(route('product.review.destroy', $review->id));
        $response->assertForbidden();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
        ]);
    }

    public function test_admin_can_view_reviews_index_with_filters(): void
    {
        Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'rating' => 1,
            'comment' => 'Fake negative review with improper text.',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reviews.index'));
        $response->assertOk();
        $response->assertSee('Customer Reviews');
        $response->assertSee('Fake negative review with improper text.');
        $response->assertSee('Rahim Ahmed');
    }

    public function test_admin_can_edit_customer_review(): void
    {
        $review = Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'rating' => 1,
            'comment' => 'Customer wrote bad review with offensive language.',
            'status' => 'approved',
        ]);

        $this->product->recalculateRating();
        $this->assertEquals(1.0, (float) $this->product->fresh()->rating);

        // Admin accesses edit page
        $editPageResponse = $this->actingAs($this->admin)->get(route('admin.reviews.edit', $review->id));
        $editPageResponse->assertOk();
        $editPageResponse->assertSee('Edit Customer Review');

        // Admin updates rating and moderates text
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.reviews.update', $review->id), [
            'rating' => 4,
            'comment' => 'Cleaned review text without offensive words.',
            'status' => 'approved',
        ]);

        $updateResponse->assertRedirect(route('admin.reviews.index'));
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 4,
            'comment' => 'Cleaned review text without offensive words.',
        ]);

        $this->assertEquals(4.0, (float) $this->product->fresh()->rating);
    }

    public function test_admin_can_delete_bad_or_malicious_review(): void
    {
        $review = Review::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'rating' => 1,
            'comment' => 'Intentionally malicious 1-star review by competitor.',
            'status' => 'approved',
        ]);

        $this->product->recalculateRating();
        $this->assertEquals(1.0, (float) $this->product->fresh()->rating);

        $response = $this->actingAs($this->admin)->delete(route('admin.reviews.destroy', $review->id));
        $response->assertRedirect(route('admin.reviews.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('reviews', [
            'id' => $review->id,
        ]);

        $this->assertEquals(0, $this->product->fresh()->reviews_count);
    }
}
