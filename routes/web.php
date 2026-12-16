<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\TermsController;
use App\Http\Controllers\Customer\BerandaController;
use App\Http\Controllers\Customer\PemesananController;
use App\Http\Controllers\Customer\PembayaranController;
use App\Http\Controllers\Customer\PesananController;
use App\Http\Controllers\Customer\GalleryController;
use App\Http\Controllers\Designer\DashboardController;
use App\Http\Controllers\Designer\JobPoolController;
use App\Http\Controllers\Designer\PekerjaanController;
use App\Http\Controllers\Designer\RiwayatPekerjaanController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\KatalogController;
use App\Http\Controllers\Admin\ProductTierController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\AdminGalleryController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Middleware\Customer\EnsureOrderCanBePaid;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\ManajemenFileController;
use App\Http\Controllers\Admin\HargaExpressController;
use App\Http\Controllers\Admin\KeranjangArsipController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\SupportChatController as AdminSupportChatController;
use App\Http\Controllers\Customer\SupportChatController as CustomerSupportChatController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\SidebarBadgeController;
use App\Http\Middleware\MarkSidebarMenuRead;

Route::get('/', function () {
    if (!Auth::check()) {
        return redirect()->route('customer.beranda');
    }

    return match (Auth::user()->role) {
        'admin'    => redirect()->route('admin.dashboard'),
        'designer' => redirect()->route('designer.dashboard'),
        default    => redirect()->route('customer.beranda'),
    };
});

Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.login');
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);


