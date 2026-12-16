<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderReference;
use App\Models\Payment;
use App\Models\Review;
use App\Models\SidebarMenuRead;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SidebarBadgeService
{
    public const ROUTE_MENU_MAP = [
        // Admin
        'admin.akun.designer'        => 'admin.akun.designer',
        'admin.akun.admin'           => 'admin.akun.admin',
        'admin.akun.customer'        => 'admin.akun.customer',
        'admin.manajemen-file.index' => 'admin.manajemen-file',
        'admin.galeri.index'         => 'admin.galeri',
        'admin.galeri.kandidat'      => 'admin.galeri',
        'admin.monitoring'           => 'admin.monitoring',
        'admin.laporan'              => 'admin.laporan',
        'admin.log.index'            => 'admin.log',
        'admin.keranjang-arsip.index'=> 'admin.keranjang-arsip',

        // Designer
        'designer.job-pool'          => 'designer.job-pool',
        'designer.job-pool.show'     => 'designer.job-pool',
        'designer.pekerjaan.index'   => 'designer.pekerjaan',
        'designer.pekerjaan.show'    => 'designer.pekerjaan',
        'designer.riwayat'           => 'designer.riwayat',
        'designer.riwayat.show'      => 'designer.riwayat',
    ];

    private const ACTIVE_DESIGNER_STATUSES = [
        Order::STATUS_IN_PROGRESS,
        Order::STATUS_DELIVERABLE_SENT,
        Order::STATUS_REVISION_NEEDED,
        Order::STATUS_WAITING_CUSTOMER_DECISION,
    ];

    public function markSeen(User $user, string $menuKey): void
    {
        SidebarMenuRead::updateOrCreate(
            [
                'user_id'  => $user->id,
                'menu_key' => $menuKey,
            ],
            [
                'last_seen_at' => now(),
            ]
        );
    }

    /**
     * @return array<string, int>
     */
    public function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $reads = SidebarMenuRead::where('user_id', $user->id)
            ->get()
            ->keyBy('menu_key');

        if ($user->isAdmin()) {
            return $this->forAdmin($user, $reads);
        }

        if ($user->isDesigner()) {
            return $this->forDesigner($user, $reads);
        }

        return [];
    }

    /**
     * @param Collection<string, SidebarMenuRead> $reads
     * @return array<string, int>
     */
    private function forAdmin(User $user, Collection $reads): array
    {
        $akunDesigner = $this->countNewUsers(User::ROLE_DESIGNER, $user->id, $this->sinceFor($reads, 'admin.akun.designer'));
        $akunAdmin    = $this->countNewUsers(User::ROLE_ADMIN, $user->id, $this->sinceFor($reads, 'admin.akun.admin'));
        $akunCustomer = $this->countNewUsers(User::ROLE_CUSTOMER, $user->id, $this->sinceFor($reads, 'admin.akun.customer'));

        $fileSince = $this->sinceFor($reads, 'admin.manajemen-file') ?? now()->subDays(7);
        $filesCount = OrderReference::where('type', OrderReference::TYPE_FILE)
            ->where('created_at', '>', $fileSince)
            ->count()
            + MessageAttachment::whereHas('message', fn ($m) => $m->whereIn('type', [Message::TYPE_FILE, Message::TYPE_DELIVERABLE]))
                ->where('created_at', '>', $fileSince)
                ->count();

        $galeriSince = $this->sinceFor($reads, 'admin.galeri');
        $galeriCount = MessageAttachment::galleryCandidate()
            ->when($galeriSince, fn ($q) => $q->where('created_at', '>', $galeriSince))
            ->count();

        $monitoringSince = $this->sinceFor($reads, 'admin.monitoring');
        $monitoringCount = $monitoringSince
            ? Order::where(function ($q) use ($monitoringSince) {
                $q->where('updated_at', '>', $monitoringSince)
                  ->orWhereHas('payments', fn ($p) => $p->where('updated_at', '>', $monitoringSince))
                  ->orWhereHas('refund', fn ($r) => $r->where('updated_at', '>', $monitoringSince));
            })->count()
            : Order::whereIn('status', [
                Order::STATUS_PENDING,
                Order::STATUS_WAITING_DESIGNER,
                Order::STATUS_WAITING_CUSTOMER_DECISION,
                Order::STATUS_REFUND_REQUESTED,
            ])->orWhereHas('payments', fn ($p) => $p->where('status', Payment::STATUS_PENDING))
              ->count();

        $laporanSince = $this->sinceFor($reads, 'admin.laporan') ?? now()->subDays(7);
        $laporanCount = Payment::where('status', Payment::STATUS_BERHASIL)
            ->where('paid_at', '>', $laporanSince)
            ->count();

        $logSince = $this->sinceFor($reads, 'admin.log') ?? now()->subDay();
        $logCount = ActivityLog::where('created_at', '>', $logSince)->count()
            + OrderLog::where('created_at', '>', $logSince)->count();

        $arsipSince = $this->sinceFor($reads, 'admin.keranjang-arsip');
        $arsipCount = collect(config('keranjang-arsip.tabs', []))
            ->sum(fn (array $cfg) => $cfg['model']::onlyTrashed()
                ->when($arsipSince, fn ($q) => $q->where('deleted_at', '>', $arsipSince))
                ->count());

        return [
            'admin.akun'            => $akunDesigner + $akunAdmin + $akunCustomer,
            'admin.akun.designer'   => $akunDesigner,
            'admin.akun.admin'      => $akunAdmin,
            'admin.akun.customer'   => $akunCustomer,
            'admin.manajemen-file'  => $filesCount,
            'admin.galeri'          => $galeriCount,
            'admin.monitoring'      => $monitoringCount,
            'admin.laporan'         => $laporanCount,
            'admin.log'             => $logCount,
            'admin.keranjang-arsip' => $arsipCount,
        ];
    }

    /**
     * @param Collection<string, SidebarMenuRead> $reads
     * @return array<string, int>
     */
    private function forDesigner(User $user, Collection $reads): array
    {
        $jobPoolSince = $this->sinceFor($reads, 'designer.job-pool');
        $jobPoolCount = Order::inJobPool()
            ->when($jobPoolSince, fn ($q) => $q->where('updated_at', '>', $jobPoolSince))
            ->count();

        $pekerjaanSince = $this->sinceFor($reads, 'designer.pekerjaan');
        $activeOrdersCount = Order::where('designer_id', $user->id)
            ->whereIn('status', self::ACTIVE_DESIGNER_STATUSES)
            ->where('updated_at', '>', $pekerjaanSince ?? now()->subDays(7))
            ->count();

        $unreadChatCount = Message::where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($c) => $c->where('designer_id', $user->id))
            ->when($pekerjaanSince, fn ($q) => $q->where('created_at', '>', $pekerjaanSince))
            ->count();

        $riwayatSince = $this->sinceFor($reads, 'designer.riwayat') ?? now()->subDays(7);
        $riwayatCount = Order::where('designer_id', $user->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->where('completed_at', '>', $riwayatSince)
            ->count()
            + Review::where('designer_id', $user->id)
                ->where('created_at', '>', $riwayatSince)
                ->count();

        return [
            'designer.job-pool'  => $jobPoolCount,
            'designer.pekerjaan' => $activeOrdersCount + $unreadChatCount,
            'designer.riwayat'   => $riwayatCount,
        ];
    }

    private function countNewUsers(string $role, string $excludeUserId, ?Carbon $since): int
    {
        return User::where('role', $role)
            ->where('id', '!=', $excludeUserId)
            ->when($since, fn ($q) => $q->where('created_at', '>', $since))
            ->count();
    }

    /**
     * @param Collection<string, SidebarMenuRead> $reads
     */
    private function sinceFor(Collection $reads, string $key): ?Carbon
    {
        return $reads->get($key)?->last_seen_at;
    }
}
