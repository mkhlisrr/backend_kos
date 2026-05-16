<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class RoomUnitController extends Controller
{
    public function index($roomId): JsonResponse
    {
        $room  = Room::findOrFail($roomId);
        $units = $room->units()->latest()->get()->map(fn($u) => $this->formatUnit($u));

        return response()->json(['data' => $units]);
    }

    public function store(Request $request, $roomId): JsonResponse
    {
        $room = Room::findOrFail($roomId);

        $request->validate([
            'unit_number' => [
                'required', 'string', 'max:50',
                Rule::unique('room_units')->where('room_id', $roomId)
            ],
            'name'      => 'nullable|string|max:255',
            'floor'     => 'nullable|string|max:50',
            'status'    => 'required|in:available,occupied,maintenance',
            'notes'     => 'nullable|string',
            'thumbnail' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only(['unit_number', 'name', 'floor', 'status', 'notes']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('room-units', 'public');
        }

        $unit = $room->units()->create($data);

        // Update room stock (jumlah unit)
        $room->update(['stock' => $room->units()->count()]);

        return response()->json([
            'message' => 'Unit berhasil ditambahkan',
            'data'    => $this->formatUnit($unit),
        ], 201);
    }

    public function update(Request $request, $roomId, $unitId): JsonResponse
    {
        $room = Room::findOrFail($roomId);
        $unit = $room->units()->findOrFail($unitId);

        $request->validate([
            'unit_number' => [
                'required', 'string', 'max:50',
                Rule::unique('room_units')->where('room_id', $roomId)->ignore($unit->id)
            ],
            'name'      => 'nullable|string|max:255',
            'floor'     => 'nullable|string|max:50',
            'status'    => 'required|in:available,occupied,maintenance',
            'notes'     => 'nullable|string',
            'thumbnail' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only(['unit_number', 'name', 'floor', 'status', 'notes']);

        if ($request->hasFile('thumbnail')) {
            // Hapus foto lama jika ada
            if ($unit->thumbnail && !str_starts_with($unit->thumbnail, 'http')) {
                Storage::disk('public')->delete($unit->thumbnail);
            }
            $data['thumbnail'] = $request->file('thumbnail')->store('room-units', 'public');
        }

        $unit->update($data);

        return response()->json([
            'message' => 'Unit berhasil diupdate',
            'data'    => $this->formatUnit($unit->fresh()),
        ]);
    }

    public function destroy($roomId, $unitId): JsonResponse
    {
        $room = Room::findOrFail($roomId);
        $unit = $room->units()->findOrFail($unitId);

        // Jangan hapus jika ada booking aktif
        if ($unit->bookings()->whereIn('status', ['active', 'waiting_payment', 'payment_uploaded'])->exists()) {
            return response()->json([
                'message' => 'Tidak dapat menghapus unit yang memiliki pesanan aktif'
            ], 422);
        }

        // Hapus foto jika ada
        if ($unit->thumbnail && !str_starts_with($unit->thumbnail, 'http')) {
            Storage::disk('public')->delete($unit->thumbnail);
        }

        $unit->delete();

        // Update room stock
        $room->update(['stock' => $room->units()->count()]);

        return response()->json(['message' => 'Unit berhasil dihapus']);
    }

    private function formatUnit(RoomUnit $unit): array
    {
        return [
            'id'           => $unit->id,
            'room_id'      => $unit->room_id,
            'unit_number'  => $unit->unit_number,
            'name'         => $unit->name,
            'floor'        => $unit->floor,
            'status'       => $unit->status,
            'notes'        => $unit->notes,
            'thumbnail'    => $unit->thumbnail_url, // URL lengkap
            'created_at'   => $unit->created_at?->toIso8601String(),
        ];
    }
}
