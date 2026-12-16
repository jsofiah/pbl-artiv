<div id="app-confirm-modal" class="hidden fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-xl space-y-4 text-center max-h-[90dvh] overflow-y-auto">
        <div id="app-confirm-icon" class="w-14 h-14 rounded-full bg-red-50 text-red-500 flex items-center justify-center mx-auto text-2xl font-bold">
            !
        </div>

        <div>
            <h3 id="app-confirm-title" class="text-lg font-bold text-slate-900">Konfirmasi</h3>
            <p id="app-confirm-message" class="text-sm text-slate-500 mt-1 leading-relaxed"></p>
        </div>

        <div class="flex items-center justify-center gap-2 pt-2">
            <button type="button" id="app-confirm-cancel"
                    class="w-1/2 py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-full transition whitespace-nowrap">
                Batal
            </button>
            <button type="button" id="app-confirm-ok"
                    class="w-1/2 py-2.5 px-4 text-white text-sm font-semibold bg-red-600 hover:bg-red-700 rounded-full transition whitespace-nowrap">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

<script>
window.appConfirm = function (message, onConfirm, options = {}) {
    const modal   = document.getElementById('app-confirm-modal');
    const title   = document.getElementById('app-confirm-title');
    const msgEl   = document.getElementById('app-confirm-message');
    const iconEl  = document.getElementById('app-confirm-icon');
    const okBtn   = document.getElementById('app-confirm-ok');
    const cancel  = document.getElementById('app-confirm-cancel');

    if (!modal) return;

    title.textContent = options.title || 'Konfirmasi';
    msgEl.textContent = message;
    okBtn.textContent = options.okText || 'Ya, Lanjutkan';
    cancel.textContent = options.cancelText || 'Batal';

    const variant = options.variant || 'danger';
    const variants = {
        danger:  { bg: 'bg-red-600 hover:bg-red-700',         icon: 'bg-red-50 text-red-500' },
        primary: { bg: 'bg-[#6D28D9] hover:bg-[#5B21B6]',     icon: 'bg-violet-50 text-[#6D28D9]' },
        success: { bg: 'bg-emerald-600 hover:bg-emerald-700', icon: 'bg-emerald-50 text-emerald-600' },
    };
    const v = variants[variant] || variants.danger;

    okBtn.className = `w-1/2 py-2.5 px-4 text-white text-sm font-semibold rounded-full transition whitespace-nowrap ${v.bg}`;
    iconEl.className = `w-14 h-14 rounded-full flex items-center justify-center mx-auto text-2xl font-bold ${v.icon}`;

    modal.classList.remove('hidden');

    const newOk = okBtn.cloneNode(true);
    okBtn.parentNode.replaceChild(newOk, okBtn);
    const newCancel = cancel.cloneNode(true);
    cancel.parentNode.replaceChild(newCancel, cancel);

    newOk.addEventListener('click', () => {
        modal.classList.add('hidden');
        if (typeof onConfirm === 'function') onConfirm();
    });
    newCancel.addEventListener('click', () => {
        modal.classList.add('hidden');
    });

    modal.onclick = (e) => {
        if (e.target === modal) modal.classList.add('hidden');
    };
};

window.appAlert = function (message, options = {}) {
    window.appConfirm(message, null, {
        ...options,
        title: options.title || 'Informasi',
        okText: options.okText || 'Mengerti',
        cancelText: 'Tutup',
        variant: options.variant || 'primary',
    });
};
</script>