<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BookingsClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(private BookingsClient $bookings)
    {
    }

    // GET /api/payments  (customer: own only, admin: all)
    public function index(Request $request): JsonResponse
    {
        $query = Payment::query()->latest('id');

        if ($this->role($request) === 'customer') {
            $query->where('customer_id', $this->userId($request));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return response()->json($query->paginate(15));
    }

    // GET /api/payments/{id}
    public function show(Request $request, Payment $payment): JsonResponse
    {
        $this->ensureCanAccess($request, $payment);

        return response()->json($payment->load('transactions'));
    }

    // POST /api/payments  (customer) - the amount comes from Bookings, never from the client
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'min:1'],
            'method'     => ['required', 'in:cash,mock_card'],
        ]);

        $booking = $this->verifiedBooking($data['booking_id'], $request->bearerToken());

        if ($booking['customer_id'] !== $this->userId($request)) {
            abort(403, 'This booking does not belong to you.');
        }

        try {
            $payment = Payment::create([
                'booking_id'  => $booking['id'],
                'customer_id' => $booking['customer_id'],
                'amount'      => $booking['price'],
                'method'      => $data['method'],
                'status'      => 'pending',
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'A payment already exists for this booking.');
        }

        return response()->json($payment, 201);
    }

    // PATCH /api/payments/{id}/pay  (owner customer or admin)
    public function pay(Request $request, Payment $payment): JsonResponse
    {
        $this->ensureCanAccess($request, $payment);
        abort_unless($payment->status === 'pending', 422, 'Only pending payments can be paid.');

        // Re-check with Bookings right before recording the payment: booking, owner and amount.
        $booking = $this->verifiedBooking($payment->booking_id, $request->bearerToken());

        if ($booking['customer_id'] !== $payment->customer_id
            || abs($booking['price'] - (float) $payment->amount) > 0.001) {
            abort(422, 'Booking owner or amount does not match this payment.');
        }

        $this->changeStatus($payment, 'pending', 'paid', 'payment', 'PAY');

        return response()->json($payment->fresh('transactions'));
    }

    // PATCH /api/payments/{id}/cancel  (owner customer or admin)
    public function cancel(Request $request, Payment $payment): JsonResponse
    {
        $this->ensureCanAccess($request, $payment);
        $this->changeStatus($payment, 'pending', 'cancelled', null, '');

        return response()->json($payment->fresh('transactions'));
    }

    // POST /api/payments/{id}/refund  (admin only)
    public function refund(Request $request, Payment $payment): JsonResponse
    {
        $this->changeStatus($payment, 'paid', 'refunded', 'refund', 'REF');

        return response()->json($payment->fresh('transactions'));
    }

    // GET /api/payments/revenue?date=YYYY-MM-DD  (admin dashboard: only successful payments count)
    public function revenue(Request $request): JsonResponse
    {
        $validated = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $validated['date'] ?? now()->toDateString();

        $paid = Payment::where('status', 'paid')->whereDate('paid_at', $date);

        return response()->json([
            'date'          => $date,
            'total_revenue' => (float) $paid->sum('amount'),
            'paid_count'    => $paid->count(),
        ]);
    }

    /** Ask Bookings for the booking and make sure it can be paid. */
    private function verifiedBooking(int $bookingId, string $token): array
    {
        try {
            $booking = $this->bookings->find($bookingId, $token);
        } catch (RuntimeException) {
            abort(503, 'Bookings service is unavailable.');
        }

        if ($booking === null) {
            throw ValidationException::withMessages(['booking_id' => 'Booking not found.']);
        }

        if ($booking['status'] === 'cancelled') {
            throw ValidationException::withMessages(['booking_id' => 'Booking is cancelled.']);
        }

        return $booking;
    }

    /** Move a payment from one status to another inside a transaction (row is locked to avoid double clicks). */
    private function changeStatus(Payment $payment, string $from, string $to, ?string $transactionType, string $prefix): void
    {
        DB::transaction(function () use ($payment, $from, $to, $transactionType, $prefix) {
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);

            abort_unless($locked->status === $from, 422, "Only {$from} payments can become {$to}.");

            $locked->update([
                'status'  => $to,
                'paid_at' => $to === 'paid' ? now() : $locked->paid_at,
            ]);

            if ($transactionType !== null) {
                $locked->transactions()->create([
                    'reference_no' => $prefix . '-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8)),
                    'type'         => $transactionType,
                    'amount'       => $locked->amount,
                ]);
            }
        });
    }

    private function ensureCanAccess(Request $request, Payment $payment): void
    {
        if ($this->role($request) === 'customer' && $payment->customer_id !== $this->userId($request)) {
            abort(403, 'You cannot access this payment.');
        }
    }

    private function role(Request $request): string
    {
        return (string) $request->attributes->get('auth_role');
    }

    private function userId(Request $request): int
    {
        return (int) $request->attributes->get('auth_id');
    }
}
