<?php

namespace Database\Seeders;

use App\Models\Payment;
use Illuminate\Database\Seeder;

/**
 * 30 payments + 24 transactions = 54 seeded records.
 * booking_id / customer_id are only reference numbers: change the lists below
 * so they match the ids seeded by the Bookings and Users services.
 */
class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        $customerIds = [4, 5, 6, 7, 8];
        $amounts     = [60, 90, 120, 150, 200, 250];
        $methods     = ['cash', 'mock_card'];

        $statuses = array_merge(
            array_fill(0, 18, 'paid'),
            array_fill(0, 6, 'pending'),
            array_fill(0, 3, 'cancelled'),
            array_fill(0, 3, 'refunded'),
        );

        foreach ($statuses as $i => $status) {
            $paidAt = in_array($status, ['paid', 'refunded'], true)
                ? now()->subDays($i % 7)->setTime(10 + ($i % 8), 0)
                : null;

            $payment = Payment::create([
                'booking_id'  => $i + 1,
                'customer_id' => $customerIds[$i % count($customerIds)],
                'amount'      => $amounts[$i % count($amounts)],
                'method'      => $methods[$i % 2],
                'status'      => $status,
                'paid_at'     => $paidAt,
            ]);

            if ($paidAt !== null) {
                $payment->transactions()->create([
                    'reference_no' => sprintf('PAY-SEED-%03d', $i + 1),
                    'type'         => 'payment',
                    'amount'       => $payment->amount,
                ]);
            }

            if ($status === 'refunded') {
                $payment->transactions()->create([
                    'reference_no' => sprintf('REF-SEED-%03d', $i + 1),
                    'type'         => 'refund',
                    'amount'       => $payment->amount,
                ]);
            }
        }
    }
}
