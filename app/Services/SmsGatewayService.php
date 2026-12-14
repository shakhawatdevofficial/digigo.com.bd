<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SmsGatewayService
{
    protected string $baseUrl;

    protected string $apiToken;

    protected string $sid;

    public function __construct()
    {
        $this->baseUrl = rtrim(Setting::get('sms_base_url', config('sms.base_url', 'https://mobilesms.store')), '/');
        $this->apiToken = Setting::get('sms_api_token', config('sms.api_token', ''));
        $this->sid = Setting::get('sms_sid', config('sms.sid', ''));
    }

    /**
     * Normalize Bangladesh phone number to 8801XXXXXXXXX or 01XXXXXXXXX as needed.
     */
    public function formatPhoneNumber(string $number): string
    {
        // Remove spaces, dashes, parentheses
        $cleaned = preg_replace('/[^0-9]/', '', $number);

        if (Str::startsWith($cleaned, '8801')) {
            return $cleaned;
        }

        if (Str::startsWith($cleaned, '01')) {
            return '88'.$cleaned;
        }

        if (Str::startsWith($cleaned, '1') && strlen($cleaned) === 10) {
            return '880'.$cleaned;
        }

        return $cleaned;
    }

    /**
     * Check if a phone number is a valid 11-digit BD number (with or without 88 prefix).
     */
    public function isValidBangladeshiNumber(string $number): bool
    {
        $formatted = $this->formatPhoneNumber($number);

        return (bool) preg_match('/^8801[3-9]\d{8}$/', $formatted);
    }

    /**
     * Send a single SMS via GenNet Push Gateway (mobilesms.store).
     *
     * @return array{success: bool, status_code: int|null, message: string, reference_id: string|null, csms_id: string, response: mixed}
     */
    public function sendSingleSms(string $recipientPhone, string $message, ?string $customCsmsId = null): array
    {
        $phone = $this->formatPhoneNumber($recipientPhone);
        $csmsId = $customCsmsId ?: strtoupper(Str::random(20));

        if (empty($this->apiToken) || empty($this->sid)) {
            Log::warning('SMS credentials not set in Settings/ENV.');

            return [
                'success' => false,
                'status_code' => 4001,
                'message' => 'SMS Gateway credentials (API Token or SID) are missing.',
                'reference_id' => null,
                'csms_id' => $csmsId,
                'response' => null,
            ];
        }

        $endpoint = "{$this->baseUrl}/api/v3/send-sms";

        try {
            $response = Http::asJson()->timeout(30)->post($endpoint, [
                'api_token' => $this->apiToken,
                'sid' => $this->sid,
                'msisdn' => $phone,
                'sms' => $message,
                'csms_id' => $csmsId,
            ]);

            $body = $response->json();
            $isSuccess = ($response->successful() && isset($body['status']) && strtoupper($body['status']) === 'SUCCESS');

            $referenceId = null;
            if (isset($body['smsinfo'][0]['reference_id'])) {
                $referenceId = $body['smsinfo'][0]['reference_id'];
            }

            return [
                'success' => $isSuccess,
                'status_code' => $body['status_code'] ?? $response->status(),
                'message' => $body['error_message'] ?? ($isSuccess ? 'Success' : 'Failed to send SMS'),
                'reference_id' => $referenceId,
                'csms_id' => $csmsId,
                'response' => $body,
            ];
        } catch (\Throwable $e) {
            Log::error('SMS Gateway Error: '.$e->getMessage());

            return [
                'success' => false,
                'status_code' => 5000,
                'message' => 'Connection Exception: '.$e->getMessage(),
                'reference_id' => null,
                'csms_id' => $csmsId,
                'response' => null,
            ];
        }
    }

    /**
     * Get available SMS Balance.
     *
     * @return array{success: bool, balance: float|null, raw: mixed}
     */
    public function getBalance(): array
    {
        if (empty($this->apiToken)) {
            return ['success' => false, 'balance' => null, 'raw' => 'Missing token'];
        }

        $endpoint = "{$this->baseUrl}/api/v3/balance";

        try {
            $response = Http::timeout(15)->get($endpoint, [
                'api_token' => $this->apiToken,
            ]);

            $body = $response->json();

            $balance = null;
            if (isset($body['smsinfo']['balance_info'][0]['sms_balance'])) {
                $balance = (float) $body['smsinfo']['balance_info'][0]['sms_balance'];
            }

            return [
                'success' => isset($body['status']) && strtoupper($body['status']) === 'SUCCESS',
                'balance' => $balance,
                'raw' => $body,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'balance' => null, 'raw' => $e->getMessage()];
        }
    }
}
