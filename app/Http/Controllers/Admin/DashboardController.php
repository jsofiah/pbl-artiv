<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use App\Jobs\ExportDashboardReportJob;
use Illuminate\Http\Request;
use App\Jobs\CalculateDashboardStatsJob;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Menampilkan Halaman Utama Dashboard Admin
     */
    public function index(Request $request)
    {
        try {
            $selectedDate = $request->filled('tanggal')
                ? Carbon::parse($request->query('tanggal'))
                : now();
        } catch (\Throwable) {
            $selectedDate = now();
        }

        $isToday = $selectedDate->isToday();

        // 1. Ambil data statistik dari Cache (hanya jika tanggal hari ini) atau hitung sesuai tanggal terpilih
        $stats = $isToday ? Cache::get('admin_dashboard_stats') : null;
        if (! $stats) {
            if ($isToday) {
                CalculateDashboardStatsJob::dispatchSync();
                $stats = Cache::get('admin_dashboard_stats');
            } else {
                $endOfSelected = $selectedDate->copy()->endOfDay();
                $paidOrdersMonthly = Payment::where('status', Payment::STATUS_BERHASIL)
                    ->where('type', Payment::TYPE_ORDER)
                    ->whereYear('paid_at', $selectedDate->year)
                    ->whereMonth('paid_at', $selectedDate->month)
                    ->count();
                $completedOrdersMonthly = Order::where('status', Order::STATUS_COMPLETED)
                    ->whereYear('completed_at', $selectedDate->year)
                    ->whereMonth('completed_at', $selectedDate->month)
                    ->count();
                $avgRatingMonthly = \App\Models\Review::whereYear('created_at', $selectedDate->year)
                    ->whereMonth('created_at', $selectedDate->month)
                    ->avg('rating') ?? 0;
                $monthlyRevenueForStats = Payment::where('status', Payment::STATUS_BERHASIL)
                    ->whereYear('paid_at', $selectedDate->year)
                    ->whereMonth('paid_at', $selectedDate->month)
                    ->sum('amount');

                $stats = [
                    'pending_payments'         => Payment::where('status', Payment::STATUS_PENDING)->where('created_at', '<=', $endOfSelected)->count(),
                    'paid_orders_monthly'      => $paidOrdersMonthly,
                    'unpaid_expired'           => Order::kedaluwarsaPembayaran()->where('created_at', '<=', $endOfSelected)->count(),
                    'unpaid_active'            => Order::menungguPembayaran()->where('created_at', '<=', $endOfSelected)->count(),
                    'waiting_designer_orders'  => Order::where('status', Order::STATUS_WAITING_DESIGNER)->where('created_at', '<=', $endOfSelected)->count(),
                    'in_progress_orders'       => Order::where('status', Order::STATUS_IN_PROGRESS)->where('created_at', '<=', $endOfSelected)->count(),
                    'completed_orders_monthly' => $completedOrdersMonthly,
                    'designer_avg_rating'      => number_format((float) $avgRatingMonthly, 1),
                    'monthly_revenue'          => $monthlyRevenueForStats,
                    'total_orders_all_time'    => Order::where('created_at', '<=', $endOfSelected)->count(),
                    'total_revenue_all_time'   => Payment::where('status', Payment::STATUS_BERHASIL)->where('paid_at', '<=', $endOfSelected)->sum('amount'),
                    'last_updated'             => $selectedDate->translatedFormat('d M Y'),
                ];
            }
        }

        // 2. Query Pendapatan Harian untuk ApexCharts (Bulan dari tanggal terpilih)
        $daysInMonth = $selectedDate->daysInMonth;

        $dailyPayments = Payment::where('status', Payment::STATUS_BERHASIL)
            ->whereYear('paid_at', $selectedDate->year)
            ->whereMonth('paid_at', $selectedDate->month)
            ->selectRaw('DATE(paid_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $chartDates = [];
        $chartRevenues = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::createFromDate($selectedDate->year, $selectedDate->month, $day);
            $dateKey = $date->format('Y-m-d');

            $chartDates[] = $date->format('d M');
            $chartRevenues[] = (float) ($dailyPayments[$dateKey] ?? 0);
        }

        // 3. Query Pendapatan Bulan Terpilih
        $monthlyRevenue = Payment::where('status', Payment::STATUS_BERHASIL)
            ->whereYear('paid_at', $selectedDate->year)
            ->whereMonth('paid_at', $selectedDate->month)
            ->sum('amount');

        // 4. Query 5 Transaksi Terbaru untuk Tabel (hingga tanggal terpilih)
        $recentOrders = Order::with(['customer', 'product'])
            ->where('created_at', '<=', $selectedDate->copy()->endOfDay())
            ->latest()
            ->take(5)
            ->get();

        // 5. Data Distribusi Kategori (hingga tanggal terpilih)
        $endOfSelectedStr = $selectedDate->copy()->endOfDay()->toDateTimeString();
        $categoryData = DB::table('products')
            ->leftJoin('orders', function ($join) use ($endOfSelectedStr) {
                $join->on('products.id', '=', 'orders.product_id')
                    ->where('orders.created_at', '<=', $endOfSelectedStr);
            })
            ->whereNull('products.deleted_at')
            ->select('products.name', DB::raw('COUNT(orders.id) as total'))
            ->groupBy('products.id', 'products.name')
            ->get();

        $categoryNames  = $categoryData->pluck('name')->toArray();
        $categoryCounts = $categoryData->pluck('total')->toArray();

        return view('admin.dashboard', compact(
            'stats',
            'selectedDate',
            'chartDates',
            'chartRevenues',
            'monthlyRevenue',
            'recentOrders',
            'categoryNames',
            'categoryCounts'
        ));
    }

    /**
     * Menangani Request Ekspor Laporan via Queue Worker
     */
    public function exportReport(Request $request)
    {
        $user = $request->user() ?? Auth::user();
        // Kirim job ke antrean background
        ExportDashboardReportJob::dispatch(
            $user,
            $request->input('start_date'),
            $request->input('end_date')
        );

        return back()->with('success', 'Ekspor laporan sedang diproses');
    }
}
