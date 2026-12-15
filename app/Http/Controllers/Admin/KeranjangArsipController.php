<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KeranjangArsipController extends Controller
{
    private const PER_HALAMAN = 15;

    public function index(Request $request): View
    {
        $tabs = config('keranjang-arsip.tabs', []);
        abort_if(empty($tabs), 404);

        $defaultTab = array_key_first($tabs);
        $tab = (string) $request->query('tab', $defaultTab);
        [$tabConfig] = $this->resolveTab($tabs, $tab);

        $search = trim((string) $request->query('q', ''));

        $counts = [];
        foreach ($tabs as $key => $cfg) {
            $modelClass = $cfg['model'];
            $counts[$key] = $modelClass::onlyTrashed()->count();
        }
        $totalArchived = array_sum($counts);

        $modelClass = $tabConfig['model'];
        $query      = $modelClass::onlyTrashed();

        if ($tab === 'tier') {
            $query->with(['product' => fn ($q) => $q->withTrashed()]);
        } elseif ($tab === 'galeri') {
            $query->with(['product', 'order']);
        }

        if ($search !== '') {
            $searchCols = $tabConfig['search_columns'] ?? [$tabConfig['name_column']];
            $query->where(function ($sub) use ($searchCols, $search) {
                foreach ($searchCols as $i => $col) {
                    $method = $i === 0 ? 'where' : 'orWhere';
                    $sub->{$method}($col, 'ilike', "%{$search}%");
                }
            });
        }

        $items = $query->orderByDesc('deleted_at')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        if ($tab === 'galeri') {
            $items->through(function ($item) {
                $item->display_url = $this->resolveGalleryUrl($item->image_url);
                return $item;
            });
        }

        return view('admin.keranjang-arsip.index', compact(
            'tabs',
            'tab',
            'tabConfig',
            'counts',
            'totalArchived',
            'items',
            'search'
        ));
    }

    public function pulihkan(string $tab, string $id): RedirectResponse
    {
        $tabs = config('keranjang-arsip.tabs', []);
        [$tabConfig] = $this->resolveTab($tabs, $tab);
        $item = $this->findArchivedItem($tabConfig, $id);

        if ($tab === 'akun' && $this->isSelfDeletedAccount($item)) {
            return back()->with('error', 'Akun hasil hapus mandiri sudah dianonimkan dan tidak dapat dipulihkan.');
        }

        if ($tab === 'tier' && Product::onlyTrashed()->where('id', $item->product_id)->exists()) {
            return back()->with('error', 'Tidak dapat memulihkan tier karena produknya masih diarsipkan. Silakan pulihkan produknya terlebih dahulu.');
        }

        $namaItem = (string) ($item->{$tabConfig['name_column']} ?? $id);
        $item->restore();

        ActivityLog::record(
            'restore_' . $tabConfig['target_type'],
            "Memulihkan {$tabConfig['label']} \"{$namaItem}\" dari Keranjang Arsip",
            $tabConfig['target_type'],
            $item->id
        );

        return redirect()
            ->route('admin.keranjang-arsip.index', ['tab' => $tab])
            ->with('success', "{$tabConfig['label']} \"{$namaItem}\" berhasil dipulihkan.");
    }

    public function hapusPermanen(string $tab, string $id): RedirectResponse
    {
        $tabs = config('keranjang-arsip.tabs', []);
        [$tabConfig] = $this->resolveTab($tabs, $tab);
        $item = $this->findArchivedItem($tabConfig, $id);

        if ($blockingMessage = $this->blockingForceDeleteMessage($tab, $item)) {
            return back()->with('error', $blockingMessage);
        }

        $namaItem = (string) ($item->{$tabConfig['name_column']} ?? $id);
        $itemId   = (string) $item->id;

        try {
            $item->forceDelete();
        } catch (QueryException $e) {
            return back()->with('error', "{$tabConfig['label']} \"{$namaItem}\" tidak dapat dihapus permanen karena masih terikat data lain di sistem.");
        }

        ActivityLog::record(
            'force_delete_' . $tabConfig['target_type'],
            "Menghapus permanen {$tabConfig['label']} \"{$namaItem}\" dari Keranjang Arsip",
            $tabConfig['target_type'],
            $itemId
        );

        return redirect()
            ->route('admin.keranjang-arsip.index', ['tab' => $tab])
            ->with('success', "{$tabConfig['label']} \"{$namaItem}\" berhasil dihapus permanen.");
    }

    /**
     * @return array{0: array<string, mixed>}
     */
    private function resolveTab(array $tabs, string $tab): array
    {
        // Hanya terima key yang ada di registry (whitelist)
        abort_unless(array_key_exists($tab, $tabs), 404);

        return [$tabs[$tab]];
    }

    private function findArchivedItem(array $tabConfig, string $id): Model
    {
        abort_unless(Str::isUuid($id), 404);

        $modelClass = $tabConfig['model'];

        return $modelClass::onlyTrashed()->findOrFail($id);
    }

    private function isSelfDeletedAccount(Model $item): bool
    {
        return $item instanceof User
            && $item->full_name === 'User Dihapus'
            && str_starts_with((string) $item->email, 'deleted-')
            && str_ends_with((string) $item->email, '@deleted.local');
    }

    private function blockingForceDeleteMessage(string $tab, Model $item): ?string
    {
        return match ($tab) {
            'akun' => ($item->customerOrders()->exists()
                || $item->designerOrders()->exists()
                || $item->orderSplits()->exists()
                || $item->refundsAsCustomer()->exists())
                ? 'Akun tidak dapat dihapus permanen karena masih memiliki riwayat pesanan atau transaksi terkait.'
                : null,

            'katalog' => ($item->orders()->exists()
                || $item->tiers()->withTrashed()->whereHas('orders')->exists())
                ? 'Katalog tidak dapat dihapus permanen karena masih digunakan pada riwayat pesanan.'
                : null,

            'tier' => $item->orders()->exists()
                ? 'Tier tidak dapat dihapus permanen karena masih digunakan pada riwayat pesanan.'
                : null,

            'harga-express' => $item->orders()->exists()
                ? 'Harga Express tidak dapat dihapus permanen karena masih digunakan pada riwayat pesanan.'
                : null,

            default => null,
        };
    }

    private function resolveGalleryUrl(?string $path, int $minutes = 30): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $path = ltrim($path, '/');
        if (preg_match('#^https?://[^/]+/(.+)$#', $path, $m)) {
            $path = $m[1];
        }

        try {
            return Storage::disk('r2')->temporaryUrl($path, now()->addMinutes($minutes));
        } catch (\Throwable $e) {
            return null;
        }
    }
}
