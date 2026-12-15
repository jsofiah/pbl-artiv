<script>
function initCustomerOrderChat() {
    const scrollKey = 'artiv_customer_chat_scroll_{{ $order->id }}';
    const savedY = sessionStorage.getItem(scrollKey);
    if (savedY !== null) {
        sessionStorage.removeItem(scrollKey);
        requestAnimationFrame(() => window.scrollTo({ top: parseFloat(savedY) || 0, behavior: 'instant' }));
    }

    const chatContainer = document.getElementById('chat-container');
    if (chatContainer) {
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    const note = document.getElementById('revision-note');
    const counter = document.getElementById('revision-char-count');
    if (note && counter && !note.dataset.counterBound) {
        note.dataset.counterBound = '1';
        note.addEventListener('input', () => {
            counter.textContent = 2000 - note.value.length;
        });
    }

    const conversationId = '{{ $order->conversation?->id }}';
    if (!conversationId) return;

    const bindEchoChannel = (attempt = 0) => {
        if (!window.Echo) {
            if (attempt < 20) {
                setTimeout(() => bindEchoChannel(attempt + 1), 150);
            }
            return;
        }

        if (window.__artivChatChannelId && window.__artivChatChannelId !== conversationId) {
            try { window.Echo.leave(`chat.${window.__artivChatChannelId}`); } catch (e) {}
        }

        const existing = window.Echo.connector?.channels?.[`private-chat.${conversationId}`];
        if (window.__artivChatChannelId === conversationId && existing) return;
        window.__artivChatChannelId = conversationId;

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
    document.addEventListener('DOMContentLoaded', initCustomerOrderChat);
} else {
    initCustomerOrderChat();
}
document.addEventListener('livewire:navigated', initCustomerOrderChat);

function appendMessage(e) {
    const container = document.getElementById('chat-container');
    if (!container) return;

    const emptyNotice = container.querySelector('.flex.items-center.justify-center.h-full');
    if (emptyNotice) emptyNotice.remove();

    const time = new Date(e.created_at).toLocaleTimeString('id-ID', {
        hour: '2-digit', minute: '2-digit'
    });

    // ============ HANDLE SYSTEM MESSAGE ============
    if (e.type === 'system') {
        const isApproval = e.body.toLowerCase().includes('menyetujui');
        const styles = isApproval
            ? { bg: 'bg-emerald-50', border: 'border-emerald-200', title: 'text-emerald-700', body: 'text-emerald-800', label: '✅ Hasil Disetujui' }
            : { bg: 'bg-orange-50', border: 'border-orange-200', title: 'text-orange-700', body: 'text-orange-800', label: '⚠️ Revisi Diminta' };

        // [RESPONSIVE] lebar maksimum gelembung sistem lebih lega di mobile
        const notice = document.createElement('div');
        notice.className = 'max-w-[88%] sm:max-w-[80%]';
        notice.innerHTML = `
            <p class="text-xs font-semibold text-slate-500 mb-1.5">
                ${escapeHtml(e.sender.name)}
                <span class="font-normal text-slate-400">${time} WIB</span>
            </p>
            <div class="${styles.bg} border ${styles.border} rounded-2xl rounded-tl-sm px-4 py-3">
                <p class="text-xs font-bold ${styles.title} mb-1">${styles.label}</p>
                <p class="text-sm ${styles.body} whitespace-pre-line">${escapeHtml(e.body)}</p>
            </div>
        `;
        container.appendChild(notice);
        container.scrollTop = container.scrollHeight;
        return;
    }

    // ============ HANDLE PESAN BIASA ============
    const isDeliverable = e.type === 'deliverable';
    const isMe = e.sender.id === '{{ auth()->id() }}';

    let attachmentsHtml = '';
    if (e.attachments && e.attachments.length) {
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

        const orderId = e.order_id || '{{ $order->id }}';
        attachmentsHtml += e.attachments.map(att => {
            const isImage = /image\/(jpeg|jpg|png|gif|webp)/.test((att.mime_type || '').toLowerCase())
                || /\.(jpe?g|png|gif|webp)$/i.test(att.file_name || '');
            const previewUrl = `/customer/pesanan/${orderId}/attachment/${att.id}/preview`;
            const downloadUrl = `/customer/pesanan/${orderId}/attachment/${att.id}/download`;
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

    let deliverableBadgeHtml = '';
    if (isDeliverable) {
        deliverableBadgeHtml = `
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2 py-0.5 rounded-md ${isMe ? 'bg-lime-300 text-lime-900' : 'bg-violet-600 text-white'} text-[10px] font-bold">
                    DELIVERABLE
                </span>
                ${e.deliverable ? `
                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-700 text-[10px] font-bold">
                        Menunggu Review
                    </span>
                ` : ''}
            </div>
        `;
    }

    let actionsHtml = '';
    if (!isMe && isDeliverable && e.deliverable && e.deliverable.status === 'pending') {
        const eventData = {
            deliverable_id: e.deliverable.id,
            status: e.deliverable.status,
            revision_count: e.revision_count ?? 0,
            revision_limit: e.revision_limit ?? 3,
            remaining: e.remaining ?? 0,
            can_request_revision: e.can_request_revision ?? true,
            has_free_quota: e.has_free_quota ?? (e.can_request_revision ?? true),
            has_paid_quota: e.has_paid_quota ?? false,
            paid_revision_quota: e.paid_revision_quota ?? 0,
            needs_payment: e.needs_payment ?? false,
        };

        actionsHtml = `<div data-deliverable-actions>${buildDeliverableActionsHtml(eventData)}</div>`;
    }

    const statusHtml = (isDeliverable && e.deliverable) ? '<div data-deliverable-status></div>' : '';

    // [RESPONSIVE] gelembung realtime tidak meluber di layar sempit
    const bubble = document.createElement('div');
    bubble.className = isMe ? 'flex flex-col items-end max-w-full' : 'max-w-[88%] sm:max-w-[80%]';
    if (isDeliverable && e.deliverable) {
        bubble.dataset.deliverableId = e.deliverable.id;
    }

    const bubbleCls = isMe
        ? 'bg-[#6D28D9] text-white rounded-2xl rounded-tr-sm px-3.5 py-2.5 sm:px-4 sm:py-3 max-w-[88%] sm:max-w-[80%] lg:max-w-full min-w-0 break-words'
        : `bg-slate-50 rounded-2xl rounded-tl-sm px-3.5 py-2.5 sm:px-4 sm:py-3 max-w-full min-w-0 break-words ${isDeliverable ? 'border-2 border-violet-200' : ''}`;

    bubble.innerHTML = `
        <p class="text-xs font-semibold text-slate-500 mb-1.5">
            ${isMe ? `${time} WIB <span class="font-normal text-slate-400">Anda</span>` : `${escapeHtml(e.sender.name)} <span class="font-normal text-slate-400">${time} WIB</span>`}
        </p>
        <div class="${bubbleCls}">
            ${deliverableBadgeHtml}
            ${e.body ? `<p class="text-sm ${isMe ? 'text-white' : 'text-slate-700'} leading-relaxed whitespace-pre-line">${escapeHtml(e.body)}</p>` : ''}
            ${attachmentsHtml}
            ${actionsHtml}
            ${statusHtml}
        </div>
    `;

    container.appendChild(bubble);
    container.scrollTop = container.scrollHeight;
}

function approveDeliverable(url) {
    if (!confirm('Setujui hasil desain ini? Pesanan akan ditandai selesai.')) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = '{{ csrf_token() }}';

    form.appendChild(csrf);
    document.body.appendChild(form);
    form.submit();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function renderAttachments(e) {
    if (!e.attachments || e.attachments.length === 0) return '';

    return e.attachments.map(att => `
        <div class="mt-3 bg-white border border-slate-200 rounded-xl p-3 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-800 truncate">${escapeHtml(att.file_name)}</p>
                <p class="text-xs text-slate-400">${formatBytes(att.file_size)}</p>
            </div>
        </div>
    `).join('');
}

function showFilePreview(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const preview = document.getElementById('file-preview');
        const nameEl = document.getElementById('file-name');
        nameEl.textContent = file.name + ' (' + formatBytes(file.size) + ')';
        preview.classList.remove('hidden');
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
}

function formatBytes(bytes) {
    if (!bytes) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return (bytes / Math.pow(1024, i)).toFixed(1) + ' ' + units[i];
}

document.addEventListener('click', (e) => {
    const picker = document.getElementById('emoji-picker');
    const btn = e.target.closest('button[title="Emoji"]');
    if (picker && !picker.contains(e.target) && !btn) {
        picker.classList.add('hidden');
    }
});

async function previewImage(previewUrl, downloadUrl, title) {
    const modal = document.getElementById('image-preview-modal');
    const img   = document.getElementById('image-preview-img');
    const titleEl = document.getElementById('image-preview-title');
    const dl    = document.getElementById('image-preview-download');

    titleEl.textContent = title;
    img.src = '';
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    try {
        const res = await fetch(previewUrl, {
            headers: { 'Accept': 'application/json' },
        });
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

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('image-preview-modal');
        if (modal && !modal.classList.contains('hidden')) {
            closeImagePreview();
        }
    }
});

function openRevisionModal(deliverableId) {
    const modal = document.getElementById('revision-modal');
    const form  = document.getElementById('revision-form');
    if (!modal || !form) return;

    form.action = `{{ route('customer.pesanan.deliverable.revisi', ['order' => $order->id, 'deliverable' => '__ID__']) }}`
        .replace('__ID__', deliverableId);

    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    const note = document.getElementById('revision-note');
    const counter = document.getElementById('revision-char-count');
    if (note) {
        note.value = '';
        note.focus();
    }
    if (counter) counter.textContent = '2000';
}

function closeRevisionModal() {
    const modal = document.getElementById('revision-modal');
    if (!modal) return;
    modal.style.display = 'none';
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

function updateDeliverableInChat(e) {
    const bubble = document.querySelector(`[data-deliverable-id="${e.deliverable_id}"]`);
    if (!bubble) return;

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

    const actionsWrap = bubble.querySelector('[data-deliverable-actions]');
    if (actionsWrap) {
        if (e.status !== 'pending') {
            actionsWrap.innerHTML = '';
        } else {
            actionsWrap.innerHTML = buildDeliverableActionsHtml(e);
        }
    }


    const statusWrap = bubble.querySelector('[data-deliverable-status]');
    if (statusWrap) {
        if (e.event === 'revision_requested') {
            statusWrap.innerHTML = `
                <div class="mt-3 p-3 rounded-xl bg-orange-50 border border-orange-200">
                    <p class="text-xs font-bold text-orange-700 mb-1">Catatan Revisi Anda:</p>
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
                        Anda menyetujui hasil desain ini pada ${approvedAt} WIB
                    </p>
                </div>
            `;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const note = document.getElementById('revision-note');
    const counter = document.getElementById('revision-char-count');
    if (note && counter) {
        note.addEventListener('input', () => {
            counter.textContent = 2000 - note.value.length;
        });
    }
});

function buildDeliverableActionsHtml(data) {
    const remaining = data.remaining ?? 0;
    const hasFreeQuota = data.has_free_quota ?? (data.can_request_revision ?? (remaining > 0));
    const hasPaidQuota = data.has_paid_quota ?? false;
    const paidQuota = data.paid_revision_quota ?? 0;
    const needsPayment = data.needs_payment ?? (!hasFreeQuota && !hasPaidQuota);
    const isLastChance = !hasFreeQuota && !hasPaidQuota;
    const deliverableId = data.deliverable_id;

    let html = `
        <div class="mt-4 pt-3 border-t border-slate-200 flex flex-wrap gap-2">
            <button type="button"
                    onclick="openApproveModal('${deliverableId}')"
                    class="group w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                           bg-[#D5FC55] text-neutral-900 text-sm font-bold
                           shadow-[0_2px_8px_-2px_rgba(213,252,85,0.5)]
                           hover:bg-[#c5ec45] hover:shadow-[0_4px_12px_-2px_rgba(213,252,85,0.6)]
                           hover:-translate-y-0.5 active:translate-y-0
                           transition-all duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                     stroke-width="2" stroke="currentColor" class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                </svg>
                <span>Approve</span>
            </button>
    `;

    if (hasFreeQuota || hasPaidQuota) {
        const btnBg = hasFreeQuota
            ? 'bg-[#FBC003] text-neutral-900 hover:bg-[#e8b202] hover:shadow-[0_4px_12px_-2px_rgba(251,192,3,0.6)]'
            : 'bg-[#6D28D9] text-white hover:bg-[#5B21B6]';
        const quotaLabel = hasFreeQuota
            ? `<span class="text-[10px] opacity-75 font-normal">(${remaining} sisa gratis)</span>`
            : `<span class="text-[10px] opacity-90 font-normal">(${paidQuota}x berbayar)</span>`;

        html += `
            <button type="button"
                    onclick="document.getElementById('revision-form-${deliverableId}').classList.toggle('hidden')"
                    class="group w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center flex-wrap gap-2 px-4 py-2.5 rounded-xl
                           ${btnBg}
                           text-sm font-bold
                           shadow-[0_2px_8px_-2px_rgba(251,192,3,0.5)]
                           hover:-translate-y-0.5 active:translate-y-0
                           transition-all duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                     stroke-width="2" stroke="currentColor" class="w-4 h-4 shrink-0 transition-transform duration-300 group-hover:rotate-180">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>
                </svg>
                <span>Minta Revisi</span>
                ${quotaLabel}
            </button>
        `;
    } else if (needsPayment) {
        html += `
            <button type="button"
                    onclick="openRevisionPaymentModal()"
                    class="group w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                           bg-gradient-to-r from-rose-500 to-rose-600 text-white text-sm font-bold
                           shadow-[0_2px_8px_-2px_rgba(244,63,94,0.5)]
                           hover:from-rose-600 hover:to-rose-700 hover:shadow-[0_4px_12px_-2px_rgba(244,63,94,0.6)]
                           hover:-translate-y-0.5 active:translate-y-0
                           transition-all duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                     stroke-width="2" stroke="currentColor" class="w-4 h-4 shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                </svg>
                <span>Beli Kuota Revisi</span>
            </button>
        `;
    }

    html += `</div>`;

    if (hasFreeQuota || hasPaidQuota) {
        const orderId = getOrderId();
        const quotaInfo = hasFreeQuota
            ? `Revisi ini menggunakan kuota gratis (sisa ${remaining}x).`
            : `Revisi ini menggunakan kuota berbayar (sisa ${paidQuota}x).`;

        html += `
            <div id="revision-form-${deliverableId}" class="hidden mt-3">
                <form method="POST"
                      action="/customer/pesanan/${orderId}/deliverable/${deliverableId}/revisi"
                      class="bg-amber-50 border border-amber-200 rounded-xl p-3 sm:p-4">
                    <input type="hidden" name="_token" value="${getCsrfToken()}">

                    <div class="flex items-start gap-2 mb-2">
                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-amber-900">Jelaskan revisi yang Anda inginkan</p>
                            <p class="text-xs text-amber-700 mt-0.5">${quotaInfo}</p>
                        </div>
                    </div>

                    <textarea name="revision_note"
                              required
                              minlength="5"
                              maxlength="2000"
                              rows="3"
                              placeholder="Contoh: Tolong ubah warna background jadi lebih cerah, dan ganti font judul..."
                              class="w-full text-sm border border-amber-200 rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-amber-400 resize-none bg-white"></textarea>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-3">
                        <button type="button"
                                onclick="document.getElementById('revision-form-${deliverableId}').classList.add('hidden')"
                                class="w-full sm:w-auto min-h-[40px] px-4 py-2 text-sm font-semibold text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto min-h-[40px] px-4 py-2 text-sm font-semibold text-white bg-amber-500 hover:bg-amber-600 rounded-lg shadow-sm transition">
                            Kirim Revisi
                        </button>
                    </div>
                </form>
            </div>
        `;
    }

    if (remaining === 1 && hasFreeQuota) {
        html += `
            <div class="mt-3 p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-2">
                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                </svg>
                <div class="text-xs text-amber-800">
                    <p class="font-semibold mb-0.5">Sisa 1 revisi gratis</p>
                    <p class="text-amber-700 leading-relaxed">
                        Gunakan dengan bijak. Setelah ini, revisi berikutnya memerlukan biaya tambahan.
                    </p>
                </div>
            </div>
        `;
    }

    if (isLastChance && needsPayment) {
        html += `
            <div class="mt-3 p-3 rounded-xl bg-red-50 border border-red-200 flex items-start gap-2">
                <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                </svg>
                <div class="text-xs text-red-800">
                    <p class="font-semibold mb-0.5">Revisi gratis sudah habis</p>
                    <p class="text-red-700 leading-relaxed">
                        Anda bisa <strong>Approve</strong> untuk menyelesaikan pesanan, atau <strong>beli kuota revisi tambahan</strong> jika masih perlu revisi lagi.
                    </p>
                </div>
            </div>
        `;
    }

    return html;
}

function getOrderId() {
    const match = window.location.pathname.match(/\/customer\/pesanan\/([^/]+)/);
    return match ? match[1] : '{{ $order->id }}';
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content
        || '{{ csrf_token() }}';
}

let currentApproveDeliverableId = null;

function openApproveModal(deliverableId) {
    currentApproveDeliverableId = deliverableId;
    document.getElementById('approve-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeApproveModal() {
    currentApproveDeliverableId = null;
    document.getElementById('approve-modal').classList.add('hidden');
    document.body.style.overflow = '';
}

function submitApprove() {
    if (!currentApproveDeliverableId) return;

    const existing = document.getElementById('approve-form-' + currentApproveDeliverableId);
    if (existing) {
        existing.submit();
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `{{ route('customer.pesanan.deliverable.approve', ['order' => $order->id, 'deliverable' => '__ID__']) }}`
        .replace('__ID__', currentApproveDeliverableId);

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = getCsrfToken();

    form.appendChild(csrf);
    document.body.appendChild(form);
    form.submit();
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('approve-modal');
        if (modal && !modal.classList.contains('hidden')) {
            closeApproveModal();
        }
        const revModal = document.getElementById('revision-modal');
        if (revModal && revModal.style.display !== 'none' && !revModal.classList.contains('hidden')) {
            closeRevisionModal();
        }
    }
});

async function previewRefundProof(previewUrl) {
    const modal   = document.getElementById('modal-refund-proof');
    const img     = document.getElementById('refund-proof-img');
    const pdf     = document.getElementById('refund-proof-pdf');
    const loading = document.getElementById('refund-proof-loading');
    const nameEl  = document.getElementById('refund-proof-name');

    if (!modal) return;

    // Reset
    img.classList.add('hidden');
    pdf.classList.add('hidden');
    pdf.src = '';
    img.src = '';
    loading.classList.remove('hidden');
    nameEl.textContent = '';

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    try {
        const res = await fetch(previewUrl, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('Gagal load bukti');
        const data = await res.json();

        loading.classList.add('hidden');
        nameEl.textContent = data.name || '';

        if (data.is_pdf) {
            pdf.src = data.url;
            pdf.classList.remove('hidden');
        } else {
            img.src = data.url;
            img.classList.remove('hidden');
        }
    } catch (err) {
        console.error(err);
        loading.innerHTML = '<span class="text-rose-500 text-sm">Gagal memuat bukti transfer.</span>';
    }
}

function closeRefundProof() {
    const modal = document.getElementById('modal-refund-proof');
    const img   = document.getElementById('refund-proof-img');
    const pdf   = document.getElementById('refund-proof-pdf');
    if (!modal) return;
    modal.classList.add('hidden');
    img.src = '';
    pdf.src = '';
    document.body.style.overflow = '';
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('modal-refund-proof');
        if (modal && !modal.classList.contains('hidden')) closeRefundProof();
    }
});

function openRevisionPaymentModal() {
    const modal   = document.getElementById('modal-revision-payment');
    const loading = document.getElementById('revision-payment-loading');
    const error   = document.getElementById('revision-payment-error');
    const pending = document.getElementById('revision-payment-pending');
    const form    = document.getElementById('revision-payment-form');

    if (!modal) return;

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    loading.classList.remove('hidden');
    error.classList.add('hidden');
    pending.classList.add('hidden');
    form.classList.add('hidden');

    const infoUrl = '{{ route('customer.pesanan.revision.payment.info', $order->id) }}';

    fetch(infoUrl, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            loading.classList.add('hidden');

            if (data.error) {
                error.textContent = data.error;
                error.classList.remove('hidden');
                return;
            }

            if (data.has_pending) {
                pending.classList.remove('hidden');
                document.getElementById('revision-pending-at').textContent =
                    'Di-upload: ' + (data.pending_at || '-');
                return;
            }

            form.classList.remove('hidden');

            document.getElementById('revision-amount-text').textContent = data.amount_text;
        })
        .catch(err => {
            console.error(err);
            loading.classList.add('hidden');
            error.textContent = 'Gagal memuat data. Coba lagi.';
            error.classList.remove('hidden');
        });
}

function closeRevisionPaymentModal() {
    const modal = document.getElementById('modal-revision-payment');
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

function showRevisionProofPreview(input) {
    const preview = document.getElementById('revision-proof-preview');
    const nameEl  = document.getElementById('revision-proof-name');

    if (input.files && input.files[0]) {
        const f = input.files[0];
        nameEl.textContent = f.name + ' (' + (f.size / 1024 / 1024).toFixed(2) + ' MB)';
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('modal-revision-payment');
        if (modal && !modal.classList.contains('hidden')) closeRevisionPaymentModal();
    }
});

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