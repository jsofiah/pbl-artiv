@extends('layouts.admin')

@section('title', 'Chat Customer')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900">Chat Customer</h1>
        <p class="text-sm text-slate-500 mt-1">Balas pertanyaan dan kendala customer secara langsung.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-[320px_1fr] h-[calc(100dvh-210px)] min-h-[480px]">

        {{-- Daftar Percakapan --}}
        <div class="border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col min-h-0 max-h-64 lg:max-h-none">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/60">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    Percakapan ({{ $conversations->count() }})
                </p>
            </div>

            <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                @forelse ($conversations as $conv)
                    @php
                        $isActive = $activeConversation && $activeConversation->id === $conv->id;
                    @endphp
                    <a href="{{ route('admin.chat.index', ['conversation' => $conv->id]) }}"
                       class="flex items-start gap-3 px-4 py-3.5 transition {{ $isActive ? 'bg-violet-50 border-l-4 border-[#6D28D9]' : 'hover:bg-slate-50' }}">
                        <x-shared.ui.avatar :user="$conv->customer" size="md" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-bold text-slate-900 truncate">
                                    {{ $conv->customer?->full_name ?? 'Customer' }}
                                </p>
                                @if ($conv->unread_count > 0)
                                    <span class="shrink-0 px-2 py-0.5 rounded-full bg-[#6D28D9] text-white text-[10px] font-bold">
                                        {{ $conv->unread_count }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 truncate mt-0.5">
                                {{ $conv->latestMessage?->body ?: ($conv->latestMessage?->attachment_name ?? 'Belum ada pesan') }}
                            </p>
                            <p class="text-[10px] text-slate-400 mt-1">
                                {{ $conv->last_message_at?->diffForHumans() ?? '' }}
                            </p>
                        </div>
                    </a>
                @empty
                    <div class="p-6 text-center text-sm text-slate-400">
                        Belum ada pesan dari customer.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Area Chat Aktif --}}
        <div class="flex flex-col min-h-0">
            @if ($activeConversation)
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center gap-3 shrink-0">
                    <x-shared.ui.avatar :user="$activeConversation->customer" size="md" />
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 truncate">
                            {{ $activeConversation->customer?->full_name ?? 'Customer' }}
                        </p>
                        <p class="text-xs text-slate-500 truncate">
                            {{ $activeConversation->customer?->email ?? '' }}
                        </p>
                    </div>
                </div>

                <div id="admin-support-messages" class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3 bg-slate-50/50">
                    @forelse ($messages as $msg)
                        @php $isAdmin = $msg->sender_role === 'admin'; @endphp
                        <div class="{{ $isAdmin ? 'flex justify-end' : '' }}">
                            <div class="w-fit max-w-[70%] sm:max-w-[420px]">
                                @unless ($isAdmin)
                                    <p class="text-xs font-semibold text-slate-500 mb-1">
                                        {{ $msg->sender_role === 'bot' ? 'Asisten Artiv (Bot)' : ($msg->sender?->full_name ?? 'Customer') }}
                                        <span class="font-normal text-slate-400">{{ $msg->created_at?->format('H:i') }} WIB</span>
                                    </p>
                                @endunless
                                <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed break-words
                                    {{ $isAdmin
                                        ? 'bg-[#6D28D9] text-white rounded-tr-sm'
                                        : ($msg->sender_role === 'bot'
                                            ? 'bg-violet-50 border border-violet-200 text-slate-700 rounded-tl-sm'
                                            : 'bg-white border border-slate-200 text-slate-700 rounded-tl-sm') }}">

                                    @if ($msg->body)
                                        <p class="whitespace-pre-line">{{ $msg->body }}</p>
                                    @endif

                                    @if ($msg->hasAttachment())
                                        <div class="mt-2">
                                            <div class="rounded-xl p-2.5 border flex flex-col gap-2
                                                {{ $isAdmin ? 'border-white/20 bg-white/10' : 'border-slate-200 bg-slate-50' }}">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    @if ($msg->is_image_attachment)
                                                        <button type="button"
                                                                onclick="openAdminSupportPreview('{{ route('admin.chat.attachment.preview', $msg->id) }}', '{{ route('admin.chat.attachment.download', $msg->id) }}', @js($msg->attachment_name))"
                                                                class="w-9 h-9 rounded-lg shrink-0 flex items-center justify-center transition {{ $isAdmin ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-violet-100 text-[#6D28D9] hover:bg-violet-200' }}"
                                                                title="Lihat gambar">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                            </svg>
                                                        </button>
                                                    @else
                                                        <div class="w-9 h-9 rounded-lg shrink-0 flex items-center justify-center {{ $isAdmin ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-500' }}">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 4H7a2 2 0 01-2-2V5a2 2 0 012-2h5.5L17 7.5V19a2 2 0 01-2 2z"/>
                                                            </svg>
                                                        </div>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <p class="truncate font-semibold text-xs">{{ $msg->attachment_name }}</p>
                                                        <p class="text-[10px] opacity-80">{{ $msg->attachment_size_label }}</p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center justify-end gap-1.5">
                                                    @if ($msg->is_image_attachment)
                                                        <button type="button"
                                                                onclick="openAdminSupportPreview('{{ route('admin.chat.attachment.preview', $msg->id) }}', '{{ route('admin.chat.attachment.download', $msg->id) }}', @js($msg->attachment_name))"
                                                                class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg transition {{ $isAdmin ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-violet-100 text-[#6D28D9] hover:bg-violet-200' }}">
                                                            Lihat
                                                        </button>
                                                    @endif
                                                    <a href="{{ route('admin.chat.attachment.download', $msg->id) }}"
                                                       class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#D5FC55] text-neutral-900 hover:bg-[#c5ec45] transition">
                                                        Unduh
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($isAdmin)
                                        <p class="text-[10px] text-violet-200 text-right mt-1">{{ $msg->created_at?->format('H:i') }} WIB</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="flex items-center justify-center h-full text-sm text-slate-400">
                            Belum ada pesan dalam percakapan ini.
                        </div>
                    @endforelse
                </div>

                <form method="POST"
                      action="{{ route('admin.chat.send', $activeConversation->id) }}"
                      enctype="multipart/form-data"
                      x-data="{ body: '', submitting: false, fileName: '' }"
                      @submit="if (submitting || (body.trim() === '' && !fileName)) { $event.preventDefault(); return; } submitting = true;"
                      class="border-t border-slate-200 p-3 bg-white flex items-center gap-2 shrink-0">
                    @csrf

                    <input type="file" name="attachment" x-ref="adminFile" class="hidden"
                           @change="fileName = $event.target.files[0]?.name || ''"
                           accept="image/jpeg,image/png,image/webp,application/pdf,application/zip,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain">

                    <button type="button" @click="$refs.adminFile.click()" :disabled="submitting"
                            class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-100 transition"
                            aria-label="Lampirkan file">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13"/>
                        </svg>
                    </button>

                    <div class="flex-1 min-w-0">
                        <input type="text"
                               name="body"
                               x-model="body"
                               :readonly="submitting"
                               placeholder="Tulis balasan untuk customer..."
                               class="w-full bg-slate-100 rounded-full px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30">
                        <p x-show="fileName" x-text="'Lampiran: ' + fileName" class="text-[11px] text-slate-500 mt-1 truncate"></p>
                    </div>

                    <button type="submit"
                            :disabled="submitting || (body.trim() === '' && !fileName)"
                            :class="(submitting || (body.trim() === '' && !fileName)) ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-[#6D28D9] hover:bg-[#5B21B6] text-white'"
                            class="shrink-0 px-5 py-2.5 rounded-full text-sm font-semibold transition">
                        <span x-text="submitting ? 'Mengirim...' : 'Kirim'">Kirim</span>
                    </button>
                </form>
            @else
                <div class="flex-1 flex items-center justify-center p-8 text-center text-slate-400 text-sm">
                    Pilih percakapan di sebelah kiri untuk mulai membalas chat customer.
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Preview Gambar --}}
    <div id="admin-support-preview-modal"
         onclick="if (event.target === this) closeAdminSupportPreview()"
         class="hidden fixed inset-0 z-[120] flex items-center justify-center p-3 sm:p-4 bg-black/80 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl flex flex-col overflow-hidden max-h-[90dvh]">
            <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-3 border-b border-slate-100 shrink-0">
                <p id="admin-support-preview-title" class="font-bold text-slate-900 text-sm truncate min-w-0 flex-1">Preview</p>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="admin-support-preview-download"
                       href="#"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#D5FC55] hover:bg-[#c5ec45] text-neutral-900 text-xs font-bold transition">
                        Unduh
                    </a>
                    <button type="button"
                            onclick="closeAdminSupportPreview()"
                            aria-label="Tutup preview"
                            class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="flex-1 min-h-0 flex items-center justify-center bg-slate-900/5 p-4 overflow-auto">
                <p id="admin-support-preview-status" class="py-12 text-xs text-slate-500 hidden"></p>
                <img id="admin-support-preview-img"
                     src=""
                     alt="Preview"
                     class="hidden max-w-full max-h-[75dvh] rounded-lg object-contain shadow-sm">
            </div>
        </div>
    </div>
@endsection

@if ($activeConversation)
@push('scripts')
<script>
    (function () {
        const box = document.getElementById('admin-support-messages');
        if (box) box.scrollTop = box.scrollHeight;

        const convId = @json($activeConversation->id);
        const messagesUrl = @json(route('admin.chat.messages', $activeConversation->id));
        const attachmentBase = @json(url('/admin/chat/attachment'));

        function esc(s) {
            const d = document.createElement('div');
            d.textContent = s || '';
            return d.innerHTML;
        }

        function renderAttachment(m, isAdmin) {
            if (!m.has_attachment) return '';

            const previewUrl = m.preview_url || (attachmentBase + '/' + m.id + '/preview');
            const downloadUrl = m.download_url || (attachmentBase + '/' + m.id + '/download');
            const safeName = esc(m.attachment_name).replace(/'/g, "\\'");
            const btnCls = isAdmin ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-violet-100 text-[#6D28D9] hover:bg-violet-200';
            const boxCls = isAdmin ? 'border-white/20 bg-white/10' : 'border-slate-200 bg-slate-50';
            const iconCls = isAdmin ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-500';

            const thumb = m.is_image_attachment
                ? `<button type="button" onclick="openAdminSupportPreview('${esc(previewUrl)}', '${esc(downloadUrl)}', '${safeName}')" class="w-9 h-9 rounded-lg shrink-0 flex items-center justify-center transition ${btnCls}" title="Lihat gambar">
                       <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                   </button>`
                : `<div class="w-9 h-9 rounded-lg shrink-0 flex items-center justify-center ${iconCls}">
                       <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 4H7a2 2 0 01-2-2V5a2 2 0 012-2h5.5L17 7.5V19a2 2 0 01-2 2z"/></svg>
                   </div>`;

            const lihatBtn = m.is_image_attachment
                ? `<button type="button" onclick="openAdminSupportPreview('${esc(previewUrl)}', '${esc(downloadUrl)}', '${safeName}')" class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg transition ${btnCls}">Lihat</button>`
                : '';

            return `
                <div class="mt-2">
                    <div class="rounded-xl p-2.5 border flex flex-col gap-2 ${boxCls}">
                        <div class="flex items-center gap-2.5 min-w-0">
                            ${thumb}
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-xs">${esc(m.attachment_name)}</p>
                                <p class="text-[10px] opacity-80">${esc(m.attachment_size_label || '')}</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-1.5">
                            ${lihatBtn}
                            <a href="${esc(downloadUrl)}" class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#D5FC55] text-neutral-900 hover:bg-[#c5ec45] transition">Unduh</a>
                        </div>
                    </div>
                </div>
            `;
        }

        window.openAdminSupportPreview = async function (previewUrl, downloadUrl, name) {
            const modal = document.getElementById('admin-support-preview-modal');
            const title = document.getElementById('admin-support-preview-title');
            const dl = document.getElementById('admin-support-preview-download');
            const status = document.getElementById('admin-support-preview-status');
            const img = document.getElementById('admin-support-preview-img');
            if (!modal) return;

            title.textContent = name || 'Preview';
            dl.href = downloadUrl || '#';
            img.classList.add('hidden');
            img.src = '';
            status.textContent = 'Memuat gambar...';
            status.className = 'py-12 text-xs text-slate-500';
            modal.classList.remove('hidden');

            try {
                const res = await fetch(previewUrl, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (!res.ok || !data.url) {
                    status.textContent = data.error || 'Gagal memuat pratinjau gambar.';
                    status.className = 'py-12 text-xs text-rose-600';
                } else {
                    if (data.name) title.textContent = data.name;
                    img.src = data.url;
                    status.classList.add('hidden');
                    img.classList.remove('hidden');
                }
            } catch {
                status.textContent = 'Gagal memuat pratinjau gambar.';
                status.className = 'py-12 text-xs text-rose-600';
            }
        };

        window.closeAdminSupportPreview = function () {
            const modal = document.getElementById('admin-support-preview-modal');
            const img = document.getElementById('admin-support-preview-img');
            if (modal) modal.classList.add('hidden');
            if (img) img.src = '';
        };

        function renderAll(msgs) {
            if (!box || !Array.isArray(msgs)) return;
            const atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 60;

            box.innerHTML = msgs.map(m => {
                const isAdmin = m.sender_role === 'admin';
                const body = m.body ? `<p class="whitespace-pre-line">${esc(m.body)}</p>` : '';

                if (isAdmin) {
                    return `
                        <div class="flex justify-end">
                            <div class="w-fit max-w-[70%] sm:max-w-[420px]">
                                <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed break-words bg-[#6D28D9] text-white rounded-tr-sm">
                                    ${body}
                                    ${renderAttachment(m, true)}
                                    <p class="text-[10px] text-violet-200 text-right mt-1">${esc(m.time_label)}</p>
                                </div>
                            </div>
                        </div>
                    `;
                }

                const cls = m.sender_role === 'bot'
                    ? 'bg-violet-50 border border-violet-200 text-slate-700 rounded-tl-sm'
                    : 'bg-white border border-slate-200 text-slate-700 rounded-tl-sm';

                return `
                    <div>
                        <div class="w-fit max-w-[70%] sm:max-w-[420px]">
                            <p class="text-xs font-semibold text-slate-500 mb-1">
                                ${esc(m.sender_name)}
                                <span class="font-normal text-slate-400">${esc(m.time_label)}</span>
                            </p>
                            <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed break-words ${cls}">
                                ${body}
                                ${renderAttachment(m, false)}
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            if (atBottom) box.scrollTop = box.scrollHeight;
        }

        if (window.Echo) {
            window.Echo.private(`support.${convId}`)
                .listen('.support.message.sent', () => {
                    fetch(messagesUrl, { headers: { Accept: 'application/json' } })
                        .then(r => r.ok ? r.json() : null)
                        .then(d => d && renderAll(d.messages));
                });
        }

        if (window.__adminSupportPoll) clearInterval(window.__adminSupportPoll);
        window.__adminSupportPoll = setInterval(() => {
            if (document.hidden) return;
            fetch(messagesUrl, { headers: { Accept: 'application/json' } })
                .then(r => r.ok ? r.json() : null)
                .then(d => d && renderAll(d.messages))
                .catch(() => {});
        }, 6000);
    })();
</script>
@endpush
@endif