<template x-teleport="body">
    <div id="delete-keyword-modal"
         x-show="showDeleteModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="showDeleteModal = false"
         class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
         style="display: none;">

        <div @click.away="showDeleteModal = false"
             class="bg-white rounded-3xl max-w-sm w-full p-5 sm:p-6 shadow-xl space-y-4 text-center max-h-[90dvh] overflow-y-auto">
            <div class="w-14 h-14 rounded-full bg-red-50 text-red-500 flex items-center justify-center mx-auto text-2xl font-bold">
                !
            </div>

            <div>
                <h3 class="text-lg font-bold text-slate-900">Hapus Keyword Blacklist?</h3>
                <p class="text-sm text-slate-500 mt-1">
                    Keyword
                    <span class="font-bold text-slate-800" x-text="'&ldquo;' + deleteKeywordName + '&rdquo;'"></span>
                    akan dipindahkan ke Keranjang Arsip.
                </p>
            </div>

            <form :action="deleteActionUrl" method="POST" class="flex items-center justify-center gap-2 pt-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="showDeleteModal = false"
                        class="w-1/2 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-full transition whitespace-nowrap">
                    Batal
                </button>
                <button type="submit"
                        class="w-1/2 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-full transition whitespace-nowrap">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</template>
