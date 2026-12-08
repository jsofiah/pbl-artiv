<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Order;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasUuids, SoftDeletes;

    protected $table = 'users';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'google_id',
        'username',
        'email',
        'full_name',
        'phone',
        'avatar_url',
        'role',
        'password',
        'remember_token',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'      => 'hashed',
            'is_active'     => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    // ==================== Konstanta Role ====================

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_DESIGNER = 'designer';
    public const ROLE_ADMIN = 'admin';


    public function home(): string
    {
        return match ($this->role) {
            'designer' => route('designer.dashboard'),
            'admin'    => route('admin.dashboard'),
            default    => route('customer.beranda'),
        };
    }
    // ==================== Relasi ====================

    // Designer
    public function designerStats(): HasOne
    {
        return $this->hasOne(DesignerStat::class, 'designer_id');
    }

    // Order
    public function customerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function designerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'designer_id');
    }

    // Chat
    public function conversationsAsCustomer(): HasMany
    {
        return $this->hasMany(Conversation::class, 'customer_id');
    }

    public function conversationsAsDesigner(): HasMany
    {
        return $this->hasMany(Conversation::class, 'designer_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    // Review
    public function reviewsAsCustomer(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function reviewsAsDesigner(): HasMany
    {
        return $this->hasMany(Review::class, 'designer_id');
    }

    // Refund
    public function refundsAsCustomer(): HasMany
    {
        return $this->hasMany(OrderRefund::class, 'customer_id');
    }

    public function processedRefunds(): HasMany
    {
        return $this->hasMany(OrderRefund::class, 'processed_by');
    }

    // Lain-lain
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    public function orderSplits(): HasMany
    {
        return $this->hasMany(OrderSplit::class, 'designer_id');
    }

    public function orderLogs(): HasMany
    {
        return $this->hasMany(OrderLog::class, 'actor_id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }


    // ==================== Helper ====================

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isDesigner(): bool
    {
        return $this->role === self::ROLE_DESIGNER;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function designerStat(): HasOne
    {
        return $this->hasOne(DesignerStat::class, 'designer_id');
    }

    public function hasAcceptedTerms(string $document): bool
    {
        $version = config("terms.{$document}_version");

        if (! $version) return false;

        return $this->consents()
            ->where('document', $document)
            ->where('version', $version)
            ->exists();
    }

    public function acceptTerms(string $document): UserConsent
    {
        return $this->consents()->firstOrCreate(
            [
                'document' => $document,
                'version'  => config("terms.{$document}_version"),
            ],
            [
                'ip_address'  => request()->ip(),
                'user_agent'  => substr((string) request()->userAgent(), 0, 500),
                'accepted_at' => now(),
            ]
        );
    }


    public function pushSubscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function hasActiveOrders(): bool
    {
        return $this->customerOrders()->aktif()->exists()
            || $this->designerOrders()->aktif()->exists();
    }

    public function hasActiveOrdersAsCustomer(): bool
    {
        return $this->customerOrders()->aktif()->exists();
    }

    public function hasActiveOrdersAsDesigner(): bool
    {
        return $this->designerOrders()->aktif()->exists();
    }

    public function activeOrdersCount(): int
    {
        return $this->customerOrders()->aktif()->count()
            + $this->designerOrders()->aktif()->count();
    }
}
