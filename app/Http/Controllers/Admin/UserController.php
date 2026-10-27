<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->string('q')->toString();
        $role = $request->string('role')->toString();

        $query = User::withCount('orders')->with('store')->latest();

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            });
        }

        if (in_array($role, [User::ROLE_CUSTOMER, User::ROLE_SELLER, User::ROLE_ADMIN], true)) {
            $query->where('role', $role);
        }

        return view('admin.users', [
            'users' => $query->paginate(12)->withQueryString(),
            'q' => $q,
            'role' => $role,
        ]);
    }

    public function create(): View
    {
        return view('admin.user-form', [
            'user' => null,
            'provinces' => config('smexpo.provinces'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_CUSTOMER, User::ROLE_SELLER, User::ROLE_ADMIN])],
            // Field toko — wajib hanya saat membuat akun penjual.
            'store_name' => ['required_if:role,seller', 'nullable', 'string', 'min:3', 'max:80'],
            'store_phone' => ['required_if:role,seller', 'nullable', 'string', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'store_province' => ['required_if:role,seller', 'nullable', Rule::in(array_keys(config('smexpo.provinces')))],
            'store_city' => ['required_if:role,seller', 'nullable', 'string', 'max:80'],
            'store_address' => ['required_if:role,seller', 'nullable', 'string', 'min:10', 'max:500'],
            'store_postal_code' => ['required_if:role,seller', 'nullable', 'digits_between:5,6'],
        ], [
            'store_name.required_if' => 'Nama toko wajib diisi untuk akun penjual.',
            'store_phone.required_if' => 'Nomor WhatsApp toko wajib diisi.',
            'store_province.required_if' => 'Pilih provinsi toko.',
            'store_city.required_if' => 'Pilih kabupaten/kota toko.',
            'store_address.required_if' => 'Alamat toko wajib diisi.',
            'store_postal_code.required_if' => 'Kode pos toko wajib diisi.',
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'email_verified_at' => now(),
            ]);

            if ($validated['role'] === User::ROLE_SELLER) {
                $slug = Str::slug($validated['store_name']);
                if (Store::where('slug', $slug)->exists()) {
                    $slug .= '-'.Str::lower(Str::random(4));
                }

                Store::create([
                    'user_id' => $user->id,
                    'name' => $validated['store_name'],
                    'slug' => $slug,
                    'description' => 'Toko binaan SMEXPO yang dikelola langsung oleh pemiliknya.',
                    'phone' => $validated['store_phone'],
                    'province' => $validated['store_province'],
                    'city' => $validated['store_city'],
                    'address' => $validated['store_address'],
                    'postal_code' => $validated['store_postal_code'],
                    'status' => 'active',
                ]);
            }
        });

        return redirect()->route('admin.users.index')
            ->with('status', 'Akun "'.$validated['name'].'" berhasil dibuat.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_CUSTOMER, User::ROLE_SELLER, User::ROLE_ADMIN])],
        ]);

        // Turunkan ke customer hanya bila tidak memiliki toko aktif.
        if ($validated['role'] === User::ROLE_CUSTOMER && $user->store) {
            return back()->with('error', 'Pengguna ini memiliki toko. Nonaktifkan tokonya terlebih dahulu.');
        }

        $user->forceFill(['role' => $validated['role']])->save();

        return back()->with('status', 'Peran "'.$user->name.'" diperbarui menjadi '.$validated['role'].'.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->orders()->exists()) {
            return back()->with('error', 'Pengguna memiliki riwayat pesanan dan tidak dapat dihapus.');
        }

        $user->delete();

        return back()->with('status', 'Akun "'.$user->name.'" berhasil dihapus.');
    }
}
