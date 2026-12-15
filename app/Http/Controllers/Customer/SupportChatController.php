<?php

namespace App\Http\Controllers\Customer;

use App\Events\SupportMessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupportSendMessageRequest;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use App\Services\R2StorageService;
use App\Services\SupportMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class SupportChatController extends Controller
{
    public function __construct(
        private SupportMessageService $service,
        private R2StorageService $r2
    ) {}

    private function conversationForCustomer(): SupportConversation
    {
        return SupportConversation::firstOrCreate(
            ['customer_id' => Auth::id()],
            ['last_message_at' => now()]
        );
    }

    public function messages(): JsonResponse
    {
        $conversation = $this->conversationForCustomer();

        $conversation->messages()
            ->whereIn('sender_role', [SupportMessage::ROLE_ADMIN, SupportMessage::ROLE_BOT])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender:id,full_name')
            ->orderBy('created_at')
            ->get()
            ->map(fn (SupportMessage $m) => $this->formatMessage($m));

        return response()->json([
            'conversation_id' => $conversation->id,
            'messages'        => $messages,
        ]);
    }

    public function unreadCount(): JsonResponse
    {
        $conversation = SupportConversation::where('customer_id', Auth::id())->first();

        $unread = $conversation
            ? $conversation->messages()
                ->whereIn('sender_role', [SupportMessage::ROLE_ADMIN, SupportMessage::ROLE_BOT])
                ->whereNull('read_at')
                ->count()
            : 0;

        return response()->json(['unread' => $unread]);
    }

    public function send(SupportSendMessageRequest $request): JsonResponse
    {
        $user = Auth::user();
        $conversation = $this->conversationForCustomer();

        $isFirstCustomerMessage = ! $conversation->messages()
            ->where('sender_role', SupportMessage::ROLE_CUSTOMER)
            ->exists();

        $message = $this->service->store(
            $conversation,
            $user->id,
            SupportMessage::ROLE_CUSTOMER,
            $request->input('body'),
            $request->file('attachment')
        );

        $message->load('sender:id,full_name');

        try {
            broadcast(new SupportMessageSent($message))->toOthers();
        } catch (\Throwable) {
            // polling fallback
        }

        $botReply = null;
        if ($isFirstCustomerMessage) {
            $botReply = $this->service->store(
                $conversation,
                null,
                SupportMessage::ROLE_BOT,
                'Terima kasih sudah menghubungi Artiv! Pesan kamu sudah diteruskan ke tim Admin dan akan segera dibalas.',
                null
            );
        }

        return response()->json([
            'message'   => $this->formatMessage($message),
            'bot_reply' => $botReply ? $this->formatMessage($botReply) : null,
        ]);
    }

    public function previewAttachment(SupportMessage $message): JsonResponse
    {
        $this->authorizeMessageForCustomer($message);

        if (! $message->hasAttachment()) {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }

        if (! $message->is_image_attachment) {
            return response()->json(['error' => 'Preview hanya untuk gambar.'], 422);
        }

        $url = $this->r2->temporaryUrlPrivate($message->attachment_path, 15);

        return response()->json([
            'url'  => $url,
            'name' => $message->attachment_name,
        ]);
    }

    public function downloadAttachment(SupportMessage $message): RedirectResponse
    {
        $this->authorizeMessageForCustomer($message);

        if (! $message->hasAttachment()) {
            abort(404, 'File tidak ditemukan.');
        }

        $url = $this->r2->temporaryUrlPrivate($message->attachment_path, 5);
        // Untuk download, tambahkan ResponseContentDisposition via S3 options
        // R2StorageService::temporaryUrlPrivate belum mendukung options, jadi
        // kita bisa pakai Storage::disk('r2')->temporaryUrl langsung:
        $url = \Storage::disk('r2')->temporaryUrl(
            $message->attachment_path,
            now()->addMinutes(5),
            [
                'ResponseContentDisposition' => 'attachment; filename="' . $message->attachment_name . '"',
            ]
        );

        return redirect()->away($url);
    }

    private function authorizeMessageForCustomer(SupportMessage $message): void
    {
        $conversation = $message->conversation;
        abort_unless($conversation && $conversation->customer_id === Auth::id(), 403);
    }

    private function formatMessage(SupportMessage $m): array
    {
        return [
            'id'                    => $m->id,
            'sender_role'           => $m->sender_role,
            'sender_name'           => $m->sender_role === SupportMessage::ROLE_BOT
                ? 'Asisten Artiv'
                : ($m->sender?->full_name ?? ($m->sender_role === SupportMessage::ROLE_ADMIN ? 'Admin Artiv' : 'Anda')),
            'body'                  => $m->body,
            'attachment_name'       => $m->attachment_name,
            'attachment_size_label' => $m->attachment_size_label,
            'is_image_attachment'   => $m->is_image_attachment,
            'has_attachment'        => $m->hasAttachment(),
            'preview_url'           => $m->hasAttachment()
                ? route('customer.support.attachment.preview', $m->id)
                : null,
            'download_url'          => $m->hasAttachment()
                ? route('customer.support.attachment.download', $m->id)
                : null,
            'time_label'            => $m->created_at?->format('H:i') . ' WIB',
            'created_at'            => $m->created_at?->toISOString(),
        ];
    }
}