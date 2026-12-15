<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderRefund extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'order_refunds';

    protected $fillable = [
        'order_id',
        'customer_id',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'amount',
        'status',
        'proof_url',
        'proof_uploaded_at',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
            'proof_uploaded_at' => 'datetime',
        ];
    }

    // ==================== Konstanta ====================

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';

    // ==================== Relasi ====================

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed();
    }

    // ==================== Helper ====================

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function markAsCompleted(User $admin, ?string $proofUrl = null): void
    {
        $this->update([
            'status'            => self::STATUS_COMPLETED,
            'processed_by'      => $admin->id,
            'processed_at'      => now(),
            'proof_url'         => $proofUrl,
            'proof_uploaded_at' => $proofUrl ? now() : null,
        ]);
    }
}