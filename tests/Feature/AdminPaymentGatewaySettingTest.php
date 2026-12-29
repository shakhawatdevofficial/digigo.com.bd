<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\PaymentGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPaymentGatewaySettingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.moneybag.api_key' => null, 'services.moneybag.webhook_secret' => null, 'services.moneybag.mode' => 'live']);

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_non_admin_cannot_view_or_change_settings(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.settings.payment-gateways'))->assertRedirect();
        $this->actingAs($user)->put(route('admin.settings.payment-gateways.update'), [
            'payment_moneybag_enabled' => '1', 'moneybag_mode' => 'live', 'moneybag_api_key' => 'x',
        ])->assertRedirect();

        $this->assertDatabaseMissing('settings', ['key' => 'payment_moneybag_enabled']);
    }

    public function test_defaults_keep_dgepay_on_and_moneybag_off(): void
    {
        $this->assertSame(['dgepay'], array_keys(app(PaymentGatewayService::class)->available()));

        $this->actingAs($this->admin)->get(route('admin.settings.payment-gateways'))
            ->assertOk()
            ->assertSee(route('payment.moneybag.webhook'));
    }

    /**
     * @param  array<string, string>  $switches
     * @param  list<string>  $expected
     */
    #[DataProvider('allowedCombinations')]
    public function test_admin_can_choose_gateways(array $switches, array $expected): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.payment-gateways.update'), $switches + ['moneybag_mode' => 'live', 'moneybag_api_key' => 'test-key'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.settings.payment-gateways'));

        $this->assertSame($expected, array_keys(app(PaymentGatewayService::class)->available()));
    }

    /**
     * @return array<string, array{array<string, string>, list<string>}>
     */
    public static function allowedCombinations(): array
    {
        return [
            'both on' => [['payment_dgepay_enabled' => '1', 'payment_moneybag_enabled' => '1'], ['dgepay', 'moneybag']],
            'only dgepay' => [['payment_dgepay_enabled' => '1'], ['dgepay']],
            'only moneybag' => [['payment_moneybag_enabled' => '1'], ['moneybag']],
        ];
    }

    public function test_both_gateways_cannot_be_switched_off(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.payment-gateways.update'), ['moneybag_mode' => 'live'])
            ->assertSessionHasErrors('payment_dgepay_enabled');

        $this->assertSame(['dgepay'], array_keys(app(PaymentGatewayService::class)->available()));
    }

    public function test_moneybag_cannot_be_switched_on_without_api_key(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.payment-gateways.update'), ['payment_moneybag_enabled' => '1', 'moneybag_mode' => 'live'])
            ->assertSessionHasErrors('moneybag_api_key');
    }

    public function test_credentials_are_encrypted_hidden_and_kept_when_left_blank(): void
    {
        $settings = ['payment_moneybag_enabled' => '1', 'moneybag_mode' => 'sandbox'];

        $this->actingAs($this->admin)->put(route('admin.settings.payment-gateways.update'), $settings + [
            'moneybag_api_key' => 'super-secret-key',
            'moneybag_webhook_secret' => 'super-secret-hook',
        ])->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('super-secret', (string) Setting::where('key', 'moneybag_api_key')->value('value'));
        $this->assertStringNotContainsString('super-secret', (string) Setting::where('key', 'moneybag_webhook_secret')->value('value'));

        $this->actingAs($this->admin)->get(route('admin.settings.payment-gateways'))->assertOk()->assertDontSee('super-secret');

        $this->actingAs($this->admin)->put(route('admin.settings.payment-gateways.update'), $settings)->assertSessionHasNoErrors();

        $gateways = app(PaymentGatewayService::class);
        $this->assertSame('super-secret-key', $gateways->moneybagApiKey());
        $this->assertSame('super-secret-hook', $gateways->moneybagWebhookSecret());
        $this->assertSame('sandbox', $gateways->moneybagMode());
    }
}
