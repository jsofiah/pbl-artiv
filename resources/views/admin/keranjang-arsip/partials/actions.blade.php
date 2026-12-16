@php
    $itemName = (string) ($item->{$tabConfig['name_column']} ?? 'Item');
    $restoreMessage = \Illuminate\Support\Js::from("Data \"{$itemName}\" akan dipulihkan kembali ke daftar aktif.");
    $confirmMessage = \Illuminate\Support\Js::from("Data \"{$itemName}\" akan dihapus permanen dan tidak dapat dikembalikan.");
    $isFull = $fullWidth ?? false;
@endphp

<div class="flex items-center {{ $isFull ? 'gap-2 w-full' : 'justify-end gap-2' }}">
    @if (! ($isSelfDeleted ?? false))
        <form id="pulihkan-{{ $tab }}-{{ $item->id }}"
              method="POST"
              action="{{ route('admin.keranjang-arsip.pulihkan', ['tab' => $tab, 'id' => $item->id]) }}"
              class="{{ $isFull ? 'flex-1' : 'inline' }}">
            @csrf
            <button type="button"
                    onclick="window.appConfirm({{ $restoreMessage }}, () => document.getElementById('pulihkan-{{ $tab }}-{{ $item->id }}').submit(), { title: 'Pulihkan Data?', okText: 'Ya, Pulihkan', cancelText: 'Batal', variant: 'primary' })"
                    class="{{ $isFull ? 'w-full' : '' }} px-3.5 py-1.5 bg-white border border-slate-200 hover:bg-violet-50 hover:border-[#6D28D9] hover:text-[#6D28D9] text-slate-700 font-semibold text-xs rounded-full transition inline-flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/>
                </svg>
                <span>Pulihkan</span>
            </button>
        </form>
    @endif

    <form id="hapus-permanen-{{ $tab }}-{{ $item->id }}"
          method="POST"
          action="{{ route('admin.keranjang-arsip.hapus-permanen', ['tab' => $tab, 'id' => $item->id]) }}"
          class="{{ $isFull ? 'flex-1' : 'inline' }}">
        @csrf
        @method('DELETE')
        <button type="button"
                onclick="window.appConfirm({{ $confirmMessage }}, () => document.getElementById('hapus-permanen-{{ $tab }}-{{ $item->id }}').submit(), { title: 'Hapus Permanen?', okText: 'Ya, Hapus Permanen', cancelText: 'Batal', variant: 'danger' })"
                class="{{ $isFull ? 'w-full' : '' }} px-3.5 py-1.5 bg-red-50 border border-red-200 text-red-600 hover:bg-red-600 hover:border-red-600 hover:text-white font-semibold text-xs rounded-full transition inline-flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
            <span>Hapus Permanen</span>
        </button>
    </form>
</div>
