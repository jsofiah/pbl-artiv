<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\OrderReference;
use App\Services\R2StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ManajemenFileController extends Controller
{
    protected R2StorageService $r2Service;

    public function __construct(R2StorageService $r2Service)
    {
        $this->r2Service = $r2Service;
    }

    public function index(Request $request)
{
    $tab    = $request->input('tab', 'deliverables');
    $search = $request->input('q');
    $sort   = $request->input('sort', 'terbaru');

    if ($tab === 'references') {
        $query = OrderReference::with(['order.customer'])
            ->where('type', OrderReference::TYPE_FILE);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'ilike', "%{$search}%")
                    ->orWhereHas('order', fn($oq) => $oq->where('order_code', 'ilike', "%{$search}%"));
            });
        }

        $files = $query->{$sort === 'terlama' ? 'oldest' : 'latest'}()
            ->paginate(15)->withQueryString();

    } elseif ($tab === 'attachment') {
        // BARU: chat file share (bukan deliverable, bukan system)
        $query = MessageAttachment::whereHas('message', function ($m) {
            $m->where('type', Message::TYPE_FILE);
        })->with([
            'message.sender',
            'message.conversation.order.customer',
            'message.conversation.order.designer',
            'message.conversation.order.product',
        ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'ilike', "%{$search}%")
                    ->orWhereHas('message.conversation.order', fn($oq) => $oq->where('order_code', 'ilike', "%{$search}%"));
            });
        }

        $files = $query->{$sort === 'terlama' ? 'oldest' : 'latest'}()
            ->paginate(15)->withQueryString();

    } else {
        // deliverables — existing (tidak berubah)
        $query = MessageAttachment::whereHas('message', function ($m) {
            $m->where('type', Message::TYPE_DELIVERABLE);
        })->with([
            'message.deliverable.order.designer',
            'message.deliverable.order.product',
            'message.conversation.order.designer',
            'message.conversation.order.product',
        ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'ilike', "%{$search}%")
                    ->orWhereHas('message.conversation.order', fn($oq) => $oq->where('order_code', 'ilike', "%{$search}%"));
            });
        }

        $files = $query->{$sort === 'terlama' ? 'oldest' : 'latest'}()
            ->paginate(15)->withQueryString();
    }

    // Hitung total per tab
    $counts = [
        'deliverables' => MessageAttachment::whereHas('message', fn($m) => $m->where('type', Message::TYPE_DELIVERABLE))->count(),
        'references'   => OrderReference::where('type', OrderReference::TYPE_FILE)->count(),
        'attachment'   => MessageAttachment::whereHas('message', fn($m) => $m->where('type', Message::TYPE_FILE))->count(),
    ];

    // Attachment yang akan dihapus "Hapus Semua" — scope aman: hanya order selesai/cancel/refund
    $deletableAttachments = MessageAttachment::whereHas('message', function ($m) {
        $m->where('type', Message::TYPE_FILE)
          ->whereHas('conversation.order', function ($oq) {
              $oq->whereIn('status', [
                  \App\Models\Order::STATUS_COMPLETED,
                  \App\Models\Order::STATUS_CANCELLED,
                  \App\Models\Order::STATUS_REFUNDED,
              ]);
          });
    })->count();

    if ($request->ajax()) {
        return view('admin.manajemen-file-table', compact('files', 'tab'))->render();
    }

    return view('admin.manajemen-file', compact('files', 'tab', 'search', 'sort', 'counts', 'deletableAttachments'));
}

    public function preview(Request $request, string $type, string $id)
    {
        $file = $type === 'references'
            ? OrderReference::findOrFail($id)
            : MessageAttachment::findOrFail($id);

        $cleanPath = ltrim($file->file_url ?? '', '/');
        if (preg_match('#^https?://[^/]+/(.+)$#', $cleanPath, $m)) {
            $cleanPath = $m[1];
        }

        if (!$cleanPath || !$this->r2Service->existsPrivate($cleanPath)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'File tidak ditemukan di Cloudflare R2 storage.'], 404);
            }
            return back()->with('error', 'File tidak ditemukan di Cloudflare R2 storage.');
        }

        $url = $this->r2Service->temporaryUrlPrivate($cleanPath, 15);

        // Jika dipanggil via Fetch/AJAX (Alpine.js)
        if ($request->expectsJson()) {
            return response()->json([
                'url'       => $url,
                'file_name' => $file->file_name ?? 'Preview File',
                'mime_type' => $file->mime_type ?? '',
            ]);
        }

        return redirect()->away($url);
    }

    public function download(string $type, string $id)
    {
        $file = $type === 'references'
            ? OrderReference::findOrFail($id)
            : MessageAttachment::findOrFail($id);

        $cleanPath = ltrim($file->file_url ?? $file->file_path ?? '', '/');
        if (preg_match('#^https?://[^/]+/(.+)$#', $cleanPath, $m)) {
            $cleanPath = $m[1];
        }

        if (!$cleanPath || !$this->r2Service->existsPrivate($cleanPath)) {
            return back()->with('error', 'File tidak ditemukan di Cloudflare R2 storage.');
        }

        $fileName = $file->file_name ?? 'download-file';

        return response()->streamDownload(function () use ($cleanPath) {
            $stream = Storage::disk('r2')->readStream($cleanPath);
            if ($stream) {
                fpassthru($stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, $fileName);
    }

       public function destroy(string $type, string $id)
    {
        $file = $type === 'references'
            ? OrderReference::findOrFail($id)
            : MessageAttachment::findOrFail($id);

        $namaFile = $file->file_name;
        $jenis    = $type === 'references' ? 'referensi customer' : 'hasil desain';

        $cleanPath = ltrim($file->file_url ?? '', '/');
        if (preg_match('#^https?://[^/]+/(.+)$#', $cleanPath, $m)) {
            $cleanPath = $m[1];
        }

        if ($cleanPath && $this->r2Service->existsPrivate($cleanPath)) {
            $this->r2Service->deletePrivate($cleanPath);
        }

        $file->delete();

        ActivityLog::record(
            'delete_file',
            "Menghapus file {$jenis}: \"{$namaFile}\"",
            $type === 'references' ? 'order_reference' : 'message_attachment',
            $id
        );

        return back()->with('success', 'File berhasil dihapus dari sistem.');
    }

    public function destroyAllAttachments(Request $request)
{
    $query = MessageAttachment::whereHas('message', function ($m) {
        $m->where('type', Message::TYPE_FILE)
          ->whereHas('conversation.order', function ($oq) {
              $oq->whereIn('status', [
                  \App\Models\Order::STATUS_COMPLETED,
                  \App\Models\Order::STATUS_CANCELLED,
                  \App\Models\Order::STATUS_REFUNDED,
              ]);
          });
    });

    $count = $query->count();

    if ($count === 0) {
        return back()->with('info', 'Tidak ada attachment chat dari order selesai/cancel.');
    }

    $deleted = 0;
    $failed  = 0;

    DB::beginTransaction();
    try {
        $attachments = $query->get();

        foreach ($attachments as $att) {
            $cleanPath = ltrim($att->file_url ?? '', '/');
            if (preg_match('#^https?://[^/]+/(.+)$#', $cleanPath, $m)) {
                $cleanPath = $m[1];
            }

            if ($cleanPath) {
                try {
                    if ($this->r2Service->existsPrivate($cleanPath)) {
                        $this->r2Service->deletePrivate($cleanPath);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Gagal hapus R2 attachment {$att->id}: {$e->getMessage()}");
                }
            }

            $att->delete();
            $deleted++;
        }

        DB::commit();

        ActivityLog::record(
            'delete_all_attachments',
            "Admin menghapus {$deleted} attachment chat dari order selesai/cancel",
            'message_attachment',
            null
        );

        return back()->with('success', "{$deleted} attachment berhasil dihapus.");
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error("Gagal hapus semua attachment: {$e->getMessage()}");
        return back()->with('error', "Gagal menghapus: {$e->getMessage()}");
    }
}
}