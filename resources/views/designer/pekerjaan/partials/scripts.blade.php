@push('scripts')
<script>
function initDesignerOrderChat() {
    const conversationId = '{{ $order->conversation?->id }}';

    const emojiToggle = document.getElementById('emoji-toggle');
    const emojiPicker = document.getElementById('emoji-picker');
    if (emojiToggle && emojiPicker && !emojiToggle.dataset.emojiBound) {
        emojiToggle.dataset.emojiBound = '1';
        emojiToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            emojiPicker.classList.toggle('hidden');
        });
    }

    if (!window.__designerEmojiDocBound) {
        window.__designerEmojiDocBound = true;
        document.addEventListener('click', (e) => {
            const picker = document.getElementById('emoji-picker');
            const toggle = document.getElementById('emoji-toggle');
            if (!picker || picker.classList.contains('hidden')) return;
            if (!picker.contains(e.target) && !toggle?.contains(e.target)) {
                picker.classList.add('hidden');
            }
        });
    }

    const scrollKey = 'artiv_designer_chat_scroll_{{ $order->id }}';
    const savedScroll = sessionStorage.getItem(scrollKey);
    if (savedScroll) {
        sessionStorage.removeItem(scrollKey);
        try {
            const pos = JSON.parse(savedScroll);
            requestAnimationFrame(() => {
                if (typeof pos.win === 'number') window.scrollTo({ top: pos.win, behavior: 'instant' });
                const mainEl = document.querySelector('main');
                if (mainEl && typeof pos.main === 'number') mainEl.scrollTop = pos.main;
            });
        } catch (err) {}
    }

    const container = document.getElementById('chat-container');
    if (container) container.scrollTop = container.scrollHeight;

    // Realtime
    if (!conversationId) return;

    const bindEchoChannel = (attempt = 0) => {
        if (!window.Echo) {
            if (attempt < 20) {
                setTimeout(() => bindEchoChannel(attempt + 1), 150);
            }
            return;
        }

        if (window.__artivDesignerChatChannelId && window.__artivDesignerChatChannelId !== conversationId) {
            try { window.Echo.leave(`chat.${window.__artivDesignerChatChannelId}`); } catch (e) {}
        }

        const existing = window.Echo.connector?.channels?.[`private-chat.${conversationId}`];
        if (window.__artivDesignerChatChannelId === conversationId && existing) return;
        window.__artivDesignerChatChannelId = conversationId;

        window.Echo.private(`chat.${conversationId}`)
            .listen('.message.sent', (e) => {
                if (e.sender.id === '{{ auth()->id() }}') return;
                window.playNotificationSound?.();
                appendMessage(e);
            })
            .listen('.deliverable.updated', (e) => {
                updateDeliverableInChat(e);
            });
    };

    bindEchoChannel();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDesignerOrderChat);
} else {
    initDesignerOrderChat();
}
document.addEventListener('livewire:navigated', initDesignerOrderChat);

