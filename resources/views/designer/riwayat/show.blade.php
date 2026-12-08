@extends('layouts.designer')

@section('title', 'Detail Riwayat Pekerjaan')

@php
    $review   = $order->review;
    $customer = $order->customer;
    $avatar   = $customer?->avatar_url ? \App\Helpers\R2Helper::url($customer->avatar_url) : null;
    $inisial  = mb_strtoupper(mb_substr(trim($customer->full_name ?? 'C'), 0, 1));

    $hasil = $order->deliverables->firstWhere('status', \App\Models\Deliverable::STATUS_APPROVED)
             ?? $order->deliverables->sortByDesc('created_at')->first();
    // File hasil = lampiran pada pesan chat yang terhubung ke deliverable
    $filesHasil = $hasil?->message?->attachments ?? collect();

    // ---------- Ringkasan ----------
    $split      = $order->split;
    $pendapatan = $split->designer_earning ?? 0;
    $komisi     = $split ? rtrim(rtrim(number_format((float) $split->commission_rate, 2, ',', '.'), '0'), ',') : null;

    $mulai   = $order->assigned_at ?? $order->created_at;
    $selesai = $order->completed_at;
    $durasi  = '-';
    if ($mulai && $selesai && $selesai->greaterThanOrEqualTo($mulai)) {
        $d      = $mulai->diff($selesai);
        $bagian = [];
        if ($d->days > 0) $bagian[] = $d->days . ' hari';
        if ($d->h > 0)    $bagian[] = $d->h . ' jam';
        if ($d->i > 0)    $bagian[] = $d->i . ' menit';
        $durasi = $bagian ? implode(' ', array_slice($bagian, 0, 2)) : 'Kurang dari 1 menit';
    }

    // ---------- Chip pada kartu ulasan ----------
    // Aspek yang dipilih customer + fakta dari data order (bukan pilihan customer)
    $aspekDipilih = collect((array) ($review->aspects ?? []));
    $chips = $aspekDipilih->map(fn ($k) => \App\Models\Review::ASPECTS[$k]['label'] ?? null)->filter()->values();
    if (! $aspekDipilih->contains('tepat_waktu') && $order->deadline && $order->completed_at && $order->completed_at->lte($order->deadline)) {
        $chips->push('Tepat waktu');
    }
    if ((int) $order->revision_count === 0) {
        $chips->push('Tanpa revisi');
    }

    // ---------- Linimasa ----------
    // Dari timestamp yang ada di tabel orders & deliverables
    $timeline = collect([
        ['judul' => 'Pesanan dibuat',           'waktu' => $order->created_at],
        ['judul' => 'Kamu mengambil pekerjaan', 'waktu' => $order->assigned_at],
    ]);
    foreach ($order->deliverables->sortBy('created_at')->values() as $i => $dv) {
        $timeline->push(['judul' => $i === 0 ? 'Hasil pertama dikirim' : 'Hasil revisi dikirim', 'waktu' => $dv->created_at]);
        if ($dv->approved_at) {
            $timeline->push(['judul' => 'Customer menyetujui hasil', 'waktu' => $dv->approved_at]);
        }
    }
    $timeline->push(['judul' => 'Pesanan selesai', 'waktu' => $order->completed_at]);
    $timeline = $timeline->filter(fn ($t) => $t['waktu'])->sortBy('waktu')->values();

    // Kalau order punya log, pakai log asli (lebih lengkap dari timestamp di atas)
    if ($order->logs->isNotEmpty()) {
        $timeline = $order->logs->sortBy('created_at')->values()->map(fn ($l) => [
            'judul'   => \Illuminate\Support\Str::ucfirst(mb_strtolower(
                \App\Models\Order::STATUS_LABELS[$l->status] ?? str_replace('_', ' ', $l->action)
            )),
            'catatan' => $l->note,
            'waktu'   => $l->created_at,
        ]);
    }

    $star = fn ($cls) => '<svg class="'.$cls.'" viewBox="0 0 20 20" fill="currentColor"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.8 4.8 17.6l1-5.8L1.5 7.7l5.9-.9L10 1.5z"/></svg>';
@endphp

