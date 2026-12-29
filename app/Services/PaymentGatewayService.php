<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class PaymentGatewayService
{
    /**
     * Online gateways in checkout display order. The order's payment_method column stores the key.
     *
     * @var array<string, string>
     */
    public const GATEWAYS = [
        'dgepay' => 'DgePay',
        'moneybag' => 'Moneybag',
    ];

    /**
     * Whether the admin has switched the gateway on. DGePay is on until changed, Moneybag is off.
     */
    public function isSwitchedOn(string $gateway): bool
    {
        return (bool) (int) Setting::get("payment_{$gateway}_enabled", $gateway === 'dgepay' ? '1' : '0');
    }

    /**
     * Gateways customers can pay with right now, as key => display name.
     *
     * @return array<string, string>
     */
    public function available(): array
    {
        return array_filter(
            self::GATEWAYS,
            fn (string $gateway): bool => $this->isSwitchedOn($gateway)
                && ($gateway !== 'moneybag' || $this->moneybagApiKey() !== null),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Moneybag merchant key: admin setting first, then .env.
     */
    public function moneybagApiKey(): ?string
    {
        return $this->secret('moneybag_api_key') ?? (config('services.moneybag.api_key') ?: null);
    }

    /**
     * Moneybag webhook signing secret: admin setting first, then .env.
     */
    public function moneybagWebhookSecret(): ?string
    {
        return $this->secret('moneybag_webhook_secret') ?? (config('services.moneybag.webhook_secret') ?: null);
    }

    /**
     * Either 'live' or 'sandbox'.
     */
    public function moneybagMode(): string
    {
        return Setting::get('moneybag_mode', config('services.moneybag.mode')) === 'sandbox' ? 'sandbox' : 'live';
    }

    /**
     * Store a credential encrypted at rest.
     */
    public function storeSecret(string $key, string $value): void
    {
        Setting::set($key, Crypt::encryptString($value), 'payment', 'password');
    }

    /**
     * Read an encrypted credential. Returns null when missing or no longer decryptable.
     */
    protected function secret(string $key): ?string
    {
        $encrypted = Setting::get($key);

        if (! $encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException $e) {
            report($e);

            return null;
        }
    }
}
