<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to the Bookings service. The caller's own token is forwarded,
 * so Bookings applies its own access rules (a customer only sees her bookings).
 */
class BookingsClient
{
    /**
     * @return array{id:int, customer_id:int, status:string, price:float}|null  null = booking not found / not visible
     */
    public function find(int $bookingId, string $token): ?array
    {
        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->get(rtrim(config('services.bookings.url'), '/') . "/api/bookings/{$bookingId}");
        } catch (ConnectionException $e) {
            throw new RuntimeException('Bookings service is unavailable.', 0, $e);
        }

        if (in_array($response->status(), [403, 404], true)) {
            return null;
        }

        if ($response->failed()) {
            throw new RuntimeException('Bookings service returned an error.');
        }

        $booking = $response->json('data', $response->json());

        return [
            'id'          => (int) $booking['id'],
            'customer_id' => (int) $booking['customer_id'],
            'status'      => (string) $booking['status'],
            'price'       => (float) $booking['price'],
        ];
    }
}