// ============ CUSTOMER (bisa diakses guest) ============
Route::prefix('customer')->name('customer.')->group(function () {
    // Halaman publik
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
    Route::get('/katalog', [BerandaController::class, 'katalog'])->name('katalog');
    Route::get('/katalog/{product}', [BerandaController::class, 'detailKatalog'])->name('katalog.detail');
    Route::get('/galeri', [GalleryController::class, 'index'])->name('galeri');

    // Halaman wajib login + role customer
    Route::middleware(['auth', 'role:customer'])->group(function () {
        Route::get('/pesanan', [BerandaController::class, 'pesanan'])->name('pesanan');
        Route::get('/pesanan/{order}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::post('/pesanan/{order}/batalkan', [PesananController::class, 'batalkan'])->name('pesanan.batalkan');
        Route::post('/pesanan/{order}/pesan', [PesananController::class, 'kirimPesan'])->name('pesanan.kirimPesan');

        Route::get('/pesanan/{order}/reference/{reference}/download', [PesananController::class, 'downloadReference'])
            ->name('pesanan.reference.download');

        Route::get('/pesanan/{order}/attachment/{attachment}/download', [PesananController::class, 'downloadAttachment'])
            ->name('pesanan.attachment.download');

        Route::get('/pesanan/{order}/reference/{reference}/preview', [PesananController::class, 'previewReference'])
            ->name('pesanan.reference.preview');

        Route::get('/pesanan/{order}/attachment/{attachment}/preview', [PesananController::class, 'previewAttachment'])
            ->name('pesanan.attachment.preview');

        Route::post('/pesanan/{order}/deliverable/{deliverable}/approve', [PesananController::class, 'approveDeliverable'])
            ->name('pesanan.deliverable.approve');

        Route::post('/pesanan/{order}/deliverable/{deliverable}/revisi', [PesananController::class, 'requestRevision'])
            ->name('pesanan.deliverable.revisi');

        Route::post('/pesanan/{order}/revision-payment', [PesananController::class, 'storeRevisionPayment'])
            ->name('pesanan.revision.payment');

        Route::get('/pesanan/{order}/revision-payment/info', [PesananController::class, 'revisionPaymentInfo'])
            ->name('pesanan.revision.payment.info');

        // Refund (customer)
        Route::post('/pesanan/{order}/refund', [PesananController::class, 'ajukanRefund'])
            ->name('pesanan.refund');
        Route::get('/pesanan/{order}/refund/proof/preview', [PesananController::class, 'previewRefundProof'])
            ->name('pesanan.refund.proof');

        // Decision reassign (customer)
        Route::post('/pesanan/{order}/decision', [PesananController::class, 'decideReassignment'])
            ->name('pesanan.decision');

        // Pemesanan
        Route::get('/pemesanan/{product}', [PemesananController::class, 'create'])->name('pemesanan.create');
        Route::post('/pemesanan/{product}/ringkasan', [PemesananController::class, 'ringkasan'])->name('pemesanan.ringkasan');
        Route::get('/pemesanan/{product}/ringkasan', [PemesananController::class, 'showRingkasan'])->name('pemesanan.ringkasan.show');
        Route::post('/pemesanan/{product}/konfirmasi', [PemesananController::class, 'konfirmasi'])->name('pemesanan.konfirmasi');
        Route::post('/pemesanan/{product}/hapus-referensi', [PemesananController::class, 'hapusReferensi'])->name('pemesanan.hapus-referensi');
        Route::get('/pemesanan/file/preview', [PemesananController::class, 'previewFile'])->name('pemesanan.preview-file');
        Route::get('/pemesanan/{order}/pembayaran', [PembayaranController::class, 'showByOrder'])
            ->middleware(EnsureOrderCanBePaid::class)
            ->name('pemesanan.pembayaran');

        Route::post('/pemesanan/{order}/pembayaran', [PembayaranController::class, 'store'])
            ->middleware(EnsureOrderCanBePaid::class)
            ->name('pemesanan.pembayaran.store');

        Route::get('/pemesanan/{order}/pembayaran/sukses', [PembayaranController::class, 'success'])
            ->name('pemesanan.sukses');

        // Review & rating
        Route::prefix('/pesanan/{order}/review')->name('review.')->group(function () {
            Route::get('/', [ReviewController::class, 'create'])->name('create');
            Route::post('/', [ReviewController::class, 'store'])->name('store');
            Route::get('/sukses', [ReviewController::class, 'sukses'])->name('sukses');
        });

        // Chat Admin / Bantuan Customer
        Route::prefix('/chat-admin')->name('support.')->group(function () {
            Route::get('/messages', [CustomerSupportChatController::class, 'messages'])->name('messages');
            Route::get('/unread-count', [CustomerSupportChatController::class, 'unreadCount'])->name('unread-count');
            Route::post('/send', [CustomerSupportChatController::class, 'send'])->name('send');

            Route::get('/attachment/{message}/preview', [CustomerSupportChatController::class, 'previewAttachment'])->name('attachment.preview');
            Route::get('/attachment/{message}/download', [CustomerSupportChatController::class, 'downloadAttachment'])->name('attachment.download');
        });
    });
});


// ============ ROUTE WAJIB LOGIN ============
Route::middleware('auth')->group(function () {

    Route::post('/terms/accept', [TermsController::class, 'accept'])
        ->name('terms.accept');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/designer-status', [ProfileController::class, 'updateDesignerStatus'])
        ->middleware('role:designer')
        ->name('profile.designer-status.update');

    // Notifikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/unread-count', [NotificationController::class, 'unreadCount'])->name('notifikasi.unread-count');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifikasi.read-all');
    Route::get('/notifikasi/{notification}', [NotificationController::class, 'read'])->name('notifikasi.read');

    // Web Push (customer, designer, admin)
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');
    Route::get('/sidebar/badges', SidebarBadgeController::class)->name('sidebar.badges');

    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    // Designer
    Route::middleware(['role:designer', MarkSidebarMenuRead::class])->prefix('designer')->name('designer.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/availability/toggle', [DashboardController::class, 'toggleAvailability'])->name('availability.toggle');

        // Job Pool
        Route::get('/job-pool', [JobPoolController::class, 'index'])->name('job-pool');
        Route::get('/job-pool/{order}', [JobPoolController::class, 'show'])->name('job-pool.show');
        Route::post('/job-pool/{order}/ambil', [JobPoolController::class, 'ambil'])->name('job-pool.ambil');
        Route::get('/job-pool/{order}/sukses', [JobPoolController::class, 'sukses'])->name('job-pool.sukses');
        Route::get('/job-pool/{order}/reference/{reference}/download', [JobPoolController::class, 'downloadReference'])->name('job-pool.reference.download');
        Route::get('/job-pool/{order}/reference/{reference}/preview', [JobPoolController::class, 'previewReference'])->name('job-pool.reference.preview');

        // Pekerjaan
        Route::get('/pekerjaan-saya', [PekerjaanController::class, 'index'])->name('pekerjaan.index');
        Route::get('/pekerjaan-saya/{order}', [PekerjaanController::class, 'show'])->name('pekerjaan.show');
        Route::post('/pekerjaan-saya/{order}/pesan', [PekerjaanController::class, 'kirimPesan'])->name('pekerjaan.kirimPesan');

        Route::get('/pekerjaan-saya/{order}/attachment/{attachment}/download', [PekerjaanController::class, 'downloadAttachment'])
            ->name('pekerjaan.attachment.download');

        Route::get('/pekerjaan-saya/{order}/reference/{reference}/download', [PekerjaanController::class, 'downloadReference'])
            ->name('pekerjaan.reference.download');

        Route::get('/pekerjaan-saya/{order}/attachment/{attachment}/preview', [PekerjaanController::class, 'previewAttachment'])
            ->name('pekerjaan.attachment.preview');

        Route::get('/pekerjaan-saya/{order}/reference/{reference}/preview', [PekerjaanController::class, 'previewReference'])
            ->name('pekerjaan.reference.preview');

        Route::post('/pekerjaan-saya/{order}/deliverable', [PekerjaanController::class, 'kirimDeliverable'])
            ->name('pekerjaan.kirimDeliverable');

        //Batalkan order — path & name sesuai grup
        Route::post('/pekerjaan-saya/{order}/batalkan', [PekerjaanController::class, 'batalkan'])
            ->name('pekerjaan.batalkan');

        Route::get('/notifikasi', fn() => redirect()->route('notifikasi.index'))->name('notifikasi');
        Route::get('/riwayat', [RiwayatPekerjaanController::class, 'index'])->name('riwayat');
        Route::get('/riwayat/ekspor-csv', [RiwayatPekerjaanController::class, 'exportCsv'])->name('riwayat.csv');
        Route::get('/riwayat/cetak', [RiwayatPekerjaanController::class, 'cetak'])->name('riwayat.cetak');
        Route::get('/riwayat/{order}', [RiwayatPekerjaanController::class, 'show'])->whereUuid('order')->name('riwayat.show');
        Route::get('/riwayat/{order}/hasil/{attachment}/download', [RiwayatPekerjaanController::class, 'downloadHasil'])
            ->whereUuid(['order', 'attachment'])->name('riwayat.hasil.download');
    });


    // ============ ADMIN ============
    Route::middleware(['auth', 'role:admin', MarkSidebarMenuRead::class])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');

        // Monitoring
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
        Route::get('/monitoring/detail/{order}', [MonitoringController::class, 'detail'])->name('monitoring.detail');
        Route::patch('/monitoring/pembayaran/{payment}/approve', [MonitoringController::class, 'approvePayment'])->name('monitoring.pembayaran.approve');
        Route::patch('/monitoring/pembayaran/{payment}/reject', [MonitoringController::class, 'rejectPayment'])->name('monitoring.pembayaran.reject');

        //Refund admin — path & name sesuai grup
        Route::patch('/monitoring/refund/{refund}/selesai', [MonitoringController::class, 'selesaikanRefund'])
            ->name('monitoring.refund.selesai');

        // Harga Express
        Route::get('/harga-express', [HargaExpressController::class, 'index'])->name('harga-express.index');
        Route::post('/harga-express', [HargaExpressController::class, 'store'])->name('harga-express.store');
        Route::put('/harga-express/{hargaExpress}', [HargaExpressController::class, 'update'])->name('harga-express.update');
        Route::delete('/harga-express/{hargaExpress}', [HargaExpressController::class, 'destroy'])->name('harga-express.destroy');

        // Katalog
        Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
        Route::get('/katalog/create', [KatalogController::class, 'create'])->name('katalog.create');
        Route::post('/katalog', [KatalogController::class, 'store'])->name('katalog.store');
        Route::get('/katalog/{product}/edit', [KatalogController::class, 'edit'])->name('katalog.edit');
        Route::put('/katalog/{product}', [KatalogController::class, 'update'])->name('katalog.update');
        Route::delete('/katalog/{product}', [KatalogController::class, 'destroy'])->name('katalog.destroy');

        // Tier
        Route::get('/katalog/{product}/tiers', [ProductTierController::class, 'index'])->name('katalog.tiers.index');
        Route::post('/katalog/{product}/tiers', [ProductTierController::class, 'store'])->name('katalog.tiers.store');
        Route::put('/katalog/{product}/tiers/{tier}', [ProductTierController::class, 'update'])->name('katalog.tiers.update');
        Route::delete('/katalog/{product}/tiers/{tier}', [ProductTierController::class, 'destroy'])->name('katalog.tiers.destroy');

        // Manajemen File
        Route::get('/manajemen-file', [ManajemenFileController::class, 'index'])->name('manajemen-file.index');
        Route::get('/manajemen-file/preview/{type}/{id}', [ManajemenFileController::class, 'preview'])->name('manajemen-file.preview');
        Route::get('/manajemen-file/download/{type}/{id}', [ManajemenFileController::class, 'download'])->name('manajemen-file.download');
        Route::delete('/manajemen-file/attachment/hapus-semua', [ManajemenFileController::class, 'destroyAllAttachments'])->name('manajemen-file.attachment.destroy-all');
        Route::delete('/manajemen-file/{type}/{id}', [ManajemenFileController::class, 'destroy'])->name('manajemen-file.destroy');

        // Modul Terpisah
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/log', [LogController::class, 'index'])->name('log.index');

        // Pengaturan & Keranjang Arsip
        Route::get('/keranjang-arsip', [KeranjangArsipController::class, 'index'])->name('keranjang-arsip.index');
        Route::post('/keranjang-arsip/{tab}/{id}/pulihkan', [KeranjangArsipController::class, 'pulihkan'])->name('keranjang-arsip.pulihkan');
        Route::delete('/keranjang-arsip/{tab}/{id}', [KeranjangArsipController::class, 'hapusPermanen'])->name('keranjang-arsip.hapus-permanen');
        // Chat Customer (Support)
        Route::get('/chat', [AdminSupportChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/{conversation}/messages', [AdminSupportChatController::class, 'messages'])->name('chat.messages');
        Route::post('/chat/{conversation}/send', [AdminSupportChatController::class, 'send'])->name('chat.send');

        Route::get('/chat/attachment/{message}/preview', [AdminSupportChatController::class, 'previewAttachment'])->name('chat.attachment.preview');
        Route::get('/chat/attachment/{message}/download', [AdminSupportChatController::class, 'downloadAttachment'])->name('chat.attachment.download');

        // Pengaturan
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::post('/pengaturan/blacklist', [PengaturanController::class, 'storeBlacklist'])->name('pengaturan.blacklist.store');
        Route::put('/pengaturan/blacklist/{keyword}', [PengaturanController::class, 'updateBlacklist'])->name('pengaturan.blacklist.update');
        Route::delete('/pengaturan/blacklist/{keyword}', [PengaturanController::class, 'destroyBlacklist'])->name('pengaturan.blacklist.destroy');
        Route::post('/pengaturan/harga-revisi', [PengaturanController::class, 'updateRevisionFee'])->name('pengaturan.revision-fee.update');

        // Manajemen Akun
        Route::prefix('akun')->name('akun.')->group(function () {
            foreach (['designer', 'admin', 'customer'] as $role) {
                Route::get($role, [AkunController::class, 'index'])
                    ->defaults('role', $role)
                    ->name($role);
            }

            Route::patch('/{user}/availability', [AkunController::class, 'updateAvailability'])
                ->whereUuid('user')
                ->name('availability');


            // Tambah & edit akun (dikirim dari popup di halaman daftar)
            Route::post('/{role}', [AkunController::class, 'store'])->whereIn('role', ['designer', 'admin', 'customer'])->name('store');
            Route::put('/{user}', [AkunController::class, 'update'])->whereUuid('user')->name('update');
            Route::patch('/{user}/status', [AkunController::class, 'toggleStatus'])->whereUuid('user')->name('status');
            Route::delete('/{user}', [AkunController::class, 'destroy'])->whereUuid('user')->name('destroy');
        });

        Route::prefix('galeri')->name('galeri.')->group(function () {
            Route::get('/', [AdminGalleryController::class, 'index'])->name('index');
            Route::get('/kandidat', [AdminGalleryController::class, 'kandidat'])->name('kandidat');
            Route::post('/simpan', [AdminGalleryController::class, 'simpan'])->name('simpan');
            Route::delete('/{galleryItem}', [AdminGalleryController::class, 'destroy'])->name('destroy');
            Route::patch('/{galleryItem}/toggle', [AdminGalleryController::class, 'toggle'])->name('toggle');
        });
    });
});
require __DIR__ . '/auth.php';
