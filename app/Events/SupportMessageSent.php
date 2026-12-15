public function broadcastWith(): array
{
    $m = $this->message->loadMissing('sender');

    $isCustomerChannel = true; // channel dipakai keduanya, route ditentukan oleh frontend
    // Kita kirim kedua route, frontend pilih sesuai konteks? Tidak bisa.
    // Solusi: kirim path relatif, frontend bangun URL sendiri.

    return [
        'id'                     => $m->id,
        'support_conversation_id'=> $m->support_conversation_id,
        'sender_id'              => $m->sender_id,
        'sender_role'            => $m->sender_role,
        'sender_name'            => $m->sender_role === SupportMessage::ROLE_BOT
            ? 'Asisten Artiv'
            : ($m->sender?->full_name ?? ($m->sender_role === SupportMessage::ROLE_ADMIN ? 'Admin Artiv' : 'Customer')),
        'body'                   => $m->body,
        'attachment_name'        => $m->attachment_name,
        'attachment_size_label'  => $m->attachment_size_label,
        'is_image_attachment'    => $m->is_image_attachment,
        'has_attachment'         => $m->hasAttachment(),
        'created_at'             => $m->created_at?->toISOString(),
        'time_label'             => $m->created_at?->format('H:i') . ' WIB',
    ];
}