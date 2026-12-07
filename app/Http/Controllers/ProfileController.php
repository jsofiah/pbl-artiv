<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\ActivityLog;
use App\Models\DesignerStat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\ProfileUpdateRequest;
use App\Services\R2StorageService;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Support\Str;
use App\Models\Order;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        if ($user->isDesigner()) {
            // Otomatis buatkan data stat jika belum ada di database
            $user->designerStat()->firstOrCreate([
                'designer_id' => $user->id,
            ], [
                'availability_status' => \App\Models\DesignerStat::STATUS_AVAILABLE,
            ]);

            $user->load('designerStat');
        }
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $user->fill($request->validated());

        $user->save();

        $kolom = array_values(array_diff(
            array_keys($user->getChanges()),
            ['updated_at', 'email_verified_at']
        ));

        if ($kolom) {
            ActivityLog::record(
                'update_profil',
                'Memperbarui profil (kolom: ' . implode(', ', $kolom) . ')',
                'user',
                $user->id
            );
        }

        // Update status ketersediaan jika user adalah designer
        if ($user->isDesigner() && $request->has('availability_status')) {
            $designerStat = $user->designerStat;

            if ($designerStat && !$designerStat->isSuspended()) {
                $request->validate([
                    'availability_status' => ['required', 'in:' . DesignerStat::STATUS_AVAILABLE . ',' . DesignerStat::STATUS_UNAVAILABLE],
                ]);

                $statusLama = $designerStat->availability_status;

                $designerStat->update([
                    'availability_status' => $request->availability_status,
                ]);

                if ($designerStat->wasChanged('availability_status')) {
                    ActivityLog::record(
                        'update_availability',
                        "Mengubah status availability: {$statusLama} → {$designerStat->availability_status}",
                        'designer_stat',
                        $designerStat->id
                    );
                }
            }
        }

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update user password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
        ]);

        ActivityLog::record('update_profil', 'Mengganti password', 'user', $request->user()->id);

        return redirect()->route('profile.edit')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request, R2StorageService $r2Storage): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();

        // 1) Blokir jika masih ada order berjalan
        if ($user->hasActiveOrders()) {
            $pesan = $this->buildActiveOrdersMessage($user);

            return back()->withErrors(
                ['active_orders' => $pesan],
                'userDeletion'
            );
        }

        // 2) Simpan avatar lama untuk dihapus di R2 setelah DB aman
        $oldAvatarUrl = $user->avatar_url;

        // 3) Anonimkan data pribadi (Order TIDAK disentuh)
        $shortId = substr($user->id, 0, 8);

        $user->forceFill([
            'full_name'         => 'User Dihapus',
            'username'          => 'deleted-' . $shortId,
            'email'             => 'deleted-' . $shortId . '@deleted.local',
            'phone'             => null,
            'avatar_url'        => null,
            'google_id'         => null,
            'password'          => Hash::make(Str::random(64)),
            'remember_token'    => null,
            'is_active'         => false
        ])->save();

        // 4) Hapus file avatar di R2 (best-effort; kalau gagal, cukup di-log)
        if ($oldAvatarUrl) {
            try {
                $r2Storage->delete($oldAvatarUrl, R2StorageService::DISK_PUBLIC);
            } catch (\Exception $e) {
                Log::error('Gagal hapus avatar di R2 saat destroy akun: ' . $e->getMessage());
            }
        }

        // 5) Catat aktivitas SEBELUM soft delete (user_id masih valid)
        ActivityLog::record(
            'delete_akun',
            'Menghapus akun (soft delete + anonimisasi PII)',
            'user',
            $user->id
        );

        // 6) Logout + soft delete + invalidate session
        Auth::logout();
        $user->delete(); // SoftDeletes → hanya isi deleted_at

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Akun Anda telah dihapus.');
    }

    /**
     * Bangun pesan error saat user masih punya order aktif.
     * Memisahkan sisi customer vs designer agar pesan lebih informatif.
     */
    private function buildActiveOrdersMessage(\App\Models\User $user): string
    {
        $sisi = [];
        if ($user->hasActiveOrdersAsCustomer()) {
            $sisi[] = 'customer';
        }
        if ($user->hasActiveOrdersAsDesigner()) {
            $sisi[] = 'designer';
        }

        $role = implode(' & ', $sisi);

        return "Anda masih memiliki pesanan aktif sebagai {$role}. "
            . "Selesaikan atau batalkan terlebih dahulu sebelum menghapus akun.";
    }
    /**
     * Memperbarui foto profil / avatar user ke Cloudflare R2.
     */
    public function updateAvatar(Request $request, R2StorageService $r2Storage): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->avatar_url) {
            try {
                $r2Storage->delete($user->avatar_url, R2StorageService::DISK_PUBLIC);
            } catch (\Exception $e) {
                Log::error('Gagal menghapus avatar lama di R2: ' . $e->getMessage());
            }
        }

        $avatarUrl = $r2Storage->upload($request->file('avatar'), 'avatars', R2StorageService::DISK_PUBLIC);

        $user->update([
            'avatar_url' => $avatarUrl,
        ]);

        ActivityLog::record('update_profil', 'Mengganti foto profil', 'user', $user->id);

        return redirect()->route('profile.edit')->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Menghapus foto profil / avatar user.
     */
    public function destroyAvatar(Request $request, R2StorageService $r2Storage): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->avatar_url) {
            try {
                $r2Storage->delete($user->avatar_url, R2StorageService::DISK_PUBLIC);
            } catch (\Exception $e) {
                Log::error('Gagal menghapus file avatar di R2: ' . $e->getMessage());
            }

            $user->update([
                'avatar_url' => null,
            ]);

            ActivityLog::record('update_profil', 'Menghapus foto profil', 'user', $user->id);
        }

        return redirect()->route('profile.edit')->with('success', 'Foto profil berhasil dihapus.');
    }

    public function updateDesignerStatus(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $designerStat = $user->designerStat;

        if (!$designerStat) {
            return redirect()->route('profile.edit')->with('error', 'Data statistik designer tidak ditemukan.');
        }

        // Otorisasi menggunakan Policy (otomatis return 403 jika gagal)
        Gate::authorize('updateStatus', $designerStat);

        $request->validate([
            'availability_status' => ['required', 'in:' . DesignerStat::STATUS_AVAILABLE . ',' . DesignerStat::STATUS_UNAVAILABLE],
        ]);

        $statusLama = $designerStat->availability_status;

        $designerStat->update([
            'availability_status' => $request->availability_status,
        ]);

        if ($designerStat->wasChanged('availability_status')) {
            ActivityLog::record(
                'update_availability',
                "Mengubah status availability: {$statusLama} → {$designerStat->availability_status}",
                'designer_stat',
                $designerStat->id
            );
        }

        return redirect()->route('profile.edit')->with('success', 'Status ketersediaan berhasil diperbarui.');
    }
}
