<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
            'avatarRules' => config('smexpo.avatar'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $avatar = config('smexpo.avatar');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            // Email bersifat readonly di form; tidak pernah diubah dari sini.
            'phone' => ['nullable', 'string', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'avatar' => [
                'nullable',
                'image',
                'mimes:'.implode(',', $avatar['mimes']),
                'max:'.$avatar['max_kb'],
                'dimensions:max_width='.$avatar['max_width'].',max_height='.$avatar['max_height'],
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'phone.regex' => 'Nomor telepon harus diawali 08 atau 62 dan hanya berisi angka.',
            'gender.in' => 'Pilih jenis kelamin yang tersedia.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'avatar.image' => 'Foto profil harus berupa gambar.',
            'avatar.mimes' => 'Foto profil harus berformat JPG, JPEG, atau PNG.',
            'avatar.max' => 'Ukuran foto profil maksimal 1024 KB (1 MB).',
            'avatar.dimensions' => 'Dimensi foto profil maksimal 300x300 piksel.',
        ]);

        $user->fill([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        return redirect()->route('account.profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->forceFill(['avatar' => null])->save();
        }

        return back()->with('status', 'Foto profil dihapus. Avatar default digunakan kembali.');
    }
}
