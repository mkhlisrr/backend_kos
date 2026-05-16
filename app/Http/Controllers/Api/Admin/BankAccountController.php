<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accounts = BankAccount::with('kos')
            ->when($request->kos_id, fn($q) => $q->where('kos_id', $request->kos_id))
            ->latest()->get();

        return response()->json(['data' => $accounts->map(fn($a) => [
            'id'             => $a->id,
            'kos_id'         => $a->kos_id,
            'kos_name'       => $a->kos?->name,
            'bank_name'      => $a->bank_name,
            'account_number' => $a->account_number,
            'account_holder' => $a->account_holder,
            'is_active'      => $a->is_active,
        ])]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'kos_id'         => 'required|exists:kos,id',
            'bank_name'      => 'required|string|max:50',
            'account_number' => 'required|string|min:10|max:16',
            'account_holder' => 'required|string|max:100',
            'is_active'      => 'boolean',
        ]);

        $account = BankAccount::create($request->all());
        return response()->json(['message' => 'Rekening berhasil ditambahkan', 'data' => $account], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $account = BankAccount::findOrFail($id);
        $request->validate([
            'kos_id'         => 'required|exists:kos,id',
            'bank_name'      => 'required|string|max:50',
            'account_number' => 'required|string|min:10|max:16',
            'account_holder' => 'required|string|max:100',
            'is_active'      => 'boolean',
        ]);
        $account->update($request->all());
        return response()->json(['message' => 'Rekening berhasil diperbarui', 'data' => $account]);
    }

    public function destroy(int $id): JsonResponse
    {
        BankAccount::findOrFail($id)->delete();
        return response()->json(['message' => 'Rekening berhasil dihapus']);
    }

    public function toggleActive(int $id): JsonResponse
    {
        $account = BankAccount::findOrFail($id);
        $account->update(['is_active' => !$account->is_active]);
        return response()->json(['message' => 'Status rekening diubah', 'is_active' => $account->is_active]);
    }
}
