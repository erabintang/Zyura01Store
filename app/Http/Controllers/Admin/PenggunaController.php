<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BakulProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PenggunaController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = trim((string) $request->q);

                $q->where(function ($w) use ($term): void {
                    $w->where('name', 'like', "%{$term}%");

                    // Email terenkripsi — dicari lewat hash-nya.
                    if (str_contains($term, '@')) {
                        $w->orWhere('email_hash', User::hashEmail($term));
                    }
                });
            })
            ->when($request->filled('peran'), fn ($q) => $q->where('role', $request->peran))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('admin.pengguna.index', [
            'users'  => $users,
            'roles'  => config('zyura.roles'),
        ]);
    }

    public function create()
    {
        return view('admin.pengguna.form', [
            'user'  => new User(['role' => User::ROLE_PEMBELI, 'status' => 'active']),
            'roles' => collect(config('zyura.roles'))->except('super_admin'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'max:150', function ($attribute, $value, $fail): void {
                if (User::emailExists($value)) {
                    $fail('Email sudah terdaftar.');
                }
            }],
            'password'      => ['required', 'string', 'min:8'],
            'role'          => ['required', 'in:mitra,bakul,pembeli'],
            'phone'         => ['nullable', 'string', 'max:20'],
            'business_name' => ['required_if:role,mitra', 'nullable', 'string', 'max:120'],
            'store_name'    => ['required_if:role,bakul', 'nullable', 'string', 'max:100'],
            'city'          => ['nullable', 'string', 'max:60'],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name'              => $data['name'],
                'email'             => $data['email'],
                // Password otomatis di-hash oleh cast `hashed` pada model User.
                'password'          => $data['password'],
                'role'              => $data['role'],
                'phone'             => $data['phone'] ?? null,
                'status'            => 'active',
                'email_verified_at' => now(),
            ]);

            if ($data['role'] === 'mitra') {
                $user->umkmProfile()->create([
                    'business_name' => $data['business_name'],
                    'slug'          => $this->slugFor(UmkmProfile::class, $data['business_name']),
                    'city'          => $data['city'] ?? 'Kabupaten Brebes',
                    'province'      => 'Jawa Tengah',
                    'status'        => 'active',
                    'verified_at'   => now(),
                ]);
            }

            if ($data['role'] === 'bakul') {
                $user->bakulProfile()->create([
                    'store_name'  => $data['store_name'],
                    'slug'        => $this->slugFor(BakulProfile::class, $data['store_name']),
                    'city'        => $data['city'] ?? 'Kabupaten Brebes',
                    'province'    => 'Jawa Tengah',
                    'status'      => 'active',
                    'verified_at' => now(),
                ]);
            }

            return $user;
        });

        $this->notifications->accountCreated($user);

        return redirect()->route('admin.users.index')->with('success', 'Akun dibuat dan kredensial dikirim ke email.');
    }

    public function edit(User $user)
    {
        return view('admin.pengguna.form', [
            'user'  => $user->load(['umkmProfile', 'bakulProfile']),
            'roles' => collect(config('zyura.roles'))->except('super_admin'),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', function ($attribute, $value, $fail) use ($user): void {
                if (User::emailExists($value, $user->id)) {
                    $fail('Email sudah dipakai akun lain.');
                }
            }],
            'phone' => ['nullable', 'string', 'max:20'],
            'role'  => ['required', 'in:mitra,bakul,pembeli'],
        ]);

        $oldRole = $user->role;

        DB::transaction(function () use ($user, $data, $oldRole): void {
            $user->update($data);

            if ($data['role'] === 'mitra' && ! $user->umkmProfile) {
                $user->umkmProfile()->create([
                    'business_name' => $user->name,
                    'slug'          => $this->slugFor(UmkmProfile::class, $user->name),
                    'status'        => 'active',
                    'verified_at'   => now(),
                ]);
            }

            if ($data['role'] === 'bakul' && ! $user->bakulProfile) {
                $user->bakulProfile()->create([
                    'store_name'  => $user->name,
                    'slug'        => $this->slugFor(BakulProfile::class, $user->name),
                    'status'      => 'active',
                    'verified_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Akun diperbarui.');
    }

    public function updateStatus(Request $request, User $user)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,active,suspended']]);

        $user->update(['status' => $data['status']]);

        if ($data['status'] === 'active') {
            $user->umkmProfile()->update(['status' => 'active', 'verified_at' => now()]);
            $user->bakulProfile()->update(['status' => 'active', 'verified_at' => now()]);
        }

        return back()->with('success', 'Status akun diperbarui menjadi ' . $data['status'] . '.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        if ($user->orders()->exists()) {
            return back()->with('error', 'Akun memiliki pesanan. Tangguhkan saja agar histori tetap utuh.');
        }

        // Soft delete: baris user TIDAK dihapus permanen, hanya diisi deleted_at
        // sehingga relasi/histori (pesanan, rekening, profil) tetap utuh dan bisa
        // dipulihkan dengan restore(). Dibungkus transaksi agar atomik.
        DB::transaction(function () use ($user): void {
            $user->delete();
        });

        return back()->with('success', 'Akun dipindahkan ke arsip (soft delete).');
    }

    private function slugFor(string $model, string $name): string
    {
        $slug = Str::slug($name);
        $base = $slug;
        $i = 2;

        while ($model::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
