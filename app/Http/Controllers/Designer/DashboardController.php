<?php

namespace App\Http\Controllers\Designer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\DesignerStat;
use App\Models\OrderSplit;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\ActivityLog;
use Carbon\Carbon;


class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $designerId = Auth::id();

        try {
            $selectedDate = $request->filled('tanggal')
                ? Carbon::parse($request->query('tanggal'))
                : now();
        } catch (\Throwable) {
            $selectedDate = now();
        }

        $isToday = $selectedDate->isToday();
        $endOfSelected = $selectedDate->copy()->endOfDay();

        $stats = DesignerStat::where('designer_id', $designerId)->first();

        $orderSelesaiCount = Order::where('designer_id', $designerId)
            ->where('status', Order::STATUS_COMPLETED)
            ->when(!$isToday, fn ($q) => $q->where('completed_at', '<=', $endOfSelected))
            ->count();

        $totalPendapatan = $isToday
            ? (float) ($stats?->total_earning ?? 0)
            : (float) OrderSplit::where('designer_id', $designerId)
                ->whereHas('order', function ($q) use ($endOfSelected) {
                    $q->where('status', Order::STATUS_COMPLETED)
                        ->where('completed_at', '<=', $endOfSelected);
                })
                ->sum('designer_earning');

        $statistik = [
            'order_baru'       => Order::inJobPool()->count(),
            'order_aktif'      => Order::where('designer_id', $designerId)
                                        ->whereIn('status', [
                                            Order::STATUS_IN_PROGRESS,
                                            Order::STATUS_DELIVERABLE_SENT,
                                            Order::STATUS_REVISION_NEEDED,
                                            Order::STATUS_WAITING_CUSTOMER_DECISION,
                                        ])
                                        ->count(),
            'order_selesai'    => $orderSelesaiCount,
            'rating'           => (float) ($stats?->average_rating ?? 0),
            'jumlah_ulasan'    => $stats?->completed_orders ?: $orderSelesaiCount,
            'total_pendapatan' => $totalPendapatan,
        ];

        $orderAktif = Order::with(['product', 'productTier', 'customer'])
            ->where('designer_id', $designerId)
            ->whereIn('status', [
                Order::STATUS_IN_PROGRESS,
                Order::STATUS_DELIVERABLE_SENT,
                Order::STATUS_REVISION_NEEDED,
                Order::STATUS_WAITING_CUSTOMER_DECISION,
            ])
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        $pekerjaanTerbaru = Order::with(['product', 'productTier', 'customer'])
            ->inJobPool()
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        // ============ PENDAPATAN BULANAN ============
        $bulanIni = OrderSplit::where('designer_id', $designerId)
            ->whereHas('order', function ($q) use ($selectedDate) {
                $q->where('status', Order::STATUS_COMPLETED)
                ->whereMonth('completed_at', $selectedDate->month)
                ->whereYear('completed_at', $selectedDate->year);
            })
            ->sum('designer_earning');

        // Total earning (NET) bulan lalu
        $prevMonthDate = $selectedDate->copy()->subMonthNoOverflow();
        $bulanLalu = OrderSplit::where('designer_id', $designerId)
            ->whereHas('order', function ($q) use ($prevMonthDate) {
                $q->where('status', Order::STATUS_COMPLETED)
                ->whereMonth('completed_at', $prevMonthDate->month)
                ->whereYear('completed_at', $prevMonthDate->year);
            })
            ->sum('designer_earning');

        $target = max(2_000_000, round((float) $bulanLalu * 1.1, -5));

        $pendapatan = [
            'bulan_ini'  => (float) $bulanIni,
            'bulan_lalu' => (float) $bulanLalu,
            'target'     => (float) $target,
        ];

        $persenBulanIni  = $target > 0 ? (int) min(100, round($bulanIni / $target * 100)) : 0;
        $persenBulanLalu = $target > 0 ? (int) min(100, round($bulanLalu / $target * 100)) : 0;

        $notifikasi = Notification::where('user_id', $designerId)
            ->latest()
            ->take(4)
            ->get()
            ->map(fn ($n) => (object) [
                'judul'    => $n->title,
                'isi'      => $n->body,
                'waktu'    => $n->created_at->diffForHumans(),
                'order_id' => $n->data['order_id'] ?? null,
            ]);

        $trenBulanan = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = $selectedDate->copy()->subMonthsNoOverflow($i);
            $total = \App\Models\OrderSplit::where('designer_id', $designerId)
                ->whereHas('order', function ($q) use ($date) {
                    $q->where('status', Order::STATUS_COMPLETED)
                    ->whereMonth('completed_at', $date->month)
                    ->whereYear('completed_at', $date->year);
                })
                ->sum('designer_earning');

            $trenBulanan[] = [
                'bulan' => $date->translatedFormat('M Y'),
                'total' => (float) $total,
            ];
        }

        $statusBreakdown = [
            'in_progress'      => $orderAktif->where('status', Order::STATUS_IN_PROGRESS)->count(),
            'deliverable_sent' => $orderAktif->where('status', Order::STATUS_DELIVERABLE_SENT)->count(),
            'revision_needed'  => $orderAktif->where('status', Order::STATUS_REVISION_NEEDED)->count(),
            'waiting_decision' => $orderAktif->where('status', Order::STATUS_WAITING_CUSTOMER_DECISION)->count(),
        ];

        $kapasitasMax     = $stats?->max_active_orders ?? 5;
        $kapasitasTerpakai = $statistik['order_aktif'];
        $persenKapasitas  = $kapasitasMax > 0
            ? (int) min(100, round($kapasitasTerpakai / $kapasitasMax * 100))
            : 0;

        $isAvailable = ($stats?->availability_status ?? 'available') === 'available';
        $isSuspended = $stats?->suspended_until && $stats->suspended_until->isFuture();

        $jobPoolTersedia = Order::inJobPool()->count();

        return view('designer.dashboard', [
            'stats'                 => $stats,  
            'statistik'             => $statistik,
            'orderAktif'            => $orderAktif,
            'pekerjaanTerbaru'      => $pekerjaanTerbaru,
            'pendapatan'            => $pendapatan,
            'persenBulanIni'        => $persenBulanIni,
            'persenBulanLalu'       => $persenBulanLalu,
            'notifikasi'            => $notifikasi,
            'jobPoolTersedia'       => $jobPoolTersedia,
            'pekerjaanSayaCount'    => $statistik['order_aktif'],
            'notifikasiBelumDibaca' => Notification::where('user_id', $designerId)->unread()->count(),
            'trenBulanan'           => $trenBulanan,
            'statusBreakdown' => $statusBreakdown,
            'kapasitasMax'      => $kapasitasMax,
            'kapasitasTerpakai' => $kapasitasTerpakai,
            'persenKapasitas'   => $persenKapasitas,
            'isAvailable'       => $isAvailable,
            'isSuspended'       => $isSuspended,
            'selectedDate'      => $selectedDate,
        ]);

    }

    public function jobPool(): View
    {
        $orders = Order::with(['product', 'productTier', 'customer'])
            ->inJobPool()
            ->orderByDesc('created_at')
            ->paginate(12);

        $jobPoolTersedia = $orders->total();

        return view('designer.job-pool', compact('orders', 'jobPoolTersedia'));
    }

    public function notifikasi(): View
    {
        $designerId = Auth::id();

        $notifikasi = Order::with(['product'])
            ->where('designer_id', $designerId)
            ->orderByDesc('updated_at')
            ->take(20)
            ->get()
            ->map(fn ($order) => (object) [
                'judul'    => $this->labelAktivitas($order->status),
                'isi'      => $order->product?->name ?? 'Pekerjaan',
                'waktu'    => $order->updated_at->diffForHumans(),
                'order_id' => $order->id,
            ]);

        return view('designer.notifikasi', compact('notifikasi'));
    }

    public function riwayat(): View
    {
        $designerId = Auth::id();

        $orders = Order::with(['product', 'productTier', 'customer'])
            ->where('designer_id', $designerId)
            ->riwayat()
            ->orderByDesc('completed_at')
            ->paginate(12);

        return view('designer.riwayat', compact('orders'));
    }


    private function labelAktivitas(string $status): string
    {
        return match ($status) {
            Order::STATUS_PENDING                   => 'Pekerjaan baru menunggu',
            Order::STATUS_WAITING_DESIGNER          => 'Pekerjaan baru di pool',
            Order::STATUS_IN_PROGRESS               => 'Sedang dikerjakan',
            Order::STATUS_DELIVERABLE_SENT          => 'Menunggu review customer',
            Order::STATUS_REVISION_NEEDED           => 'Revisi baru dari customer',
            Order::STATUS_WAITING_CUSTOMER_DECISION => 'Menunggu keputusan customer',
            Order::STATUS_COMPLETED                 => 'Pekerjaan selesai',
            Order::STATUS_CANCELLED                 => 'Pekerjaan dibatalkan',
            Order::STATUS_REFUND_REQUESTED          => 'Customer ajukan refund',
            Order::STATUS_REFUNDED                  => 'Refund selesai',
            default                                 => 'Update pekerjaan',
        };
    }

        public function toggleAvailability(): \Illuminate\Http\RedirectResponse
    {
        $designerId = Auth::id();
        $stats = DesignerStat::where('designer_id', $designerId)->first();

        if (!$stats) {
            return back()->withErrors(['availability' => 'Data statistik tidak ditemukan.']);
        }

        if ($stats->suspended_until && $stats->suspended_until->isFuture()) {
            return back()->withErrors(['availability' => 'Anda sedang di-suspend, tidak bisa mengubah status.']);
        }

        $statusLama = $stats->availability_status;
        $statusBaru = $statusLama === 'available' ? 'unavailable' : 'available';

        $stats->update(['availability_status' => $statusBaru]);

        ActivityLog::record(
            'update_availability',
            "Mengubah status availability: {$statusLama} → {$statusBaru}",
            'designer_stat',
            $stats->id
        );

        return back()->with('status', 'Status availability diperbarui.');
    }
}