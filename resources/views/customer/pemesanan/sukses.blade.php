@extends('layouts.customer')

@php
    // Pindahkan ke atas supaya @section('title') bisa membacanya
    $isVerified      = $payment && $payment->isSuccess();
    $isRejected      = $payment && $payment->status === \App\Models\Payment::STATUS_GAGAL;
    $orderStatusLabel = \App\Models\Order::STATUS_LABELS[$order->status] ?? $order->status;
@endphp

@section('title', $isRejected ? 'Pembayaran Ditolak' : ($isVerified ? 'Pembayaran Terverifikasi' : 'Menunggu Verifikasi Pembayaran'))

@section('content')
    <div class="max-w-4xl mx-auto px-0 sm:px-6 lg:px-8 py-4 lg:py-8 w-full">

        <div class="mb-6 text-center sm:text-left">
            <span class="text-xs font-bold tracking-wider uppercase
                {{ $isRejected ? 'text-rose-600' : ($isVerified ? 'text-emerald-600' : 'text-[#745BB8]') }}">
                {{ $isRejected ? 'Tahap Selesai • Pesanan Dibatalkan' : ($isVerified ? 'Tahap Selesai • Pembayaran Terverifikasi' : 'Tahap Selesai • Verifikasi Pembayaran') }}
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold text-neutral-900 mt-1">
                {{ $isRejected ? 'Pembayaran Ditolak' : ($isVerified ? 'Pembayaran Berhasil Diverifikasi' : 'Pembayaran Sedang Diproses') }}
            </h1>
            <p class="text-sm text-neutral-600 mt-1">
                @if($isRejected)
                    Bukti pembayaran Anda ditolak oleh admin dan pesanan ini telah dibatalkan.
                @elseif($isVerified)
                    Pembayaran Anda telah dikonfirmasi oleh admin. Pesanan akan segera diproses oleh designer.
                @else
                    Bukti transfer Anda telah diterima dan sedang dalam pengecekan oleh tim admin kami.
                @endif
            </p>
        </div>

        <!-- Card Utama Status Pembayaran -->
        <div class="bg-white rounded-3xl shadow-sm border border-neutral-200/80 p-4 sm:p-6 lg:p-8 space-y-6">

            <!-- Badge Status -->
            @if($isRejected)
                <div class="flex flex-col items-center justify-center text-center py-6 bg-rose-50/70 border border-rose-200/70 rounded-2xl p-6">
                    <div class="w-16 h-16 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mb-3 shadow-inner">
                        <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                  d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h2 class="text-lg font-bold text-rose-900">Pembayaran Ditolak</h2>
                    <p class="text-xs sm:text-sm text-rose-700 max-w-md mt-1">
                        @if($order->isCancelled())
                            Pesanan ini telah dibatalkan karena bukti pembayaran tidak dapat diverifikasi.
                            Silakan buat pesanan baru atau hubungi admin jika Anda merasa ini sebuah kesalahan.
                        @else
                            Silakan hubungi admin kami untuk informasi lebih lanjut mengenai penolakan ini.
                        @endif
                    </p>
                </div>
            @elseif($isVerified)
                <div class="flex flex-col items-center justify-center text-center py-6 bg-emerald-50/70 border border-emerald-200/70 rounded-2xl p-6">
                    <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3 shadow-inner">
                        <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h2 class="text-lg font-bold text-emerald-900">Pembayaran Terverifikasi</h2>
                    <p class="text-xs sm:text-sm text-emerald-700 max-w-md mt-1">
                        Terima kasih! Pembayaran Anda sudah dikonfirmasi. Pesanan Anda sekarang masuk ke antrean designer dan bisa dipantau melalui menu Pesanan Saya.
                    </p>
                </div>
            @else
                <div class="flex flex-col items-center justify-center text-center py-6 bg-amber-50/60 border border-amber-200/60 rounded-2xl p-6">
                    <div class="w-16 h-16 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mb-3 shadow-inner">
                        <svg class="w-8 h-8 animate-spin-slow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h2 class="text-lg font-bold text-amber-900">Menunggu Verifikasi Admin</h2>
                    <p class="text-xs sm:text-sm text-amber-700 max-w-md mt-1">
                        Biasanya proses verifikasi memakan waktu 10 hingga 30 menit pada jam operasional. Status pesanan Anda akan diperbarui otomatis setelah dikonfirmasi.
                    </p>
                </div>
            @endif

            <!-- Detail Ringkasan Pesanan & Pembayaran -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                <!-- Info Pesanan -->
                <div class="bg-neutral-50/50 border border-neutral-100 rounded-2xl p-4 sm:p-5 space-y-3">
                    <h3 class="text-xs font-bold text-neutral-500 uppercase tracking-wider">Detail Pesanan</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between gap-2 flex-wrap">
                            <span class="text-neutral-600">Kode Pesanan:</span>
                            <span class="font-semibold text-neutral-900">{{ $order->order_code }}</span>
                        </div>
                        <div class="flex justify-between gap-2 flex-wrap">
                            <span class="text-neutral-600">Total Tagihan:</span>
                            <span class="font-bold text-[#745BB8]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center gap-2 flex-wrap">
                            <span class="text-neutral-600">Status Order:</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase
                                {{ $isRejected || $order->isCancelled()
                                    ? 'bg-rose-100 text-rose-800'
                                    : ($isVerified
                                        ? 'bg-emerald-100 text-emerald-800'
                                        : 'bg-amber-100 text-amber-800') }}">
                                {{ $orderStatusLabel }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Info Pembayaran yang Diunggah -->
                <div class="bg-neutral-50/50 border border-neutral-100 rounded-2xl p-4 sm:p-5 space-y-3">
                    <h3 class="text-xs font-bold text-neutral-500 uppercase tracking-wider">Informasi Transfer</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between gap-2 flex-wrap">
                            <span class="text-neutral-600">Metode:</span>
                            <span class="font-semibold text-neutral-900">{{ $payment?->method ?? 'QRIS' }}</span>
                        </div>
                        <div class="flex justify-between gap-2 flex-wrap">
                            <span class="text-neutral-600">Waktu Unggah:</span>
                            <span class="font-medium text-neutral-900">{{ $payment?->created_at?->format('d M Y, H:i') ?? '-' }}</span>
                        </div>

                        @if($isVerified && $payment?->paid_at)
                            <div class="flex justify-between gap-2 flex-wrap">
                                <span class="text-neutral-600">Waktu Verifikasi:</span>
                                <span class="font-medium text-neutral-900">{{ $payment->paid_at->format('d M Y, H:i') }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between items-center gap-2 flex-wrap">
                            <span class="text-neutral-600">Status Pembayaran:</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase
                                {{ $isRejected ? 'bg-rose-100 text-rose-800' : ($isVerified ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $payment?->status ?? 'Pending' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informasi Bantuan / Catatan -->
            <div class="rounded-xl p-4 flex items-center gap-3 text-xs sm:text-sm font-medium border
                {{ $isRejected
                    ? 'bg-rose-50 border-rose-200/70 text-rose-700'
                    : ($isVerified
                        ? 'bg-emerald-50 border-emerald-200/70 text-emerald-700'
                        : 'bg-[#745BB8]/5 border-[#745BB8]/15 text-[#745BB8]') }}">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>
                    @if($isRejected)
                        Pesanan telah dibatalkan. Silakan buat pesanan baru jika ingin melanjutkan.
                    @elseif($isVerified)
                        Pesanan Anda sedang diproses. Pantau progresnya secara berkala di menu Pesanan Saya.
                    @else
                        Anda dapat memantau progres pesanan secara berkala melalui menu Pesanan Saya.
                    @endif
                </span>
            </div>

            <!-- Tombol Aksi Navigasi -->
            <div class="flex flex-col sm:flex-row items-center justify-end gap-3 pt-4 border-t border-neutral-100">
                <a href="{{ route('customer.pesanan') }}"
                   class="w-full sm:w-auto px-8 py-3.5 {{ $isRejected ? 'bg-neutral-200 hover:bg-neutral-300 text-neutral-800' : 'bg-[#D5FC55] hover:bg-[#c5ec45] text-neutral-950' }} font-bold text-sm rounded-2xl shadow-sm transition text-center flex items-center justify-center gap-2">
                    <span>Menu Pesanan Saya</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                    </svg>
                </a>
            </div>

        </div>
    </div>
@endsection