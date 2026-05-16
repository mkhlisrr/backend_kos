<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kos;
use App\Models\KosImage;
use App\Models\KosFacility;
use App\Models\KosRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KosController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $kos = Kos::with(['rooms', 'images'])
            ->when($request->search, fn($q) => $q->where('name', 'ILIKE', '%'.$request->search.'%'))
            ->when($request->city, fn($q) => $q->where('city', $request->city))
            ->latest()->paginate(20);

        return response()->json([
            'data' => $kos->map(fn($k) => $this->format($k)),
            'meta' => ['total' => $kos->total(), 'last_page' => $kos->lastPage(), 'current_page' => $kos->currentPage()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:putra,putri,campur',
            'address'     => 'required|string',
            'district'    => 'required|string',
            'city'        => 'required|string',
            'province'    => 'required|string',
            'thumbnail'   => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'gallery.*'   => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'facilities'  => 'nullable|array',
            'rules'       => 'nullable|array',
        ]);

        $slug = Str::slug($request->name) . '-' . Str::random(5);
        $data = $request->except(['thumbnail', 'gallery', 'facilities', 'rules']);
        $data['slug'] = $request->slug ?? $slug;

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('kos/thumbnails', 'public');
        }

        $kos = Kos::create($data);

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $img) {
                $path = $img->store('kos/gallery', 'public');
                KosImage::create(['kos_id' => $kos->id, 'image_path' => $path]);
            }
        }

        if ($request->facilities) {
            $facilities = is_string($request->facilities) ? json_decode($request->facilities, true) : $request->facilities;
            foreach ((array)$facilities as $f) {
                KosFacility::create(['kos_id' => $kos->id, 'facility_name' => $f]);
            }
        }

        if ($request->rules) {
            $rules = is_string($request->rules) ? json_decode($request->rules, true) : $request->rules;
            foreach ((array)$rules as $r) {
                KosRule::create(['kos_id' => $kos->id, 'rule_text' => $r]);
            }
        }

        return response()->json(['message' => 'Kos berhasil ditambahkan', 'data' => $this->format($kos->load(['rooms', 'images', 'facilities', 'rules']))], 201);
    }

    public function show(int $id): JsonResponse
    {
        $kos = Kos::with(['rooms', 'images', 'facilities', 'rules', 'bankAccounts'])->findOrFail($id);
        return response()->json(['data' => $this->format($kos)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $kos = Kos::findOrFail($id);

        $request->validate([
            'name'       => 'required|string|max:255',
            'type'       => 'required|in:putra,putri,campur',
            'address'    => 'required|string',
            'district'   => 'required|string',
            'city'       => 'required|string',
            'province'   => 'required|string',
            'thumbnail'  => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'gallery.*'  => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'facilities' => 'nullable',
            'rules'      => 'nullable',
        ]);

        $data = $request->except(['thumbnail', 'gallery', 'facilities', 'rules', '_method']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('kos/thumbnails', 'public');
        }

        $kos->update($data);

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $img) {
                $path = $img->store('kos/gallery', 'public');
                KosImage::create(['kos_id' => $kos->id, 'image_path' => $path]);
            }
        }

        if ($request->has('facilities')) {
            $kos->facilities()->delete();
            $facilities = is_string($request->facilities) ? json_decode($request->facilities, true) : $request->facilities;
            foreach ((array)$facilities as $f) {
                KosFacility::create(['kos_id' => $kos->id, 'facility_name' => $f]);
            }
        }

        if ($request->has('rules')) {
            $kos->rules()->delete();
            $rules = is_string($request->rules) ? json_decode($request->rules, true) : $request->rules;
            foreach ((array)$rules as $r) {
                KosRule::create(['kos_id' => $kos->id, 'rule_text' => $r]);
            }
        }

        return response()->json(['message' => 'Kos berhasil diperbarui', 'data' => $this->format($kos->fresh(['rooms', 'images', 'facilities', 'rules']))]);
    }

    public function destroy(int $id): JsonResponse
    {
        $kos = Kos::findOrFail($id);
        $kos->delete();
        return response()->json(['message' => 'Kos berhasil dihapus']);
    }

    public function toggleActive(int $id): JsonResponse
    {
        $kos = Kos::findOrFail($id);
        $kos->update(['is_active' => !$kos->is_active]);
        return response()->json(['message' => 'Status kos berhasil diubah', 'is_active' => $kos->is_active]);
    }

    private function format(Kos $kos): array
    {
        return [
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
            'rooms_count' => $kos->rooms?->count() ?? 0,
            'images'      => $kos->images?->map(fn($i) => ['id' => $i->id, 'url' => $i->image_url]) ?? [],
            'facilities'  => $kos->facilities?->pluck('facility_name') ?? [],
            'rules'       => $kos->rules?->pluck('rule_text') ?? [],
        ];
    }
}
