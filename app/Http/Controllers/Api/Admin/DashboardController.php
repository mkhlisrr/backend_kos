<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $activeBookings  = Booking::where('status', 'active')->count();
        $pendingPayments = Booking::where('status', 'payment_uploaded')->count();
        $monthlyIncome   = Booking::whereIn('status', ['active', 'completed'])
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_price');
        $totalUsers = User::where('role', 'user')->count();

        $revenueChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $revenue = Booking::whereIn('status', ['active', 'completed'])
                ->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->sum('total_price');
            $revenueChart[] = ['month' => $date->format('M Y'), 'revenue' => (int) $revenue];
        }

        $statusCounts = Booking::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $recentBookings = Booking::with(['user', 'room', 'kos'])
            ->latest()->take(10)->get()
            ->map(fn($b) => [
                'booking_code' => $b->booking_code,
                'status'       => $b->status,
                'start_date'   => $b->start_date?->format('d M Y'),
                'total_price'  => $b->total_price,
                'user'         => ['name' => $b->user?->name],
                'kos'          => ['name' => $b->kos?->name ?? '-'],
                'room'         => ['name' => $b->room?->name ?? '-'],
            ]);

        $lowStockRooms = Room::with('kos')
            ->where('stock', '<=', 1)->where('is_available', true)->get()
            ->map(fn($r) => [
                'id' => $r->id, 'name' => $r->name, 'stock' => $r->stock,
                'kos' => ['name' => $r->kos?->name],
            ]);

        return response()->json([
            'stats' => compact('activeBookings', 'pendingPayments', 'monthlyIncome', 'totalUsers'),
            'revenue_chart'       => $revenueChart,
            'status_distribution' => $statusCounts,
            'recent_bookings'     => $recentBookings,
            'low_stock_rooms'     => $lowStockRooms,
        ]);
    }
}
