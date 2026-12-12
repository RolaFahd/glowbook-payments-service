<?php

namespace Tests\Feature;

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.users.url'    => 'http://users.test',
            'services.bookings.url' => 'http://bookings.test',
        ]);
    }

    /** Fake the Users service (who is calling) and the Bookings service (the booking, or null = 404). */
    private function fakeServices(int $userId, string $role, ?array $booking = null): void
    {
        Http::swap(new HttpFactory()); // fresh fake each time, so a test can switch user

        Http::fake([
            'users.test/*'    => Http::response(['id' => $userId, 'role' => $role], 200),
            'bookings.test/*' => $booking === null
                ? Http::response(['message' => 'Not found'], 404)
                : Http::response($booking, 200),
        ]);
    }

    private function booking(int $id = 10, int $customerId = 4, string $status = 'confirmed', float $price = 120): array
    {
        return ['id' => $id, 'customer_id' => $customerId, 'status' => $status, 'price' => $price];
    }

    private function makePayment(array $overrides = []): Payment
    {
        return Payment::create(array_merge([
            'booking_id'  => 10,
            'customer_id' => 4,
            'amount'      => 120,
            'method'      => 'cash',
            'status'      => 'pending',
        ], $overrides));
    }

    public function test_request_without_token_is_rejected(): void
    {
        $this->getJson('/api/payments')->assertStatus(401);
    }

    public function test_customer_creates_payment_and_amount_comes_from_bookings(): void
    {
        $this->fakeServices(4, 'customer', $this->booking());

        $this->withToken('t')->postJson('/api/payments', ['booking_id' => 10, 'method' => 'cash', 'amount' => 1])
            ->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('amount', '120.00');
    }

    public function test_payment_for_unknown_booking_is_rejected(): void
    {
        $this->fakeServices(4, 'customer', null);

        $this->withToken('t')->postJson('/api/payments', ['booking_id' => 999, 'method' => 'cash'])
            ->assertStatus(422);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_customer_cannot_pay_for_someone_elses_booking(): void
    {
        $this->fakeServices(4, 'customer', $this->booking(customerId: 9));

        $this->withToken('t')->postJson('/api/payments', ['booking_id' => 10, 'method' => 'cash'])
            ->assertStatus(403);
    }

    public function test_cancelled_booking_cannot_be_paid(): void
    {
        $this->fakeServices(4, 'customer', $this->booking(status: 'cancelled'));

        $this->withToken('t')->postJson('/api/payments', ['booking_id' => 10, 'method' => 'cash'])
            ->assertStatus(422);
    }

    public function test_second_payment_for_same_booking_is_rejected(): void
    {
        $this->makePayment();
        $this->fakeServices(4, 'customer', $this->booking());

        $this->withToken('t')->postJson('/api/payments', ['booking_id' => 10, 'method' => 'cash'])
            ->assertStatus(409);
    }

    public function test_customer_sees_only_own_payments(): void
    {
        $this->makePayment(['booking_id' => 1, 'customer_id' => 4]);
        $this->makePayment(['booking_id' => 2, 'customer_id' => 9]);
        $this->fakeServices(4, 'customer');

        $this->withToken('t')->getJson('/api/payments')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_customer_cannot_open_another_customers_payment(): void
    {
        $payment = $this->makePayment(['customer_id' => 9]);
        $this->fakeServices(4, 'customer');

        $this->withToken('t')->getJson("/api/payments/{$payment->id}")->assertStatus(403);
    }

    public function test_beautician_has_no_payment_access(): void
    {
        $this->fakeServices(2, 'beautician');

        $this->withToken('t')->getJson('/api/payments')->assertStatus(403);
    }

    public function test_pay_marks_payment_paid_and_adds_a_transaction(): void
    {
        $payment = $this->makePayment();
        $this->fakeServices(4, 'customer', $this->booking());

        $this->withToken('t')->patchJson("/api/payments/{$payment->id}/pay")
            ->assertOk()
            ->assertJsonPath('status', 'paid');

        $this->assertDatabaseHas('payment_transactions', ['payment_id' => $payment->id, 'type' => 'payment']);
    }

    public function test_pay_is_rejected_when_booking_amount_changed(): void
    {
        $payment = $this->makePayment();
        $this->fakeServices(4, 'customer', $this->booking(price: 200));

        $this->withToken('t')->patchJson("/api/payments/{$payment->id}/pay")->assertStatus(422);

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_paid_payment_cannot_be_paid_twice(): void
    {
        $payment = $this->makePayment(['status' => 'paid', 'paid_at' => now()]);
        $this->fakeServices(4, 'customer', $this->booking());

        $this->withToken('t')->patchJson("/api/payments/{$payment->id}/pay")->assertStatus(422);
    }

    public function test_only_admin_can_refund_and_only_paid_payments(): void
    {
        $paid    = $this->makePayment(['booking_id' => 1, 'status' => 'paid', 'paid_at' => now()]);
        $pending = $this->makePayment(['booking_id' => 2]);

        $this->fakeServices(4, 'customer');
        $this->withToken('t')->postJson("/api/payments/{$paid->id}/refund")->assertStatus(403);

        $this->fakeServices(1, 'admin');
        $this->withToken('t')->postJson("/api/payments/{$pending->id}/refund")->assertStatus(422);
        $this->withToken('t')->postJson("/api/payments/{$paid->id}/refund")
            ->assertOk()
            ->assertJsonPath('status', 'refunded');

        $this->assertDatabaseHas('payment_transactions', ['payment_id' => $paid->id, 'type' => 'refund']);
    }

    public function test_pending_payment_can_be_cancelled(): void
    {
        $payment = $this->makePayment();
        $this->fakeServices(4, 'customer');

        $this->withToken('t')->patchJson("/api/payments/{$payment->id}/cancel")
            ->assertOk()
            ->assertJsonPath('status', 'cancelled');
    }

    public function test_revenue_counts_only_paid_payments_of_the_day_and_is_admin_only(): void
    {
        $this->makePayment(['booking_id' => 1, 'amount' => 100, 'status' => 'paid', 'paid_at' => now()]);
        $this->makePayment(['booking_id' => 2, 'amount' => 50, 'status' => 'paid', 'paid_at' => now()]);
        $this->makePayment(['booking_id' => 3, 'amount' => 70, 'status' => 'paid', 'paid_at' => now()->subDay()]);
        $this->makePayment(['booking_id' => 4, 'amount' => 30, 'status' => 'refunded', 'paid_at' => now()]);
        $this->makePayment(['booking_id' => 5, 'amount' => 10]);

        $this->fakeServices(4, 'customer');
        $this->withToken('t')->getJson('/api/payments/revenue')->assertStatus(403);

        $this->fakeServices(1, 'admin');
        $this->withToken('t')->getJson('/api/payments/revenue?date=' . now()->toDateString())
            ->assertOk()
            ->assertJsonPath('total_revenue', 150.0)
            ->assertJsonPath('paid_count', 2);
    }
}
