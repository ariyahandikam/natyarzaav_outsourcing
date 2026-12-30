<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\EquipmentItem;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load(['category', 'profile', 'roles', 'bpjs', 'equipments', 'accidentCases', 'helpdeskTickets']);
        $equipmentItems = EquipmentItem::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        return view('core.profile.show', compact('user', 'equipmentItems'));
    }

    public function editPassword(): View
    {
        return view('auth.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user = $request->user();
        $wasTemp = $user->must_change_password;

        $user->forceFill([
            'password' => Hash::make($request->string('password')->toString()),
            'must_change_password' => false,
            'temp_password_expires_at' => null,
        ])->save();

        AuditLogger::log('core', $wasTemp ? 'auth.temp_password_changed' : 'auth.password_changed', $user);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Password berhasil diperbarui.');
    }

    public function keepTemporaryPassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->must_change_password) {
            $user->forceFill([
                'must_change_password' => false,
                'temp_password_expires_at' => null,
            ])->save();

            AuditLogger::log('core', 'auth.temp_password_kept', $user);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Anda melanjutkan dengan password yang ada. Anda tetap dapat mengubah password kapan saja melalui menu Pengaturan Password.');
    }

    public function updatePhoto(Request $request, PrivateFileService $files): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ], [
            'photo.required' => 'Pilih foto profil terlebih dahulu.',
            'photo.image' => 'Berkas harus berupa gambar (JPG atau PNG).',
            'photo.mimes' => 'Format foto profil yang didukung adalah JPG, JPEG, atau PNG.',
            'photo.max' => 'Ukuran foto profil maksimal 4 MB.',
        ]);

        $user = $request->user();
        $oldPath = $user->profile()->value('photo_path');

        $stored = $files->storeUploadedFile($request->file('photo'), 'profiles', true);

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            ['photo_path' => $stored['path']]
        );
        $user->unsetRelation('profile');

        if ($oldPath && $oldPath !== $stored['path']) {
            $files->deleteIfExists($oldPath);
        }

        AuditLogger::log('core', 'profile.photo_updated', $user, null, [
            'original_name' => $stored['original_name'],
        ]);

        return redirect()
            ->route('profile.show')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function streamPhoto(Request $request, User $user, PrivateFileService $files): Response
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->id === $user->id || $viewer->can('users.view') || $viewer->can('drivers.manage'),
            403
        );

        $photoPath = $user->profile()->value('photo_path');
        abort_if(! $photoPath, 404);

        $bytes = $files->readDecrypted($photoPath, true);
        abort_if($bytes === null, 404, 'File tidak ditemukan.');

        $isPng = str_starts_with($bytes, "\x89PNG\r\n\x1a\n");
        $mimeType = $isPng ? 'image/png' : 'image/jpeg';
        $ext = $isPng ? 'png' : 'jpg';

        return response($bytes, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.addslashes('profil-'.$user->username.'.'.$ext).'"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
