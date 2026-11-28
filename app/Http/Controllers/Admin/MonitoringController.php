<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\R2StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\OrderRefund;
use App\Models\OrderLog;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;


class MonitoringController extends Controller
{
    protected R2StorageService $r2Storage;

    public function __construct(R2StorageService $r2Storage)
    {
        $this->r2Storage = $r2Storage;
    }

    /**
     * Halaman Utama Monitoring (Progress Pekerjaan & Verifikasi Pembayaran)
     */
    public function index(Request $request)
    {
        // Card Statistik Ringkas Top Bar
        $stats = [
            'pending_payments' => Payment::where('status', Payment::STATUS_PENDING)->count(),
            'active_orders'     => Order::whereIn('status', [
                'pending',
                'waiting_designer',
                'in_progress',
                'revision_needed',
                'deliverable_sent'
            ])->count(),
            'completed_orders'  => Order::where('status', Order::STATUS_COMPLETED)->count(),
            'late_orders'       => Order::whereIn('status', [
                'pending',
                'waiting_designer',
                'in_progress',
                'revision_needed',
                'deliverable_sent'
            ])->where('deadline', '<', now())->count(),
        ];

        // Query Data Progress Pekerjaan (Server-Side Pagination 10 data per halaman)
        $query = Order::with(['customer', 'designer', 'product', 'productTier']);

        // Filter Pencarian
        if ($request->filled('q')) {
            $search = $request->query('q');
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', function ($c) use ($search) {
                        $c->where('full_name', 'ilike', "%{$search}%")
                            ->orWhere('email', 'ilike', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($p) use ($search) {
                        $p->where('name', 'ilike', "%{$search}%");
                    });
            });
        }

        // Filter Status Order
        if ($request->filled('status_order')) {
            $query->where('status', $request->query('status_order'));
        }

        // Sorting / Urutkan
        $sort = $request->query('sort', 'terbaru');
        if ($sort === 'terlama') {
            $query->oldest();
        } elseif ($sort === 'deadline') {
            $query->orderByRaw('deadline ASC NULLS LAST');
        } else {
            $query->latest();
        }

        // Paginate Data
        $orders = $query->paginate(15)->withQueryString();

        // Hanya status PENDING atau riwayat 30 hari terakhir dengan hard limit 100 data
        $payments = Payment::with(['order.customer', 'order.product'])
            ->where(function ($q) {
                $q->where('status', Payment::STATUS_PENDING)
                    ->orWhere('created_at', '>=', now()->subDays(30));
            })
            ->latest()
            ->limit(100)
            ->get();

        // Transformasi Temporary URL Private R2 Cloudflare
        $payments->transform(function ($payment) {
            if ($payment->proof_url) {
                try {
                    $payment->proof_url_temp = $this->r2Storage->temporaryUrlPrivate($payment->proof_url);
                } catch (\Exception $e) {
                    $payment->proof_url_temp = null;
                    Log::error('Gagal generate temporary URL R2: ' . $e->getMessage());
                }
            }
            return $payment;
        });

        return view('admin.monitoring', compact('stats', 'orders', 'payments'));
    }

    public function detail(Order $order)
    {
        $order->load(['customer', 'designer', 'product', 'productTier', 'logs.actor']);

        // Urutkan riwayat log pengerjaan berdasarkan waktu dibuat
        $logs = $order->logs->sortBy('created_at')->values()->map(function ($log) {
            return [
                'id'         => $log->id,
                'action'     => $log->action,
                'status'     => $log->status,
                'note'       => $log->note ?? 'Tidak ada catatan tambahan.',
                'actor_name' => $log->actor?->full_name ?? 'Sistem',
                'time'       => $log->created_at ? $log->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-',
            ];
        });

        return response()->json([
            'order_code'    => '#' . $order->order_code,
            'product_name'  => $order->product?->name . ($order->productTier ? ' (' . $order->productTier->name . ')' : ''),
            'customer_name' => $order->customer?->full_name ?? '-',
            'designer_name' => $order->designer?->full_name ?? 'Belum Ada Desainer',
            'deadline'      => $order->deadline ? $order->deadline->translatedFormat('d M Y, H:i') . ' WIB' : '-',
            'updated_at'    => $order->updated_at ? $order->updated_at->translatedFormat('d M Y, H:i') . ' WIB' : '-',
            'status'        => $order->status,
            'status_label'  => Order::STATUS_LABELS[$order->status] ?? $order->status,
            'is_late'       => $order->isDeadlineMissed(),
            'logs'          => $logs,
        ]);
    }

    /**
     * ACC / Approve Pembayaran
     */
    public function approvePayment(Payment $payment)
    {
        if ($payment->isSuccess()) {
            return back()->with('error', 'Pembayaran ini sudah terverifikasi sebelumnya.');
        }

        DB::beginTransaction();
        try {
            $payment->markAsSuccess();

            $order = $payment->order;
            if ($order && $payment->isOrderPayment()) {
                $nextStatus = $order->designer_id
                    ? Order::STATUS_IN_PROGRESS
                    : Order::STATUS_WAITING_DESIGNER;

                $order->update([
                    'status'      => $nextStatus,
                    'assigned_at' => $order->assigned_at ?? now(),
                ]);
            } elseif ($order && $payment->isRevisionFee()) {
                $order->increment('paid_revision_quota');

                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => Auth::id(),
                    'action'   => 'revision_payment_approved',
                    'status'   => $order->status,
                    'note'     => 'Admin menyetujui pembayaran revisi. Customer kini punya 1 kuota revisi tambahan.',
                ]);

                Notification::create([
                    'user_id' => $order->customer_id,
                    'type'    => Notification::TYPE_PAYMENT,
                    'title'   => 'Pembayaran Revisi Disetujui',
                    'body'    => "Pembayaran revisi untuk order {$order->order_code} disetujui. Sekarang Anda bisa mengajukan 1x revisi tambahan.",
                    'data'    => ['url' => route('customer.pesanan.show', $order->id)],
                ]);
            }



            DB::commit();

            return back()->with('success', "Pembayaran untuk Order {$payment->order->order_code} berhasil di-ACC!");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal ACC Pembayaran: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses verifikasi pembayaran.');
        }
    }

    /**
     * Tolak / Reject Pembayaran
     */
    /**
     * Tolak / Reject Pembayaran
     * - type=order       → order dibatalkan (cancelled)
     * - type=revision_fee → order tetap lanjut, hanya payment yang ditolak
     */
    public function rejectPayment(Payment $payment)
    {
        if ($payment->isSuccess()) {
            return back()->with('error', 'Pembayaran ini sudah terverifikasi, tidak bisa ditolak.');
        }

        if ($payment->status === Payment::STATUS_GAGAL) {
            return back()->with('error', 'Pembayaran ini sudah ditolak sebelumnya.');
        }

        DB::beginTransaction();
        try {
            $payment->update([
                'status'  => Payment::STATUS_GAGAL,
                'paid_at' => null,
            ]);

            $order     = $payment->order;
            $cancelled = false;

            // ---------- Pembayaran utama → batalkan order ----------
            if ($order && $payment->isOrderPayment()) {
                // Safety: jangan batalkan kalau sudah terminal atau ada payment lain yang sukses
                $hasOtherSuccess = $order->payments()
                    ->where('id', '!=', $payment->id)
                    ->where('type', Payment::TYPE_ORDER)
                    ->where('status', Payment::STATUS_BERHASIL)
                    ->exists();

                $cancellable = in_array($order->status, [
                    Order::STATUS_PENDING,
                    Order::STATUS_WAITING_DESIGNER,
                ], true);

                if (! $hasOtherSuccess && $cancellable) {
                    $order->update([
                        'status'                 => Order::STATUS_CANCELLED,
                        'cancelled_at'           => now(),
                        'cannot_continue_reason' => 'Pembayaran ditolak oleh admin.',
                        'cannot_continue_at'     => now(),
                    ]);

                    OrderLog::create([
                        'order_id' => $order->id,
                        'actor_id' => Auth::id(),
                        'action'   => 'payment_rejected',
                        'status'   => Order::STATUS_CANCELLED,
                        'note'     => 'Admin menolak pembayaran. Pesanan dibatalkan otomatis.',
                    ]);

                    Notification::create([
                        'user_id' => $order->customer_id,
                        'type'    => Notification::TYPE_PAYMENT,
                        'title'   => 'Pembayaran Ditolak',
                        'body'    => "Pembayaran untuk order {$order->order_code} ditolak. Pesanan telah dibatalkan.",
                        'data'    => ['url' => route('customer.pesanan.show', $order->id)],
                    ]);

                    $cancelled = true;
                } else {
                    Log::warning('Payment ditolak tapi order tidak di-cancel.', [
                        'order_id'          => $order->id,
                        'payment_id'        => $payment->id,
                        'order_status'      => $order->status,
                        'has_other_success' => $hasOtherSuccess,
                    ]);
                }
            }
            elseif ($order && $payment->isRevisionFee()) {
                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => Auth::id(),
                    'action'   => 'revision_payment_rejected',
                    'status'   => $order->status,
                    'note'     => 'Admin menolak pembayaran revisi.',
                ]);

                Notification::create([
                    'user_id' => $order->customer_id,
                    'type'    => Notification::TYPE_PAYMENT,
                    'title'   => 'Pembayaran Revisi Ditolak',
                    'body'    => "Pembayaran revisi untuk order {$order->order_code} ditolak. Silakan hubungi admin.",
                    'data'    => ['url' => route('customer.pesanan.show', $order->id)],
                ]);
            }

            DB::commit();

            $message = $cancelled
                ? "Pembayaran ditolak. Pesanan {$payment->order->order_code} telah dibatalkan."
                : "Pembayaran untuk Order {$payment->order->order_code} telah ditolak.";

            return back()->with('warning', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal Tolak Pembayaran: ' . $e->getMessage());
            return back()->with('error', 'Gagal menolak pembayaran.');
        }
    }

    public function selesaikanRefund(Request $request, OrderRefund $refund)
    {
        if ($refund->isCompleted()) {
            return back()->with('error', 'Refund ini sudah selesai diproses.');
        }

        $request->validate([
            'proof' => 'required|file|mimes:png,jpg,jpeg,webp,pdf|max:5120',
        ], [
            'proof.required' => 'Bukti transfer refund wajib diunggah.',
            'proof.mimes'    => 'Format file harus PNG, JPG, WEBP, atau PDF.',
            'proof.max'      => 'Ukuran bukti maksimal 5 MB.',
        ]);

        DB::beginTransaction();
        try {
            /** @var R2StorageService $storage */
            $storage = app(R2StorageService::class);
            $proofPath = $storage->upload($request->file('proof'), 'refund-proofs');

            $refund->markAsCompleted(Auth::user(), $proofPath);

            $order = $refund->order;
            $order->update(['status' => Order::STATUS_REFUNDED]);

            OrderLog::create([
                'order_id' => $order->id,
                'actor_id' => Auth::id(),
                'action'   => OrderLog::ACTION_REFUND_COMPLETED,
                'status'   => Order::STATUS_REFUNDED,
                'note'     => 'Admin telah memproses pengembalian dana ke customer beserta bukti transfer.',
            ]);

            Notification::create([
                'user_id' => $order->customer_id,
                'type'    => Notification::TYPE_REFUND_COMPLETED,
                'title'   => 'Refund Selesai',
                'body'    => "Dana refund untuk order {$order->order_code} telah ditransfer. Silakan cek bukti transfer di halaman pesanan.",
                'data'    => ['url' => route('customer.pesanan.show', $order->id)],
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal proses refund: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses refund: ' . $e->getMessage());
        }

        return back()->with('success', "Refund order {$refund->order->order_code} berhasil diselesaikan.");
    }
}
