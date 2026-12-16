<?php

namespace App\Services;

use App\Models\SupportConversation;
use App\Models\SupportMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SupportMessageService
{
    public function __construct(private R2StorageService $r2) {}

    public function store(
        SupportConversation $conversation,
        ?string $senderId,
        string $senderRole,
        ?string $body,
        ?UploadedFile $attachment = null
    ): SupportMessage {
        return DB::transaction(function () use ($conversation, $senderId, $senderRole, $body, $attachment) {
            $data = [
                'support_conversation_id' => $conversation->id,
                'sender_id'               => $senderId,
                'sender_role'             => $senderRole,
                'body'                    => trim((string) $body),
            ];

            if ($attachment) {
                $path = $this->r2->uploadPrivate($attachment, 'support-attachments');

                $data += [
                    'attachment_path' => $path, // path relatif di bucket r2 private
                    'attachment_name' => $attachment->getClientOriginalName(),
                    'attachment_mime' => $attachment->getMimeType(),
                    'attachment_size' => $attachment->getSize(),
                ];
            }

            $message = SupportMessage::create($data);

            $conversation->forceFill([
                'last_message_at' => $message->created_at,
            ])->save();

            return $message;
        });
    }
}