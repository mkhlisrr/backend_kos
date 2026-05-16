<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private PaymentService $paymentService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['user', 'room', 'kos', 'payment'])
            ->when($request->status && $request->status !== 'all', fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->where(function($q2) use ($request) {
                $q2->where('booking_code', 'ILIKE', '%'.$request->search.'%')
                   ->orWhereHas('user', fn($u) => $u->where('name', 'ILIKE', '%'.$request->search.'%'));
            }))
            ->when($request->start_date_from, fn($q) => $q->where('start_date', '>=', $request->start_date_from))
            ->when($request->start_date_to, fn($q) => $q->where('start_date', '<=', $request->start_date_to))
            ->latest();

        $bookings = $query->paginate(15);

        return response()->json([
            'data' => $bookings->map(fn($b) => $this->formatOrder($b)),
            'meta' => [
                'total' => $bookings->total(),
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
            ],
        ]);
    }

    public function show(string $code): JsonResponse
    {
        $booking = Booking::with(['user', 'room.kos', 'kos', 'payment.bankAccount', 'payment.verifier'])
            ->where('booking_code', $code)->firstOrFail();

        return response()->json(['data' => $this->formatOrder($booking, true)]);
    }

    public function confirmPayment(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        try {
            $this->paymentService->confirmPayment($booking, $request->user());
            return response()->json(['message' => 'Pembayaran berhasil dikonfirmasi']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function rejectPayment(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        $request->validate(['rejection_reason' => 'required|string|min:10']);

        try {
            $this->paymentService->rejectPayment($booking, $request->user(), $request->rejection_reason);
            return response()->json(['message' => 'Pembayaran berhasil ditolak']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function formatOrder(Booking $b, bool $detailed = false): array
    {
        $data = [
            'id'             => $b->id,
            'booking_code'   => $b->booking_code,
            'status'         => $b->status,
            'start_date'     => $b->start_date?->format('Y-m-d'),
            'end_date'       => $b->end_date?->format('Y-m-d'),
            'duration_months' => $b->duration_months,
            'price_per_month' => $b->price_per_month,
            'total_price'    => $b->total_price,
            'notes'          => $b->notes,
            'created_at'     => $b->created_at?->toIso8601String(),
            'user'   => $b->user  ? ['id' => $b->user->id, 'name' => $b->user->name, 'email' => $b->user->email, 'phone' => $b->user->phone, 'occupation' => $b->user->occupation, 'avatar' => $b->user->avatar_url] : null,
            'kos'    => $b->kos   ? ['id' => $b->kos->id, 'name' => $b->kos->name, 'city' => $b->kos->city, 'address' => $b->kos->address, 'thumbnail' => $b->kos->thumbnail_url] : null,
            'room'   => $b->room  ? ['id' => $b->room->id, 'name' => $b->room->name, 'type' => $b->room->type, 'size_sqm' => $b->room->size_sqm, 'thumbnail' => $b->room->thumbnail_url] : null,
            'payment' => $b->payment ? [
                'id'              => $b->payment->id,
                'status'          => $b->payment->status,
                'sender_name'     => $b->payment->sender_name,
                'transfer_date'   => $b->payment->transfer_date?->format('Y-m-d'),
                'transfer_amount' => $b->payment->transfer_amount,
                'transfer_proof_url' => $b->payment->transfer_proof_url,
                'rejection_reason' => $b->payment->rejection_reason,
                'verified_at'     => $b->payment->verified_at?->toIso8601String(),
                'bank_account' => $b->payment->bankAccount ? [
                    'bank_name'      => $b->payment->bankAccount->bank_name,
                    'account_number' => $b->payment->bankAccount->account_number,
                    'account_holder' => $b->payment->bankAccount->account_holder,
                ] : null,
            ] : null,
        ];

        return $data;
    }
}
