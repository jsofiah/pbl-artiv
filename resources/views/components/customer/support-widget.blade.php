<div x-data="customerSupportWidget()"
     x-init="init()"
     class="fixed bottom-10 right-5 z-40">

    {{-- Floating Trigger Button --}}
    <button type="button"
            @click="toggle()"
            aria-label="Chat Admin & Bantuan Artiv"
            class="relative flex items-center gap-2 rounded-full bg-[#6D28D9] hover:bg-[#5B21B6] text-white px-4 py-3 shadow-xl shadow-violet-900/25 transition-all hover:scale-105 active:scale-95">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
        </svg>
        <span class="hidden sm:inline text-sm font-bold">Chat Admin</span>
        <span x-show="unread > 0"
              x-cloak
              x-text="unread > 9 ? '9+' : unread"
              class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-[#D5FC55] text-neutral-900 text-[11px] font-extrabold flex items-center justify-center shadow"></span>
    </button>

    {{-- Chat Popup --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="fixed bottom-20 right-4 sm:right-5 w-[calc(100vw-2rem)] sm:w-[370px] h-[70dvh] max-h-[540px] bg-white rounded-3xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden z-50">

        {{-- Header --}}
        <div class="bg-[#6D28D9] text-white px-4 py-3.5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-[#D5FC55] text-neutral-900 flex items-center justify-center font-extrabold text-sm shrink-0">
                    A
                </div>
                <div class="min-w-0">
                    <p class="font-bold text-sm leading-tight truncate">Bantuan &amp; Admin Artiv</p>
                    <p class="text-[11px] text-violet-200 truncate">Asisten Otomatis &amp; Live Admin</p>
                </div>
            </div>
            <button type="button"
                    @click="open = false"
                    aria-label="Tutup chat admin"
                    class="w-8 h-8 rounded-full hover:bg-white/15 flex items-center justify-center transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Messages Container --}}
        <div x-ref="messagesBox" class="flex-1 min-h-0 overflow-y-auto px-4 py-3 space-y-3 bg-slate-50/70">

            {{-- Welcome & Quick FAQ Bot --}}
            <div class="w-fit max-w-[85%] sm:max-w-[300px]">
                <p class="text-[11px] font-semibold text-slate-500 mb-1">Asisten Artiv</p>
                <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed shadow-xs">
                    Halo! Ada yang bisa dibantu? Pilih topik cepat di bawah atau langsung tulis pesan untuk Admin Artiv.
                </div>
                <div class="flex flex-wrap gap-1.5 mt-2">
                    <template x-for="(faq, idx) in faqs" :key="idx">
                        <button type="button"
                                @click="askFaq(faq)"
                                class="text-[11px] font-semibold px-2.5 py-1.5 rounded-full bg-violet-50 text-[#6D28D9] border border-violet-200 hover:bg-violet-100 transition text-left">
                            <span x-text="faq.q"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Dynamic Local Bot FAQ Replies --}}
            <template x-for="(item, idx) in localBotReplies" :key="'local-' + idx">
                <div class="space-y-2">
                    <div class="flex justify-end">
                        <div class="w-fit max-w-[75%] sm:max-w-[260px] bg-[#6D28D9] text-white rounded-2xl rounded-tr-sm px-3.5 py-2 text-xs leading-relaxed">
                            <span x-text="item.q"></span>
                        </div>
                    </div>
                    <div class="w-fit max-w-[85%] sm:max-w-[300px]">
                        <p class="text-[11px] font-semibold text-slate-500 mb-1">Asisten Artiv</p>
                        <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed shadow-xs" x-text="item.a"></div>
                    </div>
                </div>
            </template>

            {{-- Persistent Messages --}}
            <template x-for="msg in messages" :key="msg.id">
                <div :class="msg.sender_role === 'customer' ? 'flex justify-end' : ''">
                    <div :class="msg.sender_role === 'customer'
                            ? 'w-fit max-w-[75%] sm:max-w-[260px]'
                            : 'w-fit max-w-[80%] sm:max-w-[280px]'">

                        <p x-show="msg.sender_role !== 'customer'" class="text-[11px] font-semibold text-slate-500 mb-1">
                            <span x-text="msg.sender_name"></span>
                            <span class="font-normal text-slate-400" x-text="msg.time_label"></span>
                        </p>

                        <div :class="msg.sender_role === 'customer'
                                ? 'bg-[#6D28D9] text-white rounded-2xl rounded-tr-sm'
                                : 'bg-white border border-slate-200 text-slate-700 rounded-2xl rounded-tl-sm shadow-xs'"
                             class="px-3.5 py-2.5 text-xs leading-relaxed break-words">

                            <template x-if="msg.body">
                                <p class="whitespace-pre-line" x-text="msg.body"></p>
                            </template>

                            <template x-if="msg.has_attachment">
                                <div class="mt-2">
                                    <div class="rounded-xl p-2.5 border flex flex-col gap-2"
                                         :class="msg.sender_role === 'customer'
                                                ? 'border-white/20 bg-white/10'
                                                : 'border-slate-200 bg-slate-50'">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <template x-if="msg.is_image_attachment">
                                                <button type="button"
                                                        @click="openPreview(msg.preview_url, msg.download_url, msg.attachment_name)"
                                                        class="w-9 h-9 rounded-lg shrink-0 flex items-center justify-center transition"
                                                        :class="msg.sender_role === 'customer' ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-violet-100 text-[#6D28D9] hover:bg-violet-200'"
                                                        title="Lihat gambar">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    </svg>
                                                </button>
                                            </template>
                                            <template x-if="!msg.is_image_attachment">
                                                <div class="w-9 h-9 rounded-lg shrink-0 flex items-center justify-center"
                                                     :class="msg.sender_role === 'customer' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-500'">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 4H7a2 2 0 01-2-2V5a2 2 0 012-2h5.5L17 7.5V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                </div>
                                            </template>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate font-semibold text-xs" x-text="msg.attachment_name"></p>
                                                <p class="text-[10px] opacity-80" x-text="msg.attachment_size_label"></p>
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-end gap-1.5">
                                            <template x-if="msg.is_image_attachment">
                                                <button type="button"
                                                        @click="openPreview(msg.preview_url, msg.download_url, msg.attachment_name)"
                                                        class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg transition"
                                                        :class="msg.sender_role === 'customer' ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-violet-100 text-[#6D28D9] hover:bg-violet-200'">
                                                    Lihat
                                                </button>
                                            </template>
                                            <a :href="msg.download_url"
                                               class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#D5FC55] text-neutral-900 hover:bg-[#c5ec45] transition">
                                                Unduh
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <p x-show="msg.sender_role === 'customer'"
                               class="text-[10px] text-violet-200 text-right mt-1 flex items-center justify-end gap-1">
                                <svg x-show="msg.pending" class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span x-text="msg.time_label"></span>
                            </p>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Input Form --}}
        <form @submit.prevent="sendMessage()" enctype="multipart/form-data"
              class="relative border-t border-slate-200 bg-white p-2.5 flex items-center gap-2 shrink-0">

            <input type="file" x-ref="fileInput" @change="pickFile($event)" class="hidden"
                   accept="image/jpeg,image/png,image/webp,application/pdf,application/zip,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain">

            <button type="button" @click="$refs.fileInput.click()" :disabled="sending"
                    class="shrink-0 w-9 h-9 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-100 transition"
                    aria-label="Lampirkan file">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13"/>
                </svg>
            </button>

            <input type="text"
                   x-model="draft"
                   :readonly="sending"
                   placeholder="Tulis pesan untuk admin..."
                   class="flex-1 min-w-0 bg-slate-100 rounded-full px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30">

            <button type="submit"
                    :disabled="sending || (draft.trim() === '' && !attachment)"
                    :class="(sending || (draft.trim() === '' && !attachment)) ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-[#6D28D9] hover:bg-[#5B21B6] text-white'"
                    class="shrink-0 w-9 h-9 rounded-full flex items-center justify-center transition">
                <svg x-show="sending" x-cloak class="w-4 h-4 animate-spin text-[#6D28D9]" fill="none" viewBox="0 0 24 24" aria-label="Mengirim">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <svg x-show="!sending" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z" />
                </svg>
            </button>

            <template x-if="attachment">
                <div class="absolute bottom-16 left-2 right-2 bg-violet-50 border border-violet-200 rounded-xl px-3 py-2 flex items-center gap-2 text-xs shadow">
                    <span class="truncate flex-1 text-slate-700" x-text="attachment.name"></span>
                    <button type="button" @click="clearAttachment()" class="text-red-500 font-bold shrink-0" aria-label="Hapus lampiran">✕</button>
                </div>
            </template>
        </form>
    </div>

    {{-- Modal Preview Gambar --}}
    <div x-show="previewOpen"
         x-cloak
         @keydown.escape.window="closePreview()"
         @click="if ($event.target === $el) closePreview()"
         class="fixed inset-0 z-[120] flex items-center justify-center p-3 sm:p-4 bg-black/80 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl flex flex-col overflow-hidden max-h-[90dvh]">
            <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-3 border-b border-slate-100 shrink-0">
                <p class="font-bold text-slate-900 text-sm truncate min-w-0 flex-1" x-text="previewName || 'Preview'"></p>
                <div class="flex items-center gap-2 shrink-0">
                    <a x-show="previewDownloadUrl"
                       :href="previewDownloadUrl"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#D5FC55] hover:bg-[#c5ec45] text-neutral-900 text-xs font-bold transition">
                        Unduh
                    </a>
                    <button type="button"
                            @click="closePreview()"
                            aria-label="Tutup preview"
                            class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="flex-1 min-h-0 flex items-center justify-center bg-slate-900/5 p-4 overflow-auto">
                <div x-show="previewLoading" class="py-12 text-xs text-slate-500">Memuat gambar...</div>
                <p x-show="previewError" x-text="previewError" class="py-12 text-xs text-rose-600"></p>
                <img x-show="!previewLoading && !previewError && previewSrc"
                     :src="previewSrc"
                     :alt="previewName"
                     class="max-w-full max-h-[75dvh] rounded-lg object-contain shadow-sm">
            </div>
        </div>
    </div>
