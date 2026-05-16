<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookingService,
        private PaymentService $paymentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::with(['room.kos', 'kos', 'payment'])
            ->where('user_id', $request->user()->id)
            ->when($request->status && $request->status !== 'all', fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => $bookings->map(fn($b) => $this->formatBooking($b)),
            'meta' => [
                'total' => $bookings->total(),
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'room_id'         => 'required|exists:rooms,id',
            'room_unit_id'    => 'nullable|exists:room_units,id',
            'start_date'      => 'required|date|after_or_equal:today',
            'duration_months' => 'required|integer|min:1|max:24',
            'notes'           => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Jika room_unit_id disertakan, pastikan unit tersebut milik room yang diminta
        if ($request->room_unit_id) {
            $unitBelongsToRoom = \App\Models\RoomUnit::where('id', $request->room_unit_id)
                ->where('room_id', $request->room_id)
                ->exists();
            if (!$unitBelongsToRoom) {
                return response()->json(['message' => 'Unit kamar tidak sesuai dengan tipe kamar yang dipilih.'], 422);
            }
        }

        try {
            $booking = $this->bookingService->createBooking($request->user(), $request->all());
            return response()->json(['message' => 'Booking berhasil dibuat', 'data' => $this->formatBooking($booking)], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $booking = Booking::with(['room.kos.bankAccounts', 'room.facilities', 'payment.bankAccount', 'review'])
            ->where('booking_code', $code)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->json(['data' => $this->formatBooking($booking, true)]);
    }

    public function uploadPayment(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'sender_name'     => 'required|string|max:100',
            'transfer_date'   => 'required|date|before_or_equal:today',
            'transfer_amount' => 'required|integer|min:1',
            'transfer_proof'  => 'required|file|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $payment = $this->paymentService->uploadProof($booking, $request->all(), $request->file('transfer_proof'));
            return response()->json(['message' => 'Bukti transfer berhasil dikirim', 'data' => $payment]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function cancel(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        try {
            $this->bookingService->cancelBooking($booking, $request->user());
            return response()->json(['message' => 'Sewaan berhasil dibatalkan']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function storeReview(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:bookings,id',
            'rating'     => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $booking = Booking::where('id', $request->booking_id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'completed')
            ->firstOrFail();

        if ($booking->review) {
            return response()->json(['message' => 'Anda sudah memberikan ulasan'], 422);
        }

        $review = Review::create([
            'user_id'    => $request->user()->id,
            'kos_id'     => $booking->kos_id,
            'booking_id' => $booking->id,
            'rating'     => $request->rating,
            'comment'    => $request->comment,
        ]);

        return response()->json(['message' => 'Ulasan berhasil dikirim', 'data' => $review], 201);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|min:3|max:255',
            'phone'      => 'nullable|string|min:10|max:20',
            'occupation' => 'nullable|in:mahasiswa,karyawan,wiraswasta,lainnya',
            'gender'     => 'nullable|in:laki-laki,perempuan',
            'avatar'     => 'nullable|file|mimes:jpg,jpeg,png|max:1024',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->only(['name', 'phone', 'occupation', 'gender']);
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);
        return response()->json(['message' => 'Profil berhasil diperbarui', 'user' => $user->fresh()]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|current_password',
            'password'         => 'required|confirmed|min:8|different:current_password',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user->update(['password' => bcrypt($request->password)]);
        return response()->json(['message' => 'Password berhasil diperbarui']);
    }

    private function formatBooking(Booking $booking, bool $detailed = false): array
    {
        // Load room_unit jika ada
        $roomUnit = null;
        if ($booking->room_unit_id) {
            $unit = $booking->roomUnit ?? \App\Models\RoomUnit::find($booking->room_unit_id);
            if ($unit) {
                $roomUnit = [
                    'id'          => $unit->id,
                    'unit_number' => $unit->unit_number,
                    'name'        => $unit->name,
                    'floor'       => $unit->floor,
                ];
            }
        }

        $data = [
            'id'             => $booking->id,
            'booking_code'   => $booking->booking_code,
            'status'         => $booking->status,
            'start_date'     => $booking->start_date?->format('Y-m-d'),
            'end_date'       => $booking->end_date?->format('Y-m-d'),
            'duration_months' => $booking->duration_months,
            'price_per_month' => $booking->price_per_month,
            'total_price'    => $booking->total_price,
            'notes'          => $booking->notes,
            'room_unit'      => $roomUnit,
            'can_cancel'     => $booking->canBeCancelled(),
            'cancel_deadline_minutes' => $booking->minutes_until_cancel_deadline,
            'created_at'     => $booking->created_at?->toIso8601String(),
            'kos' => $booking->kos ? [
                'id'        => $booking->kos->id,
                'name'      => $booking->kos->name,
                'slug'      => $booking->kos->slug,
                'city'      => $booking->kos->city,
                'address'   => $booking->kos->address,
                'thumbnail' => $booking->kos->thumbnail_url,
                'bank_accounts' => $booking->kos->bankAccounts?->where('is_active', true)->map(fn($b) => [
                    'id' => $b->id, 'bank_name' => $b->bank_name,
                    'account_number' => $b->account_number, 'account_holder' => $b->account_holder,
                ])->values(),
            ] : null,
            'room' => $booking->room ? [
                'id'        => $booking->room->id,
                'name'      => $booking->room->name,
                'type'      => $booking->room->type,
                'size_sqm'  => $booking->room->size_sqm,
                'thumbnail' => $booking->room->thumbnail_url,
                'facilities' => $booking->room->facilities?->map(fn($f) => ['name' => $f->facility_name, 'icon' => $f->icon]),
            ] : null,
            'payment' => $booking->payment ? [
                'id'              => $booking->payment->id,
                'status'          => $booking->payment->status,
                'sender_name'     => $booking->payment->sender_name,
                'transfer_date'   => $booking->payment->transfer_date?->format('Y-m-d'),
                'transfer_amount' => $booking->payment->transfer_amount,
                'transfer_proof_url' => $booking->payment->transfer_proof_url,
                'rejection_reason' => $booking->payment->rejection_reason,
                'bank_account'    => $booking->payment->bankAccount ? [
                    'bank_name'     => $booking->payment->bankAccount->bank_name,
                    'account_number' => $booking->payment->bankAccount->account_number,
                    'account_holder' => $booking->payment->bankAccount->account_holder,
                ] : null,
            ] : null,
            'has_review' => $booking->review ? true : false,
        ];

        if ($detailed && $booking->relationLoaded('room') && $booking->room) {
            $data['user'] = [
                'name'       => $booking->user?->name,
                'email'      => $booking->user?->email,
                'phone'      => $booking->user?->phone,
                'occupation' => $booking->user?->occupation,
            ];
        }

        return $data;
    }
}
