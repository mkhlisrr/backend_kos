<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Kos;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $year = $request->period ?? now()->year;
        $kosId = $request->kos_id;

        $bookingsQuery = Booking::whereIn('status', ['active', 'completed'])
            ->whereYear('created_at', $year);
            
        if ($kosId) {
            $bookingsQuery->where('kos_id', $kosId);
        }

        $totalRevenue = (clone $bookingsQuery)->sum('total_price');
        $totalTenants = (clone $bookingsQuery)->distinct('user_id')->count('user_id');

        $kosQuery = Kos::with('rooms')->where('is_active', true);
        if ($kosId) {
            $kosQuery->where('id', $kosId);
        }
        $kosList = $kosQuery->get();
        
        $totalRooms = $kosList->sum(fn($k) => $k->rooms->count());
        $occupiedRooms = $kosList->sum(fn($k) => $k->rooms->where('stock', 0)->count()); 
        
        $avgOccupancy = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;

        $incomeData = [];
        $occupancyData = [];
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        for ($i = 1; $i <= 12; $i++) {
            $monthlyRevenue = (clone $bookingsQuery)->whereMonth('created_at', $i)->sum('total_price');
            $monthlyTenants = (clone $bookingsQuery)->whereMonth('created_at', $i)->distinct('user_id')->count('user_id');
            
            $incomeData[] = [
                'month' => $months[$i - 1],
                'revenue' => $monthlyRevenue
            ];

            $occRate = $totalRooms > 0 ? round(($monthlyTenants / $totalRooms) * 100) : 0;
            if ($occRate > 100) $occRate = 100;

            $occupancyData[] = [
                'month' => $months[$i - 1],
                'occupancy_rate' => $occRate,
                'total_tenants' => $monthlyTenants
            ];
        }

        return response()->json([
            'data' => [
                'summary' => [
                    'total_revenue' => $totalRevenue,
                    'avg_occupancy' => $avgOccupancy,
                    'total_tenants' => $totalTenants,
                ],
                'income_data' => $incomeData,
                'occupancy_data' => $occupancyData,
            ]
        ]);
    }

    public function income(Request $request): JsonResponse
    {
        $month = $request->month ?? now()->month;
        $year  = $request->year  ?? now()->year;

        $total = Booking::whereIn('status', ['active', 'completed'])
            ->whereMonth('created_at', $month)->whereYear('created_at', $year)->sum('total_price');

        $daily = Booking::whereIn('status', ['active', 'completed'])
            ->whereMonth('created_at', $month)->whereYear('created_at', $year)
            ->selectRaw('DATE(created_at) as date, SUM(total_price) as total')
            ->groupBy('date')->orderBy('date')->get();

        $byKos = Kos::withCount(['bookings as booking_count' => fn($q) =>
                $q->whereIn('status', ['active', 'completed'])
                  ->whereMonth('created_at', $month)->whereYear('created_at', $year)])
            ->withSum(['bookings as total_income' => fn($q) =>
                $q->whereIn('status', ['active', 'completed'])
                  ->whereMonth('created_at', $month)->whereYear('created_at', $year)], 'total_price')
            ->having('booking_count', '>', 0)->get();

        return response()->json([
            'total'       => $total,
            'daily_chart' => $daily,
            'by_kos'      => $byKos->map(fn($k) => ['name' => $k->name, 'bookings' => $k->booking_count, 'income' => $k->total_income]),
        ]);
    }

    public function bookings(Request $request): JsonResponse
    {
        $query = Booking::query()
            ->when($request->start_date, fn($q) => $q->where('created_at', '>=', $request->start_date))
            ->when($request->end_date, fn($q) => $q->where('created_at', '<=', $request->end_date . ' 23:59:59'));

        $total = $query->count();
        $byStatus = (clone $query)->selectRaw('status, COUNT(*) as count')->groupBy('status')->get();

        return response()->json([
            'total'     => $total,
            'by_status' => $byStatus,
        ]);
    }

    public function occupancy(): JsonResponse
    {
        $kos = Kos::with('rooms')->where('is_active', true)->get()->map(function ($k) {
            $total    = $k->rooms->count();
            $occupied = $k->rooms->where('stock', 0)->count();
            return [
                'name'       => $k->name,
                'total'      => $total,
                'occupied'   => $occupied,
                'percentage' => $total > 0 ? round(($occupied / $total) * 100) : 0,
            ];
        });

        $topRooms = Room::withCount(['bookings as booking_count'])->orderBy('booking_count', 'desc')->take(5)->get()
            ->map(fn($r) => ['name' => $r->name, 'kos' => $r->kos?->name, 'bookings' => $r->booking_count]);

        return response()->json([
            'occupancy_by_kos' => $kos,
            'top_rooms'        => $topRooms,
            'average_occupancy' => $kos->avg('percentage') ?? 0,
        ]);
    }
}