@section('content')
<div class="space-y-5 ">

    {{-- Kembali + judul halaman --}}
    <div>
        {{-- [RESPONSIVE] tap target minimal 40px di mobile & skala heading --}}
        <a href="{{ route('designer.riwayat') }}"
           class="mb-4 inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-2.5 lg:py-2 text-sm text-ink transition hover:border-lime hover:bg-lime min-h-[40px] lg:min-h-0">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12l7.5-7.5M3 12h18"/>
            </svg>
            Kembali ke Riwayat Pekerjaan
        </a>

        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-ink">Detail Riwayat Pekerjaan</h1>
        <p class="mt-1.5 text-sm text-muted">Informasi lengkap mengenai hasil pekerjaan yang telah diselesaikan.</p>
    </div>

    {{-- Ringkasan pekerjaan --}}
    <section class="rounded-3xl border border-line bg-white p-4 sm:p-8">
        <span class="inline-block rounded-full bg-lime px-3 py-1 text-xs font-bold text-ink">Selesai</span>

        <h2 class="mt-4 text-2xl sm:text-3xl font-extrabold tracking-tight text-ink md:text-4xl break-words">{{ $order->product->name ?? 'Pekerjaan' }}</h2>
        <p class="mt-3 text-sm text-ink">Kode <span class="font-bold">#{{ $order->order_code }}</span></p>
        <p class="mt-1 text-sm text-muted">Hasil dan penilaian untuk pekerjaan yang sudah kamu selesaikan.</p>

        <div class="mt-6 grid gap-5 border-t border-line pt-6 sm:grid-cols-3 sm:gap-0 sm:divide-x sm:divide-line">
            {{-- Pendapatan --}}
            <div class="flex items-center gap-4 sm:pr-6">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-lime text-ink">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-xs text-muted">Pendapatan</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-ink">Rp {{ number_format($pendapatan, 0, ',', '.') }}</p>
                    <p class="text-xs text-muted">{{ $komisi !== null ? "Setelah komisi platform {$komisi}%" : 'Belum ada data pembagian' }}</p>
                </div>
            </div>

            {{-- Jumlah produk --}}
            <div class="flex items-center gap-4 sm:px-6">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-xs text-muted">Jumlah produk</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-ink">{{ $order->quantity ?? 1 }} pcs</p>
                    <p class="text-xs text-muted">Dipesan customer</p>
                </div>
            </div>

            {{-- Durasi pengerjaan --}}
            <div class="flex items-center gap-4 sm:pl-6">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-xs text-muted">Durasi pengerjaan</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-ink">{{ $durasi }}</p>
                    <p class="text-xs text-muted">
                        Mulai {{ $mulai?->format('H:i') ?? '-' }} · Selesai {{ $selesai?->format('H:i') ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-[1.2fr_1fr]">

        {{-- ================= Kolom kiri ================= --}}
        <div class="space-y-5 min-w-0">

            {{-- Ulasan customer --}}
            <section class="rounded-3xl border border-line bg-white p-4 sm:p-6">
                <h2 class="text-center text-xl font-bold text-ink">Ulasan customer</h2>

                @if ($review)
                    <div class="mt-4 text-center">
                        <p class="text-5xl sm:text-6xl font-extrabold leading-none text-ink">
                            {{ number_format($review->rating, 1) }}<span class="ml-1 text-base font-medium text-muted">/ 5</span>
                        </p>
                        <div class="mt-3 flex justify-center gap-1">
                            @for ($i = 1; $i <= 5; $i++)
                                {!! $star('h-5 w-5 ' . ($i <= $review->rating ? 'text-primary' : 'text-line')) !!}
                            @endfor
                        </div>
                    </div>

                    <div class="mt-5 flex items-center gap-3 border-y border-line py-4">
                        @if ($avatar)
                            <img src="{{ $avatar }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                        @else
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold text-white">{{ $inisial }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $customer->full_name ?? 'Customer' }}</p>
                            <p class="text-xs text-muted">{{ $review->created_at?->translatedFormat('d M Y') }}</p>
                        </div>
                    </div>

                    <p class="mt-5 whitespace-pre-line break-words px-2 text-center text-sm italic leading-relaxed text-muted">
                        {{ $review->comment ?: 'Customer tidak menulis komentar.' }}
                    </p>

                    @if ($chips->isNotEmpty())
                        <div class="mt-5 flex flex-wrap justify-center gap-2">
                            @foreach ($chips as $chip)
                                <span class="rounded-full bg-lime px-3 py-1 text-xs font-semibold text-ink">{{ $chip }}</span>
                            @endforeach
                        </div>
                    @endif
                @else
                    <p class="mt-6 rounded-2xl bg-artiv-bg p-5 text-center text-sm text-muted">
                        Customer belum memberikan ulasan untuk pekerjaan ini.
                    </p>
                @endif
            </section>

            {{-- Informasi pekerjaan --}}
            <section class="rounded-3xl border border-line bg-white p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                    <h2 class="text-xl font-bold text-ink">Informasi pekerjaan</h2>
                    <span class="text-xs text-muted">Hanya lihat</span>
                </div>

                {{-- [RESPONSIVE] 1 kolom di mobile agar teks panjang tidak terhimpit --}}
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 sm:gap-y-5 text-sm">
                    <div><dt class="text-xs text-muted">Kode pesanan</dt><dd class="mt-0.5 font-semibold text-ink">{{ $order->order_code }}</dd></div>
                    <div><dt class="text-xs text-muted">Layanan</dt><dd class="mt-0.5 font-semibold text-ink">{{ $order->product->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-muted">Paket</dt><dd class="mt-0.5 font-semibold text-ink">{{ $order->productTier->name ?? 'Tanpa paket' }}</dd></div>
                    <div><dt class="text-xs text-muted">Customer</dt><dd class="mt-0.5 font-semibold text-ink">{{ $customer->full_name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-muted">Deadline</dt><dd class="mt-0.5 font-semibold text-ink">{{ $order->deadline?->translatedFormat('d M Y') ?? '-' }}</dd></div>
                    <div>
                        <dt class="text-xs text-muted">Jumlah revisi</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ (int) $order->revision_count === 0 ? 'Tidak ada revisi' : $order->revision_count . '× revisi' }}</dd>
                    </div>
                </dl>

                <p class="mt-6 text-xs text-muted">Brief customer</p>
                <div class="mt-2 whitespace-pre-line break-words border-l-4 border-primary bg-primary/10 px-4 py-3 text-sm text-ink">{{ $order->brief_note ? \App\Helpers\TextHelper::linkify($order->brief_note) : 'Customer tidak menulis brief.' }}</div>

                <p class="mt-6 text-xs text-muted">Lampiran dan referensi customer</p>
                <div class="mt-2 space-y-3">
                    @forelse ($order->references as $ref)
                        {{-- [RESPONSIVE] wrap tombol aksi lampiran di mobile dengan tap area memadai --}}
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 rounded-2xl bg-primary/10 p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-primary">
                                @if ($ref->isLink())
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/></svg>
                                @else
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                @endif
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="break-all text-sm font-semibold text-ink">
                                    {{ $ref->isLink() ? $ref->external_url : ($ref->file_name ?: 'Referensi ' . $loop->iteration) }}
                                </p>
                                @if ($ref->note)
                                    <p class="truncate text-xs text-muted">{{ $ref->note }}</p>
                                @elseif ($ref->isFile() && $ref->file_size)
                                    <p class="text-xs text-muted">{{ number_format($ref->file_size / 1024, 0) }} KB</p>
                                @endif
                            </div>

                            @if ($ref->isLink())
                                <a href="{{ $ref->external_url }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-bold text-ink transition hover:bg-lime w-full sm:w-auto min-h-[40px] sm:min-h-0">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6M10 14L20 4M20 14v6H4V4h6"/></svg>
                                    Kunjungi
                                </a>
                            @else
                                <a href="{{ route('designer.pekerjaan.reference.download', [$order, $ref]) }}"
                                   class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-bold text-ink transition hover:bg-lime w-full sm:w-auto min-h-[40px] sm:min-h-0">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
                                    Unduh
                                </a>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-2xl bg-artiv-bg p-4 text-sm text-muted">Tidak ada lampiran.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- ================= Kolom kanan ================= --}}
        {{-- [RESPONSIVE] min-w-0 mencegah kolom kanan mendorong lebar grid --}}
        <div class="space-y-5 min-w-0">

            {{-- Riwayat status pesanan --}}
            <section class="rounded-3xl border border-line bg-white p-4 sm:p-6">
                <h2 class="text-xl font-bold text-ink">Riwayat status pesanan</h2>
                <p class="mt-1 text-sm text-muted">Dari order dibuat sampai disetujui customer.</p>

                <ol class="mt-6">
                    @foreach ($timeline as $t)
                        <li class="relative pl-10 {{ $loop->last ? '' : 'pb-6' }}">
                            @unless ($loop->last)
                                <span class="absolute left-[11px] top-7 bottom-0 w-0.5 bg-line"></span>
                            @endunless
                            <span class="absolute left-0 top-0.5 h-6 w-6 rounded-full border-[3px] border-primary {{ $loop->last ? 'bg-lime' : 'bg-white' }}"></span>

                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold text-ink">{{ $t['judul'] }}</p>
                                <span class="rounded-full bg-primary/10 px-2.5 py-0.5 text-[11px] font-medium text-muted">
                                    {{ $t['waktu']->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                            @if (!empty($t['catatan']))
                                <p class="mt-1.5 text-sm leading-relaxed text-muted break-words">{{ $t['catatan'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Hasil akhir pekerjaan --}}
            <section class="rounded-3xl border border-line bg-white p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <h2 class="text-lg font-bold text-ink">Hasil Akhir Pekerjaan</h2>
                    </div>
                    <span class="shrink-0 whitespace-nowrap rounded-full bg-lime px-3 py-1 text-[11px] font-bold text-ink">Final Approved</span>
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($filesHasil as $file)
                        {{-- [RESPONSIVE] wrap tombol unduh di layar kecil --}}
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 rounded-2xl bg-artiv-bg p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-line bg-white text-muted">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="break-all line-clamp-2 text-sm font-semibold text-ink" title="{{ $file->file_name }}">
                                    {{ $file->file_name }}
                                </p>
                                <p class="text-[11px] text-muted">
                                    {{ $file->humanSize() }}
                                    @if ($hasil?->approved_at) · disetujui {{ $hasil->approved_at->translatedFormat('d M Y, H:i') }} @endif
                                </p>
                            </div>
                            <a href="{{ route('designer.riwayat.hasil.download', [$order, $file]) }}"
                               class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-full bg-lime px-4 py-2 text-xs font-bold text-ink transition hover:bg-lime-hover w-full sm:w-auto min-h-[40px] sm:min-h-0">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
                                Unduh
                            </a>
                        </div>
                    @empty
                        <p class="rounded-2xl bg-artiv-bg p-4 text-sm text-muted">Belum ada file hasil yang tercatat untuk pekerjaan ini.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection