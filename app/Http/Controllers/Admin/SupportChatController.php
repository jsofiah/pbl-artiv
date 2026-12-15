<?php

namespace App\Http\Controllers\Admin;

use App\Events\SupportMessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupportSendMessageRequest;
use App\Models\SupportConversation;
use App\Models\SupportMessage;
use App\Services\R2StorageService;
use App\Services\SupportMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SupportChatController extends Controller
{
    public function __construct(
        private SupportMessageService $service,
        private R2StorageService $r2
    ) {}

    public function index(Request $request)
    {
        $conversations = SupportConversation::with(['customer', 'latestMessage'])
            ->withCount(['messages as unread_count' => function ($q) {
                $q->where('sender_role', SupportMessage::ROLE_CUSTOMER)
                  ->whereNull('read_at');
            }])
            ->orderByDesc('last_message_at')
            ->get();

        $activeId = $request->query('conversation') ?? $conversations->first()?->id;
        $activeConversation = $activeId
            ? ($conversations->firstWhere('id', $activeId)
                ?? SupportConversation::with('customer')->find($activeId))
            : null;

        $messages = collect();

        if ($activeConversation) {
            $activeConversation->messages()
                ->where('sender_role', SupportMessage::ROLE_CUSTOMER)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            if ($item = $conversations->firstWhere('id', $activeConversation->id)) {
                $item->unread_count = 0;
            }

            $messages = $activeConversation->messages()
                ->with('sender:id,full_name')
                ->orderBy('created_at')
                ->get();
        }

        return view('admin.chat.index', compact('conversations', 'activeConversation', 'messages'));
    }

    public function messages(SupportConversation $conversation): JsonResponse
    {
        $conversation->messages()
            ->where('sender_role', SupportMessage::ROLE_CUSTOMER)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender:id,full_name')
            ->orderBy('created_at')
            ->get()
            ->map(fn (SupportMessage $m) => $this->formatMessage($m));

        return response()->json(['messages' => $messages]);
    }

    public function send(SupportSendMessageRequest $request, SupportConversation $conversation)
    {
        $message = $this->service->store(
            $conversation,
            Auth::id(),
            SupportMessage::ROLE_ADMIN,
            $request->input('body'),
            $request->file('attachment')
        );

        $message->load('sender:id,full_name');

        try {
            broadcast(new SupportMessageSent($message))->toOthers();
        } catch (\Throwable) {
            // polling fallback
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->formatMessage($message),
            ]);
        }

        return redirect()->route('admin.chat.index', ['conversation' => $conversation->id]);
    }

    public function previewAttachment(SupportMessage $message): JsonResponse
    {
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
        if (! $message->hasAttachment()) {
            abort(404, 'File tidak ditemukan.');
        }

        $url = Storage::disk('r2')->temporaryUrl(
            $message->attachment_path,
            now()->addMinutes(5),
            [
                'ResponseContentDisposition' => 'attachment; filename="' . $message->attachment_name . '"',
            ]
        );

        return redirect()->away($url);
    }

    private function formatMessage(SupportMessage $m): array
    {
        return [
            'id'                    => $m->id,
            'sender_role'           => $m->sender_role,
            'sender_name'           => $m->sender_role === SupportMessage::ROLE_BOT
                ? 'Asisten Artiv'
                : ($m->sender?->full_name ?? ($m->sender_role === SupportMessage::ROLE_ADMIN ? 'Admin Artiv' : 'Customer')),
            'body'                  => $m->body,
            'attachment_name'       => $m->attachment_name,
            'attachment_size_label' => $m->attachment_size_label,
            'is_image_attachment'   => $m->is_image_attachment,
            'has_attachment'        => $m->hasAttachment(),
            'preview_url'           => $m->hasAttachment()
                ? route('admin.chat.attachment.preview', $m->id)
                : null,
            'download_url'          => $m->hasAttachment()
                ? route('admin.chat.attachment.download', $m->id)
                : null,
            'time_label'            => $m->created_at?->format('H:i') . ' WIB',
        ];
    }
}