function appendMessage(e) {
    const container = document.getElementById('chat-container');
    if (!container) return;

    const emptyNotice = container.querySelector('.flex.items-center.justify-center.h-full');
    if (emptyNotice) emptyNotice.remove();

    const time = new Date(e.created_at).toLocaleTimeString('id-ID', {
        hour: '2-digit', minute: '2-digit'
    });
    const isMe = e.sender.id === '{{ auth()->id() }}';
    const orderId = e.order_id || '{{ $order->id }}';

    let attachmentsHtml = '';
    if (e.attachments && e.attachments.length) {
        // Counter kalau lebih dari 1
        if (e.attachments.length > 1) {
            attachmentsHtml += `
                <div class="mt-3 flex items-center gap-2 text-xs ${isMe ? 'text-violet-100' : 'text-slate-500'}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75"/>
                    </svg>
                    <span class="font-semibold">${e.attachments.length} file</span>
                </div>
            `;
        }

        attachmentsHtml += e.attachments.map(att => {
            const isImage = /image\/(jpeg|jpg|png|gif|webp)/.test((att.mime_type || '').toLowerCase())
                || /\.(jpe?g|png|gif|webp)$/i.test(att.file_name || '');
            const previewUrl = `/designer/pekerjaan-saya/${orderId}/attachment/${att.id}/preview`;
            const downloadUrl = `/designer/pekerjaan-saya/${orderId}/attachment/${att.id}/download`;
            const previewBtnCls = isMe
                ? 'bg-white/20 text-white hover:bg-white/30'
                : 'bg-violet-50 text-[#6D28D9] hover:bg-violet-100';
            const safeNameJs = escapeHtml(att.file_name || 'Gambar').replace(/'/g, "\\'");

            return `
                <div class="mt-3 ${isMe ? 'bg-white/10 border-white/20' : 'bg-white border-slate-200'} border rounded-xl p-2.5 sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full max-w-full sm:max-w-md overflow-hidden">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1 w-full">
                        ${isImage ? `
                            <button type="button"
                                    onclick="previewImage('${previewUrl}', '${downloadUrl}', '${safeNameJs}')"
                                    class="w-12 h-12 rounded-lg ${isMe ? 'bg-white/20' : 'bg-slate-100'} shrink-0 flex items-center justify-center group"
                                    title="Lihat gambar">
                                <svg class="w-5 h-5 ${isMe ? 'text-white' : 'text-slate-500'} group-hover:scale-110 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </button>
                        ` : `
                            <div class="w-12 h-12 rounded-lg ${isMe ? 'bg-white/20' : 'bg-slate-100'} shrink-0 flex items-center justify-center">
                                <svg class="w-5 h-5 ${isMe ? 'text-white/70' : 'text-slate-400'}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 4H7a2 2 0 01-2-2V5a2 2 0 012-2h5.5L17 7.5V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                        `}
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold ${isMe ? 'text-white' : 'text-slate-800'} truncate">${escapeHtml(att.file_name)}</p>
                            <p class="text-xs ${isMe ? 'text-violet-100' : 'text-slate-400'}">${formatBytes(att.file_size)}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 sm:gap-1 shrink-0 w-full sm:w-auto justify-end sm:justify-start">
                        ${isImage ? `
                            <button type="button"
                                    onclick="previewImage('${previewUrl}', '${downloadUrl}', '${safeNameJs}')"
                                    class="inline-flex items-center justify-center gap-1 text-xs font-bold px-3 py-2 sm:px-2.5 sm:py-1.5 min-h-[36px] sm:min-h-0 rounded-lg ${previewBtnCls} transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                Lihat
                            </button>
                        ` : ''}
                        <a href="${downloadUrl}"
                           class="shrink-0 inline-flex items-center justify-center gap-1 text-xs font-bold px-3 py-2 sm:py-1.5 min-h-[36px] sm:min-h-0 rounded-lg bg-lime-300 text-lime-900 hover:bg-lime-400 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                            </svg>
                            Unduh
                        </a>
                    </div>
                </div>
            `;
        }).join('');
    }

    // [RESPONSIVE] lebar gelembung lebih lega di mobile dan tetap 60% di lg
    const senderName = e.sender?.name || e.sender?.full_name || 'Customer';
    const bubble = document.createElement('div');
    bubble.className = 'max-w-[88%] sm:max-w-[80%] lg:max-w-[60%]';
    bubble.innerHTML = `
        <p class="text-xs font-semibold text-slate-500 mb-1.5">
            ${escapeHtml(senderName)}
            <span class="font-normal text-slate-400">${time} WIB</span>
        </p>
        <div class="bg-slate-50 rounded-2xl rounded-tl-sm px-3.5 py-2.5 sm:px-4 sm:py-3 min-w-0 break-words">
            ${e.body ? `<p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">${escapeHtml(e.body)}</p>` : ''}
            ${attachmentsHtml}
        </div>
    `;
    container.appendChild(bubble);
    container.scrollTop = container.scrollHeight;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function showFilePreview(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        document.getElementById('file-name').textContent =
            file.name + ' (' + formatBytes(file.size) + ')';
        document.getElementById('file-preview').classList.remove('hidden');
    }
}

function clearFileInput() {
    const fileInput = document.getElementById('attachment-input');
    fileInput.value = '';
    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    document.getElementById('file-preview').classList.add('hidden');
}

function insertEmoji(emoji) {
    const input = document.getElementById('chat-input');
    const start = input.selectionStart;
    const end = input.selectionEnd;
    input.value = input.value.substring(0, start) + emoji + input.value.substring(end);
    input.selectionStart = input.selectionEnd = start + emoji.length;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.focus();
    const picker = document.getElementById('emoji-picker');
    if (picker) picker.classList.add('hidden');
}

function formatBytes(bytes) {
    if (!bytes) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return (bytes / Math.pow(1024, i)).toFixed(1) + ' ' + units[i];
}

async function previewImage(previewUrl, downloadUrl, title) {
    const modal   = document.getElementById('image-preview-modal');
    const img     = document.getElementById('image-preview-img');
    const titleEl = document.getElementById('image-preview-title');
    const dl      = document.getElementById('image-preview-download');

    titleEl.textContent = title;
    img.src = '';
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    try {
        const res = await fetch(previewUrl, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('Gagal load preview');
        const data = await res.json();
        img.src = data.url;
        dl.href = downloadUrl;
    } catch (err) {
        console.error(err);
        alert('Gagal memuat gambar.');
        closeImagePreview();
    }
}

function closeImagePreview() {
    const modal = document.getElementById('image-preview-modal');
    const img   = document.getElementById('image-preview-img');
    modal.classList.add('hidden');
    img.src = '';
    document.body.style.overflow = '';
}

function updateDeliverableInChat(e) {
    console.log('=== DELIVERABLE UPDATED (designer) ===', e);

    // ============ 1. UPDATE BADGE BUBBLE ============
    const bubble = document.querySelector(`[data-deliverable-id="${e.deliverable_id}"]`);
    if (bubble) {
        const badge = bubble.querySelector('[data-deliverable-badge]');
        if (badge) {
            if (e.status === 'approved') {
                badge.textContent = 'Disetujui';
                badge.className = 'inline-flex items-center gap-1.5 border font-semibold rounded-md text-[10px] px-2 py-0.5 bg-emerald-500 text-white border-transparent';
            } else if (e.status === 'revision_requested') {
                badge.textContent = 'Revisi Diminta';
                badge.className = 'inline-flex items-center gap-1.5 border font-semibold rounded-md text-[10px] px-2 py-0.5 bg-amber-400 text-amber-900 border-transparent';
            }
        }

        // Update status area (catatan revisi / approved)
        const statusWrap = bubble.querySelector('[data-deliverable-status]');
        if (statusWrap) {
            if (e.event === 'revision_requested') {
                statusWrap.innerHTML = `
                    <div class="mt-3 p-3 rounded-xl bg-orange-50 border border-orange-200">
                        <p class="text-xs font-bold text-orange-700 mb-1">Catatan Revisi dari Customer:</p>
                        <p class="text-sm text-orange-800 whitespace-pre-line">${escapeHtml(e.revision_note || '')}</p>
                    </div>
                `;
            } else if (e.event === 'approved') {
                const approvedAt = e.approved_at
                    ? new Date(e.approved_at).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
                    : '';
                statusWrap.innerHTML = `
                    <div class="mt-3 p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-sm font-semibold text-emerald-700">
                            Disetujui customer pada ${approvedAt} WIB
                        </p>
                    </div>
                `;
            }
        }
    }

    // ============ 2. UPDATE TOMBOL "KIRIM HASIL" & FORM ============
    updateDesignerButtons(e);
}

// ============ UPDATE TOMBOL BERDASARKAN ORDER STATUS ============
function updateDesignerButtons(e) {
    const orderStatus = e.order_status;
    if (!orderStatus) return;  // kalau event tidak kirim order_status, skip

    // Cek apakah boleh kirim deliverable
    const canSendDeliverable = ['in_progress', 'revision_needed'].includes(orderStatus);

    // Cek apakah boleh upload file
    const canUploadFile = !['completed', 'cancelled', 'refunded'].includes(orderStatus)
        && ['in_progress', 'revision_needed', 'pending', 'waiting_designer'].includes(orderStatus);

    // ============ TOMBOL KIRIM HASIL ============
    const kirimHasilBtn = document.getElementById('kirim-hasil-btn');
    const kirimHasilInfo = document.getElementById('kirim-hasil-info');
    const kirimHasilText = document.getElementById('kirim-hasil-text');

    if (kirimHasilBtn) {
        kirimHasilBtn.disabled = !canSendDeliverable;
        kirimHasilBtn.dataset.canSend = canSendDeliverable ? '1' : '0';

        // [RESPONSIVE] pertahankan class responsif tombol kirim hasil saat update realtime
        if (canSendDeliverable) {
            kirimHasilBtn.className = 'w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold transition bg-[#6D28D9] text-white hover:bg-[#5B21B6] cursor-pointer';
            kirimHasilBtn.setAttribute('onclick', "document.getElementById('deliverable-modal').classList.remove('hidden')");
        } else {
            kirimHasilBtn.className = 'w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold transition bg-slate-200 text-slate-400 cursor-not-allowed';
            kirimHasilBtn.removeAttribute('onclick');
        }
    }

    if (kirimHasilInfo) {
        if (canSendDeliverable) {
            kirimHasilInfo.className = 'flex items-center gap-2 text-xs text-violet-700';
        } else {
            kirimHasilInfo.className = 'flex items-center gap-2 text-xs text-slate-400';
        }
    }

    if (kirimHasilText) {
        if (orderStatus === 'revision_needed') {
            kirimHasilText.textContent = 'Customer minta revisi. Kirim hasil perbaikan.';
        } else if (orderStatus === 'in_progress') {
            kirimHasilText.textContent = 'Sudah selesai mengerjakan?';
        } else if (orderStatus === 'deliverable_sent') {
            kirimHasilText.textContent = 'Menunggu review customer.';
        } else if (orderStatus === 'completed') {
            kirimHasilText.textContent = 'Pesanan selesai.';
        } else {
            kirimHasilText.textContent = 'Belum waktunya kirim hasil.';
        }
    }

    // ============ TOMBOL LAMPIRAN ============
    const lampiranBtn = document.getElementById('lampiran-btn');
    const attachmentInput = document.getElementById('attachment-input');

    if (lampiranBtn) {
        lampiranBtn.disabled = !canUploadFile;

        if (canUploadFile) {
            lampiranBtn.className = 'shrink-0 w-10 h-10 rounded-full flex items-center justify-center transition hover:bg-slate-100 text-slate-500 hover:text-[#6D28D9] cursor-pointer';
            lampiranBtn.setAttribute('onclick', "document.getElementById('attachment-input').click()");
            lampiranBtn.title = 'Lampirkan file';
        } else {
            lampiranBtn.className = 'shrink-0 w-10 h-10 rounded-full flex items-center justify-center transition text-slate-300 cursor-not-allowed';
            lampiranBtn.removeAttribute('onclick');
            lampiranBtn.title = 'Tidak bisa upload file sekarang';
        }
    }

    if (attachmentInput) {
        attachmentInput.disabled = !canUploadFile;
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('image-preview-modal');
        if (modal && !modal.classList.contains('hidden')) closeImagePreview();
    }
});

function updateDeliverablePreview(input) {
    const preview = document.getElementById('deliverable-files-preview');
    const list    = document.getElementById('deliverable-files-list');
    const counter = document.getElementById('deliverable-files-count');

    const files = input.files;

    if (!files || files.length === 0) {
        preview.classList.add('hidden');
        return;
    }

    preview.classList.remove('hidden');
    counter.textContent = `${files.length} file`;

    list.innerHTML = Array.from(files).map((file, i) => `
        <div class="flex items-center justify-between bg-slate-50 rounded-lg px-3 py-2 text-xs">
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <span class="w-5 h-5 rounded-full bg-violet-100 text-[#6D28D9] flex items-center justify-center text-[10px] font-bold shrink-0">
                    ${i + 1}
                </span>
                <span class="text-slate-700 truncate font-medium">${escapeHtml(file.name)}</span>
            </div>
            <span class="text-slate-400 shrink-0 ml-2">${formatBytes(file.size)}</span>
        </div>
    `).join('');
}
window.closeBriefModal = function () {
    const el = document.getElementById('brief-modal');
    if (el) el.style.display = 'none';
    document.body.style.overflow = '';
};

window.openBriefModal = function () {
    const el = document.getElementById('brief-modal');
    if (!el) return;
    el.classList.remove('hidden');
    el.style.display = 'flex';
    document.body.style.overflow = 'hidden';
};
</script>
@endpush