<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\PaymentSuccessMail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutSubscriptionAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_form_process_payment_finish_and_upgrade_flows(): void
    {
        Mail::fake();

        // Invalid & valid package checkout form
        $this->get(route('checkout.form', 'InvalidPkg'))
            ->assertRedirect(route('harga'))
            ->assertSessionHas('error');

        $this->get(route('checkout.form', 'Pro'))
            ->assertOk();

        // Prodi is blocked from checkout routes by CheckoutController middleware
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi]);
        $this->actingAs($prodiUser)
            ->get(route('checkout.form', 'Pro'))
            ->assertRedirect(route('dashboard'));
        auth()->logout();

        // Guest processes checkout (invalid package & valid package)
        $this->post(route('checkout.process'), [
            'package' => 'Invalid',
            'customer_name' => 'Kampus Uji',
            'customer_email' => 'kampus@example.com',
        ])->assertRedirect(route('harga'));

        $res = $this->post(route('checkout.process'), [
            'package' => 'Starter',
            'customer_name' => 'Universitas Baru',
            'customer_email' => 'baru@example.com',
        ]);

        $trx = Transaction::query()->where('customer_email', 'baru@example.com')->firstOrFail();
        $res->assertRedirect(route('checkout.payment', $trx->order_id));

        app()->instance('midtrans.snap_token_resolver', function () {
            throw new \RuntimeException('Midtrans tidak tersedia untuk pengujian.');
        });

        // Payment page handles a Midtrans API error and renders with a saved token.
        $this->from(route('harga'))
            ->get(route('checkout.payment', $trx->order_id))
            ->assertRedirect(route('harga'));

        $trx->update(['snap_token' => 'snap-token-uji-123']);
        $this->get(route('checkout.payment', $trx->order_id))
            ->assertOk();

        // Finish page resolves pending status via Midtrans status resolver (settlement & expire)
        $perti = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Pro',
            'package_valid_until' => now()->addMonths(2),
        ]);
        $trx->update(['user_id' => $perti->id, 'duration_years' => 1]);
        $this->assertSame($perti->id, $trx->fresh()->user->id);

        app()->instance('midtrans.status_resolver', fn () => (object) [
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ]);

        $this->get(route('checkout.finish', ['order_id' => $trx->order_id]))
            ->assertOk();

        $this->assertSame('success', $trx->fresh()->status);
        Mail::assertSent(PaymentSuccessMail::class);

        // Already-succeeded payment redirects to finish
        $this->get(route('checkout.payment', $trx->order_id))
            ->assertRedirect(route('checkout.finish'));

        // Finish page marks denied/expired pending transaction as failed
        $trxFailed = Transaction::query()->create([
            'order_id' => 'TRX-FAIL-01',
            'package_name' => 'Starter',
            'amount' => 1500000,
            'customer_name' => 'Kampus Gagal',
            'customer_email' => 'gagal@example.com',
            'status' => 'pending',
        ]);
        app()->instance('midtrans.status_resolver', fn () => (object) [
            'transaction_status' => 'expire',
            'fraud_status' => 'accept',
        ]);
        $this->get(route('checkout.finish', ['order_id' => 'TRX-FAIL-01']))->assertOk();
        $this->assertSame('failed', $trxFailed->fresh()->status);

        // Upgrade flow for Perti (render page, block downgrade, reject invalid package, allow upgrade)
        $this->actingAs($perti)->get(route('upgrade.packages'))->assertOk();

        $this->actingAs($perti)
            ->from(route('upgrade.packages'))
            ->post(route('upgrade.process'), ['package' => 'Starter', 'years' => 1])
            ->assertRedirect(route('upgrade.packages'))
            ->assertSessionHas('error');

        $this->actingAs($perti)
            ->from(route('upgrade.packages'))
            ->post(route('upgrade.process'), ['package' => 'Unknown', 'years' => 1])
            ->assertRedirect(route('upgrade.packages'))
            ->assertSessionHas('error');

        $this->actingAs($perti)
            ->post(route('upgrade.process'), ['package' => 'Enterprise', 'years' => 2])
            ->assertRedirect();
    }

    public function test_payment_page_generates_and_saves_a_missing_snap_token(): void
    {
        $transaction = Transaction::query()->create([
            'order_id' => 'TRX-SNAP-GENERATE',
            'package_name' => 'Pro',
            'amount' => 7000000,
            'customer_name' => 'Kampus Uji',
            'customer_email' => 'kampus@example.com',
            'status' => 'pending',
            'duration_years' => 2,
        ]);
        $receivedParams = null;

        app()->instance('midtrans.snap_token_resolver', function (array $params) use (&$receivedParams): string {
            $receivedParams = $params;

            return 'snap-token-generated';
        });

        $response = $this->get(route('checkout.payment', $transaction->order_id));

        $response->assertOk();
        $this->assertSame('snap-token-generated', $transaction->fresh()->snap_token);
        $this->assertSame(7000000, $receivedParams['transaction_details']['gross_amount']);
        $this->assertSame(2, $receivedParams['item_details'][0]['quantity']);
        $this->assertSame(3500000, $receivedParams['item_details'][0]['price']);
    }

    public function test_midtrans_webhook_perti_registration_and_subscription_expiry_middleware(): void
    {
        Mail::fake();

        $perti = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Starter',
            'package_valid_until' => now()->addDays(10),
        ]);

        $trx = Transaction::query()->create([
            'order_id' => 'TRX-WH-001',
            'package_name' => 'Pro',
            'amount' => 3500000,
            'customer_name' => 'Kampus Webhook',
            'customer_email' => 'wh@example.com',
            'status' => 'pending',
            'registration_token' => 'reg-token-valid-123',
            'user_id' => $perti->id,
            'duration_years' => 1,
        ]);

        // 404 when order_id not found
        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'order_id' => 'NOT-FOUND',
            'fraud_status' => 'accept',
        ]);
        $this->postJson('/midtrans/webhook')->assertStatus(404);

        // Capture + challenge -> pending; Capture + accept -> success
        foreach ([
            ['capture', 'credit_card', 'challenge', 'pending'],
            ['pending', 'bank_transfer', 'accept', 'pending'],
            ['deny', 'bank_transfer', 'accept', 'failed'],
            ['expire', 'bank_transfer', 'accept', 'failed'],
            ['cancel', 'bank_transfer', 'accept', 'failed'],
            ['capture', 'credit_card', 'accept', 'success'],
        ] as [$st, $type, $fraud, $expected]) {
            app()->instance('midtrans.notification', (object) [
                'transaction_status' => $st,
                'payment_type' => $type,
                'order_id' => 'TRX-WH-001',
                'fraud_status' => $fraud,
            ]);
            $this->postJson('/midtrans/webhook')->assertOk();
            $this->assertSame($expected, $trx->fresh()->status);
        }

        // Settlement on a fresh guest transaction -> enables PertiRegistrationController
        $guestTrx = Transaction::query()->create([
            'order_id' => 'TRX-WH-GUEST',
            'package_name' => 'Pro',
            'amount' => 3500000,
            'customer_name' => 'Universitas Mandiri',
            'customer_email' => 'mandiri@example.com',
            'status' => 'pending',
            'registration_token' => 'token-perti-baru-999',
            'is_registered' => false,
        ]);

        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'order_id' => 'TRX-WH-GUEST',
            'fraud_status' => 'accept',
        ]);
        $this->postJson('/midtrans/webhook')->assertOk();
        $this->assertSame('success', $guestTrx->fresh()->status);

        // Perti registration via token
        $this->get(route('register-perti.form', 'token-perti-baru-999'))->assertOk();
        $this->post(route('register-perti.process', 'token-perti-baru-999'), [
            'name' => 'Universitas Mandiri Baru',
            'email' => 'admin-mandiri@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'kode_pt' => '041099',
            'alamat' => 'Jl. Pendidikan No. 10',
        ])->assertRedirect(route('dashboard'));

        $this->assertTrue((bool) $guestTrx->fresh()->is_registered);

        // Subscription expiry middleware (read-only blocking for Web & JSON, while Admin is immune)
        $expiredPerti = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Pro',
            'package_valid_until' => now()->subDay(),
        ]);
        $this->assertTrue($expiredPerti->isSubscriptionExpired());

        $this->actingAs($expiredPerti)
            ->from('/dashboard')
            ->get(route('perti.prodis.create'))
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->actingAs($expiredPerti)
            ->postJson(route('perti.prodis.store'), [])
            ->assertStatus(403);

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'package_valid_until' => now()->subYear(),
        ]);
        $this->assertFalse($admin->isSubscriptionExpired());
    }
}
