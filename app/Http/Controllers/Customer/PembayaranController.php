<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Order;
use App\Models\OrderLog;
use App\Services\R2StorageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PembayaranController extends Controller
{
    protected R2StorageService $r2Storage;

    public function __construct(R2StorageService $r2Storage)
    {
        $this->r2Storage = $r2Storage;
    }

    /**
     * Customer mengunggah bukti pembayaran (untuk order baru atau revision_fee).
     */
    public function store(Request $request, Order $order)
    {
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        // 1. Order sudah dibatalkan → tolak
        if ($order->isCancelled()) {
            return back()->withErrors([
                'error' => 'Pesanan ini sudah dibatalkan. Silakan buat pesanan baru.',
            ]);
        }

        // 2. Batas 24 jam dihitung sejak order dibuat, atau sejak bukti terakhir ditolak admin
        if ($order->paymentDeadline()->isPast()) {
            return back()->withErrors([
                'error' => 'Maaf, waktu pembayaran telah kadaluwarsa.'
            ]);
        }

        // 3. Sudah pernah upload bukti pembayaran utama → tolak
        if ($order->payments()->where('type', Payment::TYPE_ORDER)->exists()) {
            return back()->withErrors([
                'error' => 'Bukti pembayaran untuk pesanan ini sudah pernah diunggah.',
            ]);
        }

        // 4. Cek tambahan 1 hari sejak order dibuat (jika diperlukan)
        if ($order->created_at->addDay()->isPast()) {
            return back()->withErrors([
                'error' => 'Maaf, waktu pembayaran telah kadaluwarsa (lebih dari 1 hari).'
            ]);
        }

        // 5. Validasi Input
        $request->validate([
            'method' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0',
            'type'   => 'sometimes|in:' . Payment::TYPE_ORDER . ',' . Payment::TYPE_REVISION_FEE,
            'proof'  => 'required|file|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $proofPath = null;
        $storage = $this->r2Storage;
        $type = $request->input('type', Payment::TYPE_ORDER);

        // 6. Proses Simpan ke Database & R2 Storage
        DB::beginTransaction();
        try {
            // Kunci baris order supaya dua unggahan bersamaan tidak membuat dua pembayaran pending
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($type === Payment::TYPE_ORDER && $lockedOrder->hasUploadedPayment()) {
                DB::rollBack();
                return redirect()->route('customer.pemesanan.sukses', $order->id);
            }

            // Upload file bukti ke R2
            $proofPath = $storage->uploadPrivate($request->file('proof'), 'payment-proofs');

            // Simpan record pembayaran
            $payment = Payment::create([
                'order_id'   => $order->id,
                'type'       => $type,
                'method'     => $request->method,
                'amount'     => $request->amount,
                'proof_url'  => $proofPath,
                'status'     => Payment::STATUS_PENDING,
                'paid_at'    => now(),
            ]);

            if ($type === Payment::TYPE_ORDER) {
                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => Auth::id(),
                    'action'   => 'payment_uploaded',
                    'status'   => $lockedOrder->status,
                    'note'     => 'Customer mengunggah bukti pembayaran dan menunggu verifikasi admin.',
                ]);
            }

            DB::commit();

            // Redirect ke halaman sukses
            return redirect()->route('customer.pemesanan.sukses', $order->id)
                ->with('success', 'Bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi admin.');
                
        } catch (\Exception $e) {
            DB::rollBack();

            // Hapus file dari R2 jika proses database gagal
            if ($proofPath) {
                try {
                    $storage->deletePrivate($proofPath);
                } catch (\Exception $ex) {
                    Log::error('Gagal menghapus file R2 saat rollback pembayaran: ' . $ex->getMessage());
                }
            }

            Log::error('Gagal memproses pembayaran: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Gagal memproses pembayaran: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Admin memverifikasi pembayaran.
     * (Dikomentari karena mungkin dipindah ke Controller Admin)
     */
    /*
    public function updateStatus(Request $request, Payment $payment)
    {
        $request->validate([
            'status' => 'required|in:' . Payment::STATUS_BERHASIL . ',' . Payment::STATUS_GAGAL,
        ]);

        return DB::transaction(function () use ($request, $payment) {
            $newStatus = $request->status;

            // ---------- Update Payment ----------
            if ($newStatus === Payment::STATUS_BERHASIL) {
                $payment->markAsSuccess();
            } else {
                $payment->update([
                    'status'  => Payment::STATUS_GAGAL,
                    'paid_at' => null,
                ]);
            }

            $order = $payment->order;

            if ($order) {
                // ACC pembayaran utama → order siap cari designer
                if ($payment->isSuccess() && $payment->isOrderPayment() && $order->isPending()) {
                    $order->update([
                        'status'      => Order::STATUS_WAITING_DESIGNER,
                        'assigned_at' => $order->assigned_at ?? now(),
                    ]);
                }

                // TOLAK pembayaran utama → order langsung cancelled
                if (
                    $newStatus === Payment::STATUS_GAGAL
                    && $payment->isOrderPayment()
                    && ! in_array($order->status, [
                        Order::STATUS_CANCELLED,
                        Order::STATUS_COMPLETED,
                        Order::STATUS_REFUNDED,
                    ], true)
                ) {
                    $order->update([
                        'status'                 => Order::STATUS_CANCELLED,
                        'cancelled_at'           => now(),
                        'cannot_continue_reason' => 'Pembayaran ditolak oleh admin.',
                        'cannot_continue_at'     => now(),
                    ]);
                }
            }

            return response()->json([
                'message' => "Status pembayaran berhasil diperbarui menjadi {$newStatus}.",
                'data'    => $payment->fresh(),
            ]);
        });
    }
    */

    /**
     * Menampilkan riwayat pembayaran berdasarkan order.
     */
    public function showByOrder(Order $order)
    {
        $payments = $order->payments()->latest()->get()->map(function ($payment) {
            if ($payment->proof_url) {
                $payment->proof_url = $this->r2Storage->temporaryUrlPrivate($payment->proof_url);
            }
            return $payment;
        });

        return view('customer.pemesanan.pembayaran', compact('order'));
    }

    /**
     * Menampilkan halaman status menunggu verifikasi pembayaran.
     */
    public function success(Order $order)
    {
        if ($order->customer_id !== Auth::id()) {
            abort(403);
        }

        if (!$order->hasUploadedPayment()) {
            return redirect()->route('customer.pemesanan.pembayaran', $order->id);
        }

        $payment = $order->payments()->latest()->first();

        return view('customer.pemesanan.sukses', compact('order', 'payment'));
    }
}