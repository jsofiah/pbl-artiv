@php
    $itemName = (string) ($item->{$tabConfig['name_column']} ?? 'Item');
    $confirmMessage = \Illuminate\Support\Js::from("Data \"{$itemName}\" akan dihapus permanen dan tidak dapat dikembalikan.");
    $isFull = $fullWidth ?? false;
@endphp

<div class="flex items-center {{ $isFull ? 'gap-2 w-full' : 'justify-end gap-2' }}">
    @if (! ($isSelfDeleted ?? false))
        <form method="POST"
              action="{{ route('admin.keranjang-arsip.pulihkan', ['tab' => $tab, 'id' => $item->id]) }}"
              class="{{ $isFull ? 'flex-1' : 'inline' }}">
            @csrf
            <button type="submit"
                    class="{{ $isFull ? 'w-full' : '' }} px-3.5 py-1.5 bg-white border border-slate-200 hover:border-[#6D28D9] hover:text-[#6D28D9] text-slate-700 font-semibold text-xs rounded-full transition inline-flex items-center justify-center gap-1.5 shadow-sm">
                Pulihkan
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
                class="{{ $isFull ? 'w-full' : '' }} px-3.5 py-1.5 bg-white border border-slate-200 hover:border-rose-300 hover:text-rose-600 text-slate-700 font-semibold text-xs rounded-full transition inline-flex items-center justify-center gap-1.5 shadow-sm">
            Hapus Permanen
        </button>
    </form>
</div>
