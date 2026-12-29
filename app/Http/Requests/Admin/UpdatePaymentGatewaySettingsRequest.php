<?php

namespace App\Http\Requests\Admin;

use App\Services\PaymentGatewayService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePaymentGatewaySettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_dgepay_enabled' => ['nullable', 'boolean'],
            'payment_moneybag_enabled' => ['nullable', 'boolean'],
            'moneybag_mode' => ['required', 'string', 'in:live,sandbox'],
            'moneybag_api_key' => ['nullable', 'string', 'max:255'],
            'moneybag_webhook_secret' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Rules that depend on more than one field.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('payment_dgepay_enabled') && ! $this->boolean('payment_moneybag_enabled')) {
                    $validator->errors()->add('payment_dgepay_enabled', 'At least one online payment gateway must stay on.');
                }

                if ($this->boolean('payment_moneybag_enabled')
                    && ! $this->filled('moneybag_api_key')
                    && app(PaymentGatewayService::class)->moneybagApiKey() === null) {
                    $validator->errors()->add('moneybag_api_key', 'Enter the Moneybag API key before turning Moneybag on.');
                }
            },
        ];
    }

    /**
     * Custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'moneybag_mode' => 'Moneybag Mode',
            'moneybag_api_key' => 'Moneybag API Key',
            'moneybag_webhook_secret' => 'Moneybag Webhook Secret',
        ];
    }
}
