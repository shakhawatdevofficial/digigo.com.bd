<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Moneybag hosted checkout client.
 *
 * @see https://developers.moneybag.com.bd/docs
 */
class MoneybagService
{
    /** Order amounts Moneybag accepts, in BDT. */
    public const MIN_AMOUNT = 10;

    public const MAX_AMOUNT = 1000000;

    /** Seconds a signed webhook stays acceptable. Wide, because retries may keep the original timestamp. */
    protected const WEBHOOK_TOLERANCE = 86400;

    public function __construct(protected PaymentGatewayService $gateways) {}

    /**
     * Create a hosted checkout session for the order.
     *
     * @return array{success: bool, payment_url?: string, session_id?: string, message?: string}
     */
    public function initiatePayment(Order $order): array
    {
        $payload = [
            'order_id' => $order->order_number,
            'order_amount' => number_format((float) $order->total, 2, '.', ''),
            'currency' => 'BDT',
            'order_description' => "Order #{$order->order_number}",
            'checkout_source' => 'WEBSITE_CHECKOUT',
            'success_url' => route('checkout.moneybag.return', 'success'),
            'cancel_url' => route('checkout.moneybag.return', 'cancel'),
            'fail_url' => route('checkout.moneybag.return', 'fail'),
            'ipn_url' => route('payment.moneybag.webhook'),
            'customer' => [
                'name' => $order->customer_name,
                'email' => Str::limit($order->customer_email, 100, ''),
                'phone' => $order->customer_phone,
                'address' => Str::limit($order->street_address, 200, ''),
                'city' => Str::limit($order->district, 50, ''),
                'state' => $order->division,
                'postcode' => $order->postal_code,
                'country' => 'Bangladesh',
            ],
        ];

        try {
            $response = $this->client()->post('/payments/checkout', $payload);
        } catch (ConnectionException $e) {
            Log::error('Moneybag checkout connection error', ['order' => $order->order_number, 'error' => $e->getMessage()]);

            return ['success' => false, 'message' => 'Could not connect to Moneybag. Please try again.'];
        }

        $url = $response->json('data.checkout_url');
        $sessionId = $response->json('data.session_id');

        if (! $response->successful() || ! $response->json('success') || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            $this->logFailure('checkout', $response, ['order' => $order->order_number]);

            return ['success' => false, 'message' => 'Could not start the Moneybag payment. Please try again.'];
        }

        return ['success' => true, 'payment_url' => $url, 'session_id' => $sessionId];
    }

    /**
     * Fetch the authoritative state of a transaction.
     *
     * success only means Moneybag answered; use isPaid() to decide whether money was received.
     *
     * @return array{success: bool, data?: array<string, mixed>}
     */
    public function verifyPayment(string $transactionId): array
    {
        try {
            $response = $this->client()->get('/payments/verify/'.rawurlencode($transactionId));
        } catch (ConnectionException $e) {
            Log::error('Moneybag verify connection error', ['transaction' => $transactionId, 'error' => $e->getMessage()]);

            return ['success' => false];
        }

        $data = $response->json('data');

        if (! $response->successful() || ! $response->json('success') || ! is_array($data)) {
            $this->logFailure('verify', $response, ['transaction' => $transactionId]);

            return ['success' => false];
        }

        return ['success' => true, 'data' => $data];
    }

    /**
     * Whether the verified data proves this order was paid in full.
     *
     * @param  array<string, mixed>  $data
     */
    public function isPaid(array $data, Order $order): bool
    {
        return ($data['verified'] ?? false) === true
            && ($data['status'] ?? null) === 'SUCCESS'
            && ($data['order_id'] ?? null) === $order->order_number
            && ($data['currency'] ?? null) === 'BDT'
            && is_numeric($data['amount'] ?? null)
            && (int) round((float) $data['amount'] * 100) === (int) round((float) $order->total * 100);
    }

    /**
     * Check the HMAC-SHA256 signature over "<timestamp>.<raw body>".
     */
    public function hasValidSignature(string $rawBody, ?string $timestamp, ?string $signature, string $secret): bool
    {
        if (! $timestamp || ! $signature || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::WEBHOOK_TOLERANCE) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret), $signature);
    }

    protected function client(): PendingRequest
    {
        return Http::baseUrl(config('services.moneybag.'.$this->gateways->moneybagMode().'_url'))
            ->withHeaders(['X-Merchant-API-Key' => (string) $this->gateways->moneybagApiKey()])
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(25);
    }

    /**
     * Log a failed call without request data. Validation errors echo customer input, so only field and reason are kept.
     *
     * @param  array<string, string>  $context
     */
    protected function logFailure(string $operation, Response $response, array $context): void
    {
        $detail = $response->json('detail');

        Log::warning("Moneybag {$operation} failed", $context + [
            'http_status' => $response->status(),
            'message' => $response->json('message'),
            'errors' => is_array($detail)
                ? array_map(fn ($error) => is_array($error) ? array_intersect_key($error, ['loc' => 1, 'msg' => 1]) : null, $detail)
                : null,
        ]);
    }
}
