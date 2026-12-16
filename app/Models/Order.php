<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Order extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'orders';

    protected $fillable = [
        'order_code',
        'customer_id',
        'designer_id',
        'product_id',
        'product_tier_id',
        'unit_price',
        'quantity',
        'deadline',
        'assigned_at',
        'is_express',
        'express_fee_id',
        'express_fee',
        'brief_note',
        'total_price',
        'status',
        'revision_count',
        'paid_revision_quota',
        'is_late',
        'late_at',
        'cannot_continue_reason',
        'cannot_continue_at',
        'customer_decision',
        'customer_decision_at',
        'is_urgent',
        'original_deadline',
        'reassign_count',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'unit_price'           => 'decimal:2',
            'express_fee'          => 'decimal:2',
            'total_price'          => 'decimal:2',
            'is_express'           => 'boolean',
            'is_late'              => 'boolean',
            'is_urgent'            => 'boolean',
            'deadline'             => 'datetime',
            'assigned_at'          => 'datetime',
            'late_at'              => 'datetime',
            'cannot_continue_at'   => 'datetime',
            'customer_decision_at' => 'datetime',
            'original_deadline'    => 'datetime',
            'completed_at'         => 'datetime',
            'cancelled_at'         => 'datetime',
            'paid_revision_quota'  => 'integer',
        ];
    }

    // ==================== Konstanta Status ====================

    public const STATUS_PENDING                   = 'pending';
    public const STATUS_WAITING_DESIGNER          = 'waiting_designer';
    public const STATUS_IN_PROGRESS               = 'in_progress';
    public const STATUS_REVISION_NEEDED           = 'revision_needed';
    public const STATUS_DELIVERABLE_SENT          = 'deliverable_sent';
    public const STATUS_WAITING_CUSTOMER_DECISION = 'waiting_customer_decision';
    public const STATUS_REFUND_REQUESTED          = 'refund_requested';
    public const STATUS_REFUNDED                  = 'refunded';
    public const STATUS_COMPLETED                 = 'completed';
    public const STATUS_CANCELLED                 = 'cancelled';

    public const AKTIF = [
        self::STATUS_PENDING,
        self::STATUS_WAITING_DESIGNER,
        self::STATUS_IN_PROGRESS,
        self::STATUS_REVISION_NEEDED,
        self::STATUS_DELIVERABLE_SENT,
        self::STATUS_WAITING_CUSTOMER_DECISION,
        self::STATUS_REFUND_REQUESTED,
    ];

    public const RIWAYAT = [
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING                   => 'Menunggu Pembayaran / Verifikasi',
        self::STATUS_WAITING_DESIGNER          => 'Mencari Kreator',
        self::STATUS_IN_PROGRESS               => 'Sedang Dikerjakan',
        self::STATUS_REVISION_NEEDED           => 'Revisi Diperlukan',
        self::STATUS_DELIVERABLE_SENT          => 'Hasil Dikirim',
        self::STATUS_WAITING_CUSTOMER_DECISION => 'Menunggu Keputusan Anda',
        self::STATUS_REFUND_REQUESTED          => 'Pengajuan Refund',
        self::STATUS_REFUNDED                  => 'Dana Dikembalikan',
        self::STATUS_COMPLETED                 => 'Selesai',
        self::STATUS_CANCELLED                 => 'Dibatalkan',
    ];

    public const STAGES = [
        self::STATUS_PENDING                   => ['step' => 0, 'label' => 'Menunggu Pembayaran',     'percent' => 0],
        self::STATUS_WAITING_DESIGNER          => ['step' => 1, 'label' => 'Mencari Kreator',         'percent' => 15],
        self::STATUS_IN_PROGRESS               => ['step' => 2, 'label' => 'Eksplorasi Konsep',       'percent' => 65],
        self::STATUS_REVISION_NEEDED           => ['step' => 2, 'label' => 'Revisi',                  'percent' => 70],
        self::STATUS_DELIVERABLE_SENT          => ['step' => 3, 'label' => 'Menunggu Review',         'percent' => 90],
        self::STATUS_WAITING_CUSTOMER_DECISION => ['step' => 0, 'label' => 'Menunggu Keputusan Anda', 'percent' => 0],
        self::STATUS_REFUND_REQUESTED          => ['step' => 0, 'label' => 'Pengajuan Refund',        'percent' => 0],
        self::STATUS_COMPLETED                 => ['step' => 3, 'label' => 'Selesai',                 'percent' => 100],
        self::STATUS_REFUNDED                  => ['step' => 0, 'label' => 'Dana Dikembalikan',       'percent' => 0],
        self::STATUS_CANCELLED                 => ['step' => 0, 'label' => 'Dibatalkan',              'percent' => 0],
    ];

    public const STEP_LABELS = [
        1 => 'Verifikasi & Kreator',
        2 => 'Eksplorasi Konsep',
        3 => 'Finishing',
    ];

    public const DECISION_REFUND   = 'refund';
    public const DECISION_CONTINUE = 'continue';

    public const FREE_REVISION_LIMIT    = 3;
    public const REASSIGN_DEADLINE_DAYS = 3;

    // ==================== Relations ====================

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id')->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function productTier(): BelongsTo
    {
        return $this->belongsTo(ProductTier::class)->withTrashed();
    }

    public function expressFee(): BelongsTo
    {
        return $this->belongsTo(ExpressFee::class)->withTrashed();
    }

    public function references(): HasMany
    {
        return $this->hasMany(OrderReference::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(OrderRefund::class);
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class);
    }

    public function split(): HasOne
    {
        return $this->hasOne(OrderSplit::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    // ==================== Accessors & Scopes ====================

    protected function progress(): Attribute
    {
        return Attribute::get(function () {
            if ($this->hasRejectedPayment()) {
                return ['step' => 0, 'label' => 'Pembayaran Ditolak', 'percent' => 0, 'total' => 3];
            }

            if ($this->isPending()) {
                if ($this->hasUploadedPayment()) {
                    return ['step' => 1, 'label' => 'Menunggu Verifikasi', 'percent' => 10, 'total' => 3];
                }

                return ['step' => 0, 'label' => 'Menunggu Pembayaran', 'percent' => 0, 'total' => 3];
            }

            return (self::STAGES[$this->status] ?? self::STAGES[self::STATUS_PENDING]) + ['total' => 3];
        });
    }

    protected function displayStatusLabel(): Attribute
{
    return Attribute::get(function () {
        if ($this->status === self::STATUS_PENDING) {
            $hasPending = array_key_exists('has_pending_payment', $this->attributes)
                ? (bool) $this->attributes['has_pending_payment']
                : $this->payments()->where('status', Payment::STATUS_PENDING)->exists();

            if ($hasPending) {
                return 'Menunggu Verifikasi';
            }

            if ($this->hasRejectedPayment()) {
                return 'Pembayaran Ditolak';
            }

            return 'Menunggu Pembayaran';
        }

        return self::STATUS_LABELS[$this->status] ?? $this->status;
    });
}

    public function scopeUrgent($query)
    {
        return $query->where('is_urgent', true);
    }

    public function scopeInJobPool($query)
    {
        return $query->whereNull('designer_id')
            ->where('status', self::STATUS_WAITING_DESIGNER);
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->whereIn('status', self::AKTIF);
    }

    public function scopeRiwayat(Builder $q): Builder
    {
        return $q->whereIn('status', self::RIWAYAT);
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['q'] ?? null, function ($q, $term) {
                $q->where(function ($q) use ($term) {
                    $q->where('order_code', 'ilike', "%{$term}%")
                      ->orWhereHas('product', fn ($p) => $p->where('name', 'ilike', "%{$term}%"))
                      ->orWhereHas('designer', fn ($d) => $d->where('full_name', 'ilike', "%{$term}%"));
                });
            })
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['kategori'] ?? null, function ($q, $k) {
                $keywords = Product::CATEGORY_KEYWORDS[$k] ?? [$k];
                $q->whereHas('product', function ($p) use ($keywords) {
                    $p->where(function ($sub) use ($keywords) {
                        foreach ($keywords as $kw) {
                            $sub->orWhere('name', 'ilike', "%{$kw}%");
                        }
                    });
                });
            });
    }

    public function scopeUrutkan(Builder $q, string $by): Builder
    {
        return match ($by) {
            'terbaru' => $q->latest(),
            'terlama' => $q->oldest(),
            default   => $q->orderByRaw('deadline asc nulls last'),
        };
    }

    // ==================== Scopes Pembayaran ====================

    /**
     * Scope untuk mengambil order yang belum lunas (belum ada pembayaran berhasil)
     */
    public function scopeBelumDibayar(Builder $query): Builder
    {
        return $query->whereNotIn('status', [self::STATUS_CANCELLED, self::STATUS_REFUNDED])
            ->where(function ($q) {
                $q->doesntHave('payments')
                  ->orWhereDoesntHave('payments', function ($pq) {
                      $pq->where('status', Payment::STATUS_BERHASIL);
                  });
            });
    }

    /**
     * Order belum dibayar yang UMURNYA LEBIH DARI 24 JAM
     */
    public function scopeKedaluwarsaPembayaran(Builder $query): Builder
    {
        return $query->belumDibayar()
            ->where('created_at', '<=', now()->subHours(24))
            // Order yang buktinya baru ditolak masih punya 24 jam baru untuk unggah ulang
            ->whereDoesntHave('payments', fn ($pq) => $pq
                ->where('type', Payment::TYPE_ORDER)
                ->where('status', Payment::STATUS_GAGAL)
                ->where('updated_at', '>', now()->subHours(24)));
    }

    /**
     * Order belum dibayar yang MASIH AKTIF (< 24 Jam)
     */
    public function scopeMenungguPembayaran(Builder $query): Builder
    {
        return $query->belumDibayar()->where(function ($q) {
            $q->where('created_at', '>', now()->subHours(24))
              ->orWhereHas('payments', fn ($pq) => $pq
                  ->where('type', Payment::TYPE_ORDER)
                  ->where('status', Payment::STATUS_GAGAL)
                  ->where('updated_at', '>', now()->subHours(24)));
        });
    }

    // ==================== Status Helpers ====================

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isWaitingDesigner(): bool
    {
        return $this->status === self::STATUS_WAITING_DESIGNER;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isWaitingCustomerDecision(): bool
    {
        return $this->status === self::STATUS_WAITING_CUSTOMER_DECISION;
    }

    public function isRefundRequested(): bool
    {
        return $this->status === self::STATUS_REFUND_REQUESTED;
    }

    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isUrgent(): bool
    {
        return (bool) $this->is_urgent;
    }

    // ==================== Business Logic ====================

    public function canRequestFreeRevision(): bool
    {
        return $this->revision_count < self::FREE_REVISION_LIMIT;
    }
    
    public function canRequestPaidRevision(): bool
    {
        return !$this->canRequestFreeRevision() && $this->paid_revision_quota > 0;
    }

    public function needsPaidRevisionPayment(): bool
    {
        return !$this->canRequestFreeRevision() && $this->paid_revision_quota <= 0;
    }

    public function canRequestRevision(): bool
    {
        return $this->canRequestFreeRevision() || $this->canRequestPaidRevision();
    }

    public function freeRevisionRemaining(): int
    {
        return max(0, self::FREE_REVISION_LIMIT - $this->revision_count);
    }


    public function needsPaidRevision(): bool
    {
        return $this->revision_count >= self::FREE_REVISION_LIMIT;
    }

    public function isDeadlineMissed(): bool
    {
        return $this->deadline
            && $this->deadline->isPast()
            && !in_array($this->status, [
                self::STATUS_COMPLETED,
                self::STATUS_CANCELLED,
                self::STATUS_REFUNDED,
            ]);
    }

    public function hasBeenReassigned(): bool
    {
        return $this->reassign_count > 0;
    }
    
    // ==================== Helper untuk cek order udah ada di payment atau blm ====================
    /**
     * Apakah order ini sudah punya pembayaran yang "hidup"
     * (menunggu verifikasi admin atau sudah berhasil)?
     *
     * Pembayaran yang DITOLAK sengaja tidak dihitung, supaya customer
     * bisa membuka halaman pembayaran lagi dan mengunggah bukti baru.
     */
    public function hasUploadedPayment(): bool
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments
                ->where('type', Payment::TYPE_ORDER)
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_BERHASIL])
                ->isNotEmpty();
        }

        return $this->payments()
            ->where('type', Payment::TYPE_ORDER)
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_BERHASIL])
            ->exists();
    }

    /**
     * Pembayaran order (bukan biaya revisi) yang paling baru.
     * Memakai relasi yang sudah di-eager-load kalau ada, supaya tidak N+1 di daftar pesanan.
     */
    public function latestOrderPayment(): ?Payment
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->where('type', Payment::TYPE_ORDER)->get();

        return $payments
            ->where('type', Payment::TYPE_ORDER)
            ->sortByDesc('created_at')
            ->first();
    }

    /**
     * Order masih 'pending' dan bukti pembayaran terakhirnya ditolak admin.
     * Status order di database tetap 'pending'; ini hanya penanda untuk tampilan & alur unggah ulang.
     */
    public function hasRejectedPayment(): bool
    {
        return $this->isPending()
            && $this->latestOrderPayment()?->status === Payment::STATUS_GAGAL;
    }

    /**
     * Batas akhir pembayaran. Normalnya 24 jam sejak order dibuat;
     * kalau bukti ditolak, customer dapat 24 jam baru sejak waktu penolakan.
     */
    public function paymentDeadline(): \Carbon\Carbon
    {
        $start = $this->hasRejectedPayment()
            ? ($this->latestOrderPayment()->updated_at ?? $this->created_at)
            : $this->created_at;

        return $start->copy()->addDay();
    }

    /**
     * Label status untuk ditampilkan ke customer.
     */
    public function statusLabel(): string
    {
        if ($this->hasRejectedPayment()) {
            return 'Pembayaran Ditolak';
        }

        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    // ==================== Chat ====================

    public function isChatOpen(): bool
    {
        if (! $this->designer_id) {
            return false;
        }

        if ($this->conversation && $this->conversation->status === 'closed') {
            return false;
        }

        if (!in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
            self::STATUS_REFUNDED,
        ])) {
            return true;
        }

        if (in_array($this->status, [
            self::STATUS_CANCELLED,
            self::STATUS_REFUNDED,
        ])) {
            return false;
        }

        if ($this->status === self::STATUS_COMPLETED && $this->completed_at) {
            $graceHours = (int) config('order.chat_grace_hours', 24);
            return $this->completed_at->copy()->addHours($graceHours)->isFuture();
        }

        return true;
    }

    public function chatClosesAt(): ?\Carbon\Carbon
    {
        if ($this->status === self::STATUS_COMPLETED && $this->completed_at) {
            $graceHours = (int) config('order.chat_grace_hours', 24);
            return $this->completed_at->copy()->addHours($graceHours);
        }

        return null;
    }

    public function hasReview(): bool
    {
        return $this->review()->exists();
    }

    public function canDesignerCancel(): bool
    {
        return in_array($this->status, [
            self::STATUS_IN_PROGRESS,
            self::STATUS_REVISION_NEEDED,
            self::STATUS_DELIVERABLE_SENT,
        ]);
    }

    public function canCustomerRefund(): bool
    {
        return in_array($this->status, [
            self::STATUS_WAITING_DESIGNER,
            self::STATUS_WAITING_CUSTOMER_DECISION,
        ]) && $this->reassign_count > 0;
    }

    public function canBeReviewed(): bool
    {
        return $this->isCompleted() && !$this->hasReview();
    }

    protected static function booted(): void
    {
        // Berjalan saat data order baru dibuat atau di-update
        static::saved(function () {
            Cache::forget('admin_dashboard_stats');
        });

        // Berjalan saat data order dihapus
        static::deleted(function () {
            Cache::forget('admin_dashboard_stats');
        });
    }

}