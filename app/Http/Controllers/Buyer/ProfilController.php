<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function edit()
    {
        return view('buyer.profil', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'phone'      => ['required', 'string', 'min:9', 'max:20'],
            'gender'     => ['nullable', 'in:male,female,other'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'avatar'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $changes = [];

        foreach (['name', 'phone', 'gender', 'birth_date'] as $field) {
            if (array_key_exists($field, $data) && (string) $data[$field] !== (string) $user->{$field}) {
                $changes[$field] = $data[$field];
            }
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
            $changes['avatar'] = 'Foto profil diperbarui';
        }

        $user->update($data);

        // Setiap perubahan profil wajib dikirim ke email pemilik akun.
        if ($changes !== []) {
            $this->notifications->profileUpdated($user->fresh(), $changes);
        }

        return back()->with('success', 'Profil diperbarui. Ringkasan perubahan dikirim ke email kamu.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Cast `hashed` pada model User meng-hash password otomatis.
        $request->user()->update(['password' => $data['password']]);

        $this->notifications->passwordChanged($request->user());

        return back()->with('success', 'Password diubah. Notifikasi keamanan sudah dikirim ke email.');
    }
}
