@props(['ref', 'order'])

@php
    $imageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg'];
    $isImage = $ref->type === 'file' && in_array(strtolower($ref->mime_type ?? ''), $imageMimes);
@endphp

<div class="flex items-center justify-between gap-2 bg-slate-50 rounded-lg p-2 min-w-0 border border-slate-100 hover:border-[#6D28D9]/30 transition group">
    <div class="min-w-0 flex-1">
        @if ($ref->type === 'link')
            {{-- JIKA TIPE LINK (Google Drive, dll) --}}
            <a href="{{ $ref->external_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-[#6D28D9] hover:underline truncate block">
                {{ $ref->external_url }}
            </a>
        @else
            @if ($isImage)
                <button type="button"
                        onclick="previewImage(
                            '{{ route('designer.pekerjaan.reference.preview', ['order' => $order->id, 'reference' => $ref->id]) }}',
                            '{{ route('designer.pekerjaan.reference.download', ['order' => $order->id, 'reference' => $ref->id]) }}',
                            '{{ addslashes($ref->file_name ?? 'Gambar') }}'
                        )"
                        class="text-xs font-semibold text-slate-800 hover:text-[#6D28D9] truncate text-left block w-full">
                    {{ $ref->file_name ?? 'File' }}
                </button>
            @else
                <a href="{{ route('designer.pekerjaan.reference.download', ['order' => $order->id, 'reference' => $ref->id]) }}"
                   class="text-xs font-semibold text-slate-800 hover:text-[#6D28D9] truncate block" title="Unduh {{ $ref->file_name }}">
                    {{ $ref->file_name ?? 'File' }}
                </a>
            @endif
        @endif
    </div>

    @if ($ref->type === 'file' && $ref->file_url)
        <div class="flex items-center gap-1 shrink-0 ml-2">
            @if ($isImage)
                <button type="button"
                        onclick="previewImage(
                            '{{ route('designer.pekerjaan.reference.preview', ['order' => $order->id, 'reference' => $ref->id]) }}',
                            '{{ route('designer.pekerjaan.reference.download', ['order' => $order->id, 'reference' => $ref->id]) }}',
                            '{{ addslashes($ref->file_name ?? 'Gambar') }}'
                        )"
                        class="w-9 h-9 lg:w-auto lg:h-auto flex items-center justify-center rounded-lg hover:bg-violet-50 lg:hover:bg-transparent text-slate-400 hover:text-[#6D28D9] transition"
                        title="Lihat gambar">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </button>
            @endif

            <a href="{{ route('designer.pekerjaan.reference.download', ['order' => $order->id, 'reference' => $ref->id]) }}"
               class="w-9 h-9 lg:w-auto lg:h-auto flex items-center justify-center rounded-lg hover:bg-violet-50 lg:hover:bg-transparent text-slate-400 hover:text-[#6D28D9] transition"
               title="Unduh file">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                </svg>
            </a>
        </div>
    @elseif ($ref->type === 'link')
        <div class="shrink-0 ml-2">
            <a href="{{ $ref->external_url }}" target="_blank" rel="noopener noreferrer" class="w-9 h-9 lg:w-auto lg:h-auto flex items-center justify-center rounded-lg text-slate-400 hover:text-[#6D28D9] transition" title="Buka tautan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
            </a>
        </div>
    @endif
</div>