</div>

<script>
    function customerSupportWidget() {
        return {
            open: false,
            sending: false,
            draft: '',
            unread: 0,
            conversationId: null,
            messages: [],
            localBotReplies: [],
            attachment: null,
            pollTimer: null,
            previewOpen: false,
            previewLoading: false,
            previewError: '',
            previewSrc: '',
            previewName: '',
            previewDownloadUrl: '',
            faqs: [
                {
                    q: 'Cara pesan & bayar?',
                    a: '1. Pilih layanan di Katalog Jasa.\n2. Isi form brief & lampirkan referensi.\n3. Lakukan pembayaran via QRIS dan unggah bukti transfer dalam 24 jam.'
                },
                {
                    q: 'Lama pengerjaan & revisi?',
                    a: 'Pengerjaan standar mengikuti estimasi paket (tersedia opsi Express untuk prioritas cepat). Setiap pesanan mendapat hingga 3x revisi gratis.'
                },
                {
                    q: 'Batalkan pesanan / refund?',
                    a: 'Pesanan yang belum dibayar bisa dibatalkan langsung di halaman Detail Pesanan. Untuk refund kendala desainer, tombol Ajukan Refund tersedia di Detail Pesanan.'
                },
            ],

            init() {
                this.fetchUnread();
                if (this.pollTimer) clearInterval(this.pollTimer);
                this.pollTimer = setInterval(() => {
                    if (this.open) {
                        this.fetchMessages(false);
                    } else {
                        this.fetchUnread();
                    }
                }, 6000);
            },

            toggle() {
                this.open = !this.open;
                if (this.open) {
                    this.unread = 0;
                    this.fetchMessages(true);
                }
            },

            askFaq(faq) {
                this.localBotReplies.push({ q: faq.q, a: faq.a });
                this.scrollToBottom();
            },

            pickFile(e) {
                const f = e.target.files[0];
                e.target.value = '';
                if (!f) return;

                const maxMb = 5;
                if (f.size > maxMb * 1024 * 1024) {
                    alert(`Ukuran file maksimal ${maxMb} MB.`);
                    return;
                }

                const allowed = [
                    'image/jpeg', 'image/png', 'image/webp',
                    'application/pdf', 'application/zip',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'text/plain',
                ];
                if (f.type && !allowed.includes(f.type)) {
                    alert('Format file tidak didukung.');
                    return;
                }

                this.attachment = f;
            },

            clearAttachment() {
                this.attachment = null;
            },

            async fetchUnread() {
                try {
                    const res = await fetch(@json(route('customer.support.unread-count')), {
                        headers: { Accept: 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.unread = Number(data.unread ?? 0);
                } catch {}
            },

            async fetchMessages(scroll = false) {
                if (this.sending) return; // jangan timpa bubble "Mengirim..."
                try {
                    const res = await fetch(@json(route('customer.support.messages')), {
                        headers: { Accept: 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const prevCount = this.messages.length;
                    this.conversationId = data.conversation_id;
                    this.messages = data.messages || [];
                    this.unread = 0;
                    this.bindEcho();
                    if (scroll || this.messages.length > prevCount) {
                        this.scrollToBottom();
                    }
                } catch {}
            },

            bindEcho() {
                if (!this.conversationId || !window.Echo || this._echoBound === this.conversationId) return;
                this._echoBound = this.conversationId;
                window.Echo.private(`support.${this.conversationId}`)
                    .listen('.support.message.sent', (e) => {
                        if (!this.messages.some(m => m.id === e.id)) {
                            // Event tidak membawa preview_url/download_url.
                            // Bangun URL dari id + route customer.
                            e.preview_url = e.has_attachment
                                ? @json(url('/customer/chat-admin/attachment')) + '/' + e.id + '/preview'
                                : null;
                            e.download_url = e.has_attachment
                                ? @json(url('/customer/chat-admin/attachment')) + '/' + e.id + '/download'
                                : null;

                            this.messages.push(e);
                            if (this.open) {
                                this.scrollToBottom();
                            } else if (e.sender_role !== 'customer') {
                                this.unread++;
                            }
                            if (e.sender_role !== 'customer') {
                                window.playNotificationSound?.();
                            }
                        }
                    });
            },

            async sendMessage() {
                const text = this.draft.trim();
                if ((!text && !this.attachment) || this.sending) return;

                const file = this.attachment;
                const tempId = 'pending-' + Date.now();

                // Kosongkan input langsung & tampilkan bubble "Mengirim..."
                this.sending = true;
                this.draft = '';
                this.clearAttachment();
                this.messages.push({
                    id: tempId,
                    pending: true,
                    sender_role: 'customer',
                    body: text || (file ? file.name : ''),
                    has_attachment: false,
                    time_label: 'Mengirim...',
                });
                this.scrollToBottom();

                const removePending = () => {
                    this.messages = this.messages.filter(m => m.id !== tempId);
                };

                try {
                    const fd = new FormData();
                    fd.append('body', text);
                    if (file) {
                        fd.append('attachment', file);
                    }

                    const res = await fetch(@json(route('customer.support.send')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                            Accept: 'application/json',
                        },
                        body: fd,
                    });

                    if (!res.ok) {
                        const err = await res.json().catch(() => ({}));
                        throw new Error(Object.values(err.errors ?? {}).flat()[0] ?? 'Pesan gagal dikirim. Coba lagi.');
                    }

                    const data = await res.json();
                    removePending();
                    if (data.message && !this.messages.some(m => m.id === data.message.id)) {
                        this.messages.push(data.message);
                    }
                    if (data.bot_reply && !this.messages.some(m => m.id === data.bot_reply.id)) {
                        this.messages.push(data.bot_reply);
                    }
                    this.scrollToBottom();
                } catch (e) {
                    // Gagal: kembalikan teks & lampiran supaya tidak hilang
                    removePending();
                    if (!this.draft) this.draft = text;
                    if (!this.attachment) this.attachment = file;
                    alert(e.message || 'Pesan gagal dikirim. Coba lagi.');
                } finally {
                    this.sending = false;
                }
            },

            scrollToBottom() {
                this.$nextTick(() => {
                    const box = this.$refs.messagesBox;
                    if (box) box.scrollTop = box.scrollHeight;
                });
            },

            async openPreview(previewUrl, downloadUrl, name) {
                this.previewOpen = true;
                this.previewLoading = true;
                this.previewError = '';
                this.previewSrc = '';
                this.previewName = name || 'Preview';
                this.previewDownloadUrl = downloadUrl || '';

                try {
                    const res = await fetch(previewUrl, { headers: { Accept: 'application/json' } });
                    const data = await res.json();
                    if (!res.ok || !data.url) {
                        this.previewError = data.error || 'Gagal memuat pratinjau gambar.';
                    } else {
                        this.previewSrc = data.url;
                        if (data.name) this.previewName = data.name;
                    }
                } catch {
                    this.previewError = 'Gagal memuat pratinjau gambar.';
                } finally {
                    this.previewLoading = false;
                }
            },

            closePreview() {
                this.previewOpen = false;
                this.previewSrc = '';
                this.previewError = '';
            },
        };
    }
</script>