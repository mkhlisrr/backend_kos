<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomImage;
use App\Models\RoomFacility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rooms = Room::with(['kos', 'images', 'facilities'])
            ->when($request->kos_id, fn($q) => $q->where('kos_id', $request->kos_id))
            ->latest()->paginate(20);

        return response()->json([
            'data' => $rooms->map(fn($r) => $this->format($r)),
            'meta' => ['total' => $rooms->total(), 'last_page' => $rooms->lastPage()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'kos_id'          => 'required|exists:kos,id',
            'name'            => 'required|string|max:255',
            'type'            => 'required|in:standar,deluxe,vip',
            'price_per_month' => 'required|integer|min:0',
            'stock'           => 'nullable|integer|min:0',
            'thumbnail'       => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'gallery.*'       => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'facilities'      => 'nullable',
        ]);

        $data = $request->except(['thumbnail', 'gallery', 'facilities']);
        $data['slug'] = $request->slug ?? Str::slug($request->name) . '-' . Str::random(5);
        $data['stock'] = $data['stock'] ?? 0; // Default 0 jika kosong

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('rooms/thumbnails', 'public');
        }

        $room = Room::create($data);

        // Generate unit otomatis jika stock > 0
        if ($room->stock > 0) {
            $this->generateUnits($room, $room->stock);
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $img) {
                RoomImage::create(['room_id' => $room->id, 'image_path' => $img->store('rooms/gallery', 'public')]);
            }
        }

        if ($request->facilities) {
            $facilities = is_string($request->facilities) ? json_decode($request->facilities, true) : $request->facilities;
            foreach ((array)$facilities as $f) {
                RoomFacility::create(['room_id' => $room->id, 'facility_name' => $f]);
            }
        }

        return response()->json(['message' => 'Kamar berhasil ditambahkan', 'data' => $this->format($room->load(['kos', 'images', 'facilities']))], 201);
    }

    public function show(int $id): JsonResponse
    {
        $room = Room::with(['kos', 'images', 'facilities'])->findOrFail($id);
        return response()->json(['data' => $this->format($room)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $room = Room::findOrFail($id);

        $request->validate([
            'kos_id'          => 'required|exists:kos,id',
            'name'            => 'required|string|max:255',
            'type'            => 'required|in:standar,deluxe,vip',
            'price_per_month' => 'required|integer|min:0',
            'stock'           => 'nullable|integer|min:0',
            'thumbnail'       => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'gallery.*'       => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = $request->except(['thumbnail', 'gallery', 'facilities', '_method']);
        if (!isset($data['stock'])) {
            $data['stock'] = $room->stock; // pertahankan jika null
        }

        // Cek jika stok dikurangi
        if ($data['stock'] < $room->stock) {
            return response()->json([
                'message' => 'Stok tidak dapat dikurangi secara manual. Anda hanya bisa menambah stok atau menghapus unit.'
            ], 422);
        }

        $oldStock = $room->stock;

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('rooms/thumbnails', 'public');
        }

        $room->update($data);

        // Jika stok bertambah, buat unit baru
        if ($room->stock > $oldStock) {
            $newUnitsCount = $room->stock - $oldStock;
            $this->generateUnits($room, $newUnitsCount, $oldStock);
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $img) {
                RoomImage::create(['room_id' => $room->id, 'image_path' => $img->store('rooms/gallery', 'public')]);
            }
        }

        if ($request->has('facilities')) {
            $room->facilities()->delete();
            $facilities = is_string($request->facilities) ? json_decode($request->facilities, true) : $request->facilities;
            foreach ((array)$facilities as $f) {
                RoomFacility::create(['room_id' => $room->id, 'facility_name' => $f]);
            }
        }

        return response()->json(['message' => 'Kamar berhasil diperbarui', 'data' => $this->format($room->fresh(['kos', 'images', 'facilities']))]);
    }

    private function generateUnits(Room $room, int $count, int $startIndex = 0): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $index = $startIndex + $i;
            
            $baseNumber = match ($room->type) {
                'standar' => (string)(100 + $index),
                'deluxe'  => 'D' . $index,
                'vip'     => 'VIP-' . $index,
                default   => (string)$index,
            };

            // Pastikan unit_number unik
            $unitNumber = $baseNumber;
            $counter = 1;
            while (\App\Models\RoomUnit::where('room_id', $room->id)->where('unit_number', $unitNumber)->exists()) {
                $unitNumber = $baseNumber . '-' . $counter;
                $counter++;
            }

            $floor = match ($room->type) {
                'standar' => 'Lantai 1',
                'deluxe'  => 'Lantai 2',
                'vip'     => 'Lantai 3',
                default   => 'Lantai 1',
            };

            \App\Models\RoomUnit::create([
                'room_id'     => $room->id,
                'unit_number' => $unitNumber,
                'name'        => "Unit $unitNumber",
                'floor'       => $floor,
                'status'      => 'available',
                'notes'       => null,
            ]);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        Room::findOrFail($id)->delete();
        return response()->json(['message' => 'Kamar berhasil dihapus']);
    }

    private function format(Room $r): array
    {
        return [
            'id'              => $r->id,
            'kos_id'          => $r->kos_id,
            'name'            => $r->name,
            'slug'            => $r->slug,
            'type'            => $r->type,
            'description'     => $r->description,
            'size_sqm'        => $r->size_sqm,
            'capacity'        => $r->capacity,
            'price_per_month' => $r->price_per_month,
            'deposit'         => $r->deposit,
            'min_stay_months' => $r->min_stay_months,
            'stock'           => $r->stock,
            'thumbnail'       => $r->thumbnail_url,
            'is_available'    => $r->is_available,
            'facilities'      => $r->facilities?->pluck('facility_name') ?? [],
            'images'          => $r->images?->map(fn($i) => ['id' => $i->id, 'url' => $i->image_url]) ?? [],
            'kos'             => $r->kos ? ['id' => $r->kos->id, 'name' => $r->kos->name, 'city' => $r->kos->city] : null,
        ];
    }
}
