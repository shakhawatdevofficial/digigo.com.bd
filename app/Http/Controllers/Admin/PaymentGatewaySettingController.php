<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePaymentGatewaySettingsRequest;
use App\Models\Setting;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentGatewaySettingController extends Controller
{
    /**
     * Display the payment gateway settings page.
     */
    public function edit(PaymentGatewayService $paymentGateways): View
    {
        return view('admin.settings.payment-gateways', [
            'dgepayEnabled' => $paymentGateways->isSwitchedOn('dgepay'),
            'moneybagEnabled' => $paymentGateways->isSwitchedOn('moneybag'),
            'moneybagMode' => $paymentGateways->moneybagMode(),
            'hasApiKey' => $paymentGateways->moneybagApiKey() !== null,
            'hasWebhookSecret' => $paymentGateways->moneybagWebhookSecret() !== null,
        ]);
    }

    /**
     * Update which gateways are offered at checkout and the Moneybag credentials.
     */
    public function update(UpdatePaymentGatewaySettingsRequest $request, PaymentGatewayService $paymentGateways): RedirectResponse
    {
        foreach (array_keys(PaymentGatewayService::GATEWAYS) as $gateway) {
            $field = "payment_{$gateway}_enabled";
            Setting::set($field, $request->boolean($field) ? '1' : '0', 'payment', 'boolean');
        }

        Setting::set('moneybag_mode', $request->validated('moneybag_mode'), 'payment', 'text');

        // Only replace credentials when new ones are explicitly entered
        foreach (['moneybag_api_key', 'moneybag_webhook_secret'] as $field) {
            if ($request->filled($field)) {
                $paymentGateways->storeSecret($field, $request->validated($field));
            }
        }

        return redirect()->route('admin.settings.payment-gateways')
            ->with('success', 'Payment gateway settings have been updated.');
    }
}
