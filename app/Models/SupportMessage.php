<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessage extends Model
{
    use HasUuids;

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_ADMIN    = 'admin';
    public const ROLE_BOT      = 'bot';

    protected $fillable = [
        'support_conversation_id',
        'sender_id',
        'sender_role',
        'body',
        'read_at',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
    ];

    protected $appends = [
        'attachment_size_label',
        'is_image_attachment',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(SupportConversation::class, 'support_conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function getAttachmentSizeLabelAttribute(): ?string
    {
        if (! $this->attachment_size) {
            return null;
        }

        $kb = $this->attachment_size / 1024;

        return $kb >= 1024
            ? number_format($kb / 1024, 1) . ' MB'
            : number_format($kb, 0) . ' KB';
    }

    // Contoh: "15 Des 2026, 21:22 WIB"
    public function getTimeLabelAttribute(): ?string
    {
        return $this->created_at
            ? $this->created_at->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
            : null;
    }

    public function getIsImageAttachmentAttribute(): bool
    {
        return $this->attachment_mime
            ? str_starts_with($this->attachment_mime, 'image/')
            : false;
    }

    public function hasAttachment(): bool
    {
        return ! empty($this->attachment_path);
    }
}