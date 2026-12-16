<?php

namespace App\Events;

use App\Models\SupportMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SupportMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public SupportMessage $message) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('support.' . $this->message->support_conversation_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'support.message.sent';
    }

    public function broadcastWith(): array
    {
        $m = $this->message->loadMissing('sender');

        // URL lampiran dibangun di frontend (customer & admin beda route).
        return [
            'id'                      => $m->id,
            'support_conversation_id' => $m->support_conversation_id,
            'sender_id'               => $m->sender_id,
            'sender_role'             => $m->sender_role,
            'sender_name'             => $m->sender_role === SupportMessage::ROLE_BOT
                ? 'Asisten Artiv'
                : ($m->sender?->full_name ?? ($m->sender_role === SupportMessage::ROLE_ADMIN ? 'Admin Artiv' : 'Customer')),
            'body'                    => $m->body,
            'attachment_name'         => $m->attachment_name,
            'attachment_size_label'   => $m->attachment_size_label,
            'is_image_attachment'     => $m->is_image_attachment,
            'has_attachment'          => $m->hasAttachment(),
            'created_at'              => $m->created_at?->toISOString(),
            'time_label'              => $m->time_label,
        ];
    }
}
