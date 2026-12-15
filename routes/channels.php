<?php

use App\Models\Conversation;
use App\Models\SupportConversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('chat.{conversationId}', function ($user, $conversationId) {
    $conversation = Conversation::find($conversationId);

    if (! $conversation) {
        return false;
    }

    return $user->id === $conversation->customer_id
        || $user->id === $conversation->designer_id;
});

Broadcast::channel('support.{conversationId}', function ($user, $conversationId) {
    $conversation = SupportConversation::find($conversationId);

    if (! $conversation) {
        return false;
    }

    return $user->id === $conversation->customer_id || $user->isAdmin();
});