<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kos;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class KosController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Kos::with(['facilities', 'images', 'rooms'])
            ->where('is_active', true);

        if ($request->city) {
            $query->where('city', 'ILIKE', '%' . $request->city . '%');
        }
        if ($request->type && $request->type !== 'all') {
            $query->where('type', $request->type);
        }
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('address', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('district', 'ILIKE', '%' . $request->search . '%');
            });
        }
        if ($request->min_price) {
            $query->whereHas('rooms', fn($q) => $q->where('price_per_month', '>=', $request->min_price));
        }
        if ($request->max_price) {
            $query->whereHas('rooms', fn($q) => $q->where('price_per_month', '<=', $request->max_price));
        }
        if ($request->facilities) {
            $facilities = is_array($request->facilities) ? $request->facilities : explode(',', $request->facilities);
            foreach ($facilities as $facility) {
                $query->whereHas('facilities', fn($q) => $q->where('facility_name', 'ILIKE', '%' . $facility . '%'));
            }
        }

        $sort = $request->sort ?? 'latest';
        match($sort) {
            'price_asc'  => $query->join('rooms', 'kos.id', '=', 'rooms.kos_id')
                                   ->orderBy('rooms.price_per_month', 'asc')
                                   ->select('kos.*')
                                   ->groupBy('kos.id'),
            'price_desc' => $query->join('rooms', 'kos.id', '=', 'rooms.kos_id')
                                   ->orderBy('rooms.price_per_month', 'desc')
                                   ->select('kos.*')
                                   ->groupBy('kos.id'),
            'popular'    => $query->withCount('bookings')->orderBy('bookings_count', 'desc'),
            default      => $query->latest(),
        };

        $perPage = $request->per_page ?? 12;
        $kos = $query->paginate($perPage);

        return response()->json([
            'data' => $kos->map(function ($k) {
                return [
                    'id'         => $k->id,
                    'name'       => $k->name,
                    'slug'       => $k->slug,
                    'type'       => $k->type,
                    'city'       => $k->city,
                    'district'   => $k->district,
                    'thumbnail'  => $k->thumbnail_url,
                    'maps_url'   => $k->maps_url,
                    'is_active'  => $k->is_active,
                    'facilities' => $k->facilities->pluck('facility_name'),
                    'min_price'  => $k->rooms->min('price_per_month'),
                    'max_price'  => $k->rooms->max('price_per_month'),
                    'has_available_room' => $k->rooms->where('is_available', true)->where('stock', '>', 0)->count() > 0,
                    'rating'     => round($k->average_rating, 1),
                    'reviews_count' => $k->reviews()->count(),
                ];
            }),
            'meta' => [
                'total'        => $kos->total(),
                'per_page'     => $kos->perPage(),
                'current_page' => $kos->currentPage(),
                'last_page'    => $kos->lastPage(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $kos = Kos::with([
            'images', 'facilities', 'rules',
            'bankAccounts' => fn($q) => $q->where('is_active', true),
            'rooms.facilities', 'rooms.images', 'rooms.bookings', 'rooms.units',
        ])->where('slug', $slug)->where('is_active', true)->firstOrFail();

        $today = now()->toDateString();

        return response()->json([
            'data' => [
                'id'          => $kos->id,
                'name'        => $kos->name,
                'slug'        => $kos->slug,
                'description' => $kos->description,
                'type'        => $kos->type,
                'address'     => $kos->address,
                'rt_rw'       => $kos->rt_rw,
                'village'     => $kos->village,
                'district'    => $kos->district,
                'city'        => $kos->city,
                'province'    => $kos->province,
                'postal_code' => $kos->postal_code,
                'maps_url'    => $kos->maps_url,
                'thumbnail'   => $kos->thumbnail_url,
                'is_active'   => $kos->is_active,
                'images'      => $kos->images->map(fn($i) => ['id' => $i->id, 'url' => $i->image_url, 'is_primary' => $i->is_primary]),
                'facilities'  => $kos->facilities->map(fn($f) => ['id' => $f->id, 'name' => $f->facility_name, 'icon' => $f->icon]),
                'rules'       => $kos->rules->pluck('rule_text'),
                'bank_accounts' => $kos->bankAccounts->map(fn($b) => [
                    'id' => $b->id, 'bank_name' => $b->bank_name,
                    'account_number' => $b->account_number, 'account_holder' => $b->account_holder,
                ]),
                'rooms' => $kos->rooms->map(function ($r) use ($today) {
                    // Hitung slot aktif yang benar-benar terpakai di periode mendatang
                    $activeCount = $r->bookings
                        ->whereIn('status', ['waiting_payment', 'active', 'payment_uploaded', 'payment_rejected'])
                        ->where('end_date', '>', $today)
                        ->count();

                    $availableStock = max(0, $r->stock - $activeCount);

                    // Tanggal tersedia paling awal
                    if ($availableStock <= 0) {
                        $earliestEnd = $r->bookings
                            ->whereIn('status', ['active', 'payment_uploaded', 'payment_rejected'])
                            ->where('end_date', '>', $today)
                            ->sortBy('end_date')
                            ->first()?->end_date;
                        $earliestAvailable = $earliestEnd ?? now()->addDay()->toDateString();
                    } else {
                        $earliestAvailable = now()->addDay()->toDateString();
                    }

                    return array_merge($this->formatRoom($r), [
                        'available_stock'         => $availableStock,
                        'active_bookings_count'   => $activeCount,
                        'earliest_available_date' => $earliestAvailable,
                    ]);
                }),
                'rating'      => round($kos->average_rating, 1),
                'reviews_count' => $kos->reviews()->count(),
            ],
        ]);
    }

    public function reviews(string $slug): JsonResponse
    {
        $kos = Kos::where('slug', $slug)->firstOrFail();
        $reviews = Review::with('user')
            ->where('kos_id', $kos->id)
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => $reviews->map(fn($r) => [
                'id'         => $r->id,
                'rating'     => $r->rating,
                'comment'    => $r->comment,
                'created_at' => $r->created_at->format('d M Y'),
                'user' => [
                    'name'   => $r->user->name,
                    'avatar' => $r->user->avatar_url,
                ],
            ]),
            'meta' => [
                'total'        => $reviews->total(),
                'current_page' => $reviews->currentPage(),
                'last_page'    => $reviews->lastPage(),
            ],
            'average_rating' => round(Review::where('kos_id', $kos->id)->avg('rating') ?? 0, 1),
        ]);
    }

    public function cities(): JsonResponse
    {
        $cities = Kos::where('is_active', true)
            ->select('city')
            ->selectRaw('COUNT(*) as kos_count')
            ->groupBy('city')
            ->orderBy('kos_count', 'desc')
            ->get();

        return response()->json(['data' => $cities]);
    }

    public function showRoom(string $id): JsonResponse
    {
        $room = \App\Models\Room::with(['kos', 'facilities', 'images', 'units', 'bookings'])->findOrFail($id);

        $data = $this->formatRoom($room);
        $data['kos'] = [
            'id' => $room->kos->id,
            'name' => $room->kos->name,
            'city' => $room->kos->city,
            'address' => $room->kos->address,
            'type' => $room->kos->type, // 'putra', 'putri', 'campur'
        ];

        // Hitung jumlah booking aktif per periode & temukan tanggal tersedia paling awal
        // Cari end_date terbesar dari semua booking aktif yang berjalan sekarang atau ke depan
        $today = now()->toDateString();

        $activeBookingsCount = \App\Models\Booking::where('room_id', $room->id)
            ->whereIn('status', ['waiting_payment', 'active', 'payment_uploaded', 'payment_rejected'])
            ->where('end_date', '>', $today)
            ->count();

        $data['active_bookings_count'] = $activeBookingsCount;

        // Jika booking aktif sudah memenuhi stock, cari kapan slot pertama terbuka
        if ($activeBookingsCount >= $room->stock) {
            // Ambil end_date terkecil dari booking aktif (yang paling cepat selesai)
            $earliestEnd = \App\Models\Booking::where('room_id', $room->id)
                ->whereNotIn('status', ['cancelled'])
                ->where('end_date', '>', $today)
                ->orderBy('end_date', 'asc')
                ->value('end_date');

            $data['earliest_available_date'] = $earliestEnd ?? $today;
        } else {
            // Masih ada slot, tersedia mulai hari ini (atau besok)
            $data['earliest_available_date'] = now()->addDay()->toDateString();
        }

        return response()->json(['data' => $data]);
    }

    private function formatRoom($room): array
    {
        $today = now()->toDateString();
        $activeBookingUnitIds = [];
        
        if ($room->relationLoaded('bookings')) {
            $activeBookingUnitIds = $room->bookings
                ->whereIn('status', ['waiting_payment', 'active', 'payment_uploaded', 'payment_rejected'])
                ->where('end_date', '>', $today)
                ->pluck('room_unit_id')
                ->filter()
                ->toArray();
        }

        $availableUnits = [];
        if ($room->relationLoaded('units') && $room->units->isNotEmpty()) {
            $availableUnits = $room->units->filter(function ($unit) use ($activeBookingUnitIds) {
                return $unit->status === 'available' && !in_array($unit->id, $activeBookingUnitIds);
            })->values()->map(function ($unit) {
                return [
                    'id'          => $unit->id,
                    'name'        => $unit->name ?? 'Unit ' . $unit->unit_number,
                    'unit_number' => $unit->unit_number,
                    'floor'       => $unit->floor,
                    'notes'       => $unit->notes,
                    'thumbnail'   => $unit->thumbnail_url, // foto unit (null jika belum diupload)
                ];
            });
        }

        return [
            'id'             => $room->id,
            'name'           => $room->name,
            'slug'           => $room->slug,
            'type'           => $room->type,
            'description'    => $room->description,
            'size_sqm'       => $room->size_sqm,
            'capacity'       => $room->capacity,
            'price_per_month' => $room->price_per_month,
            'deposit'        => $room->deposit,
            'available_units' => $availableUnits,
            'min_stay_months' => $room->min_stay_months,
            'stock'          => $room->stock,
            'thumbnail'      => $room->thumbnail_url,
            'is_available'   => $room->is_available,
            'facilities'     => $room->facilities->map(fn($f) => ['name' => $f->facility_name, 'icon' => $f->icon]),
            'images'         => $room->images->map(fn($i) => $i->image_url),
        ];
    }
}
