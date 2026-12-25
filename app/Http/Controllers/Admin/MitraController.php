<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MitraController extends Controller
{
    public function index(Request $request)
    {
        $mitra = UmkmProfile::query()
            ->with('user')
            ->withCount(['products', 'partnerships'])
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request): void {
                $term = (string) $request->q;
                $w->where('business_name', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email_hash', User::hashEmail($term)));
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('admin.mitra.index', compact('mitra'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'name'          => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'max:150', function ($attribute, $value, $fail): void {
                if (User::emailExists($value)) {
                    $fail('Email sudah terdaftar.');
                }
            }],
            'password'      => ['required', 'string', 'min:8'],
            'phone'         => ['nullable', 'string', 'max:20'],
            'city'          => ['nullable', 'string', 'max:60'],
            'address'       => ['nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name'              => $data['name'],
                'email'             => $data['email'],
                // Password otomatis di-hash oleh cast `hashed` pada model User.
                'password'          => $data['password'],
                'role'              => User::ROLE_MITRA,
                'phone'             => $data['phone'] ?? null,
                'status'            => 'active',
                'email_verified_at' => now(),
            ]);

            $slug = Str::slug($data['business_name']);
            $base = $slug;
            $i = 2;
            while (UmkmProfile::where('slug', $slug)->exists()) {
                $slug = $base . '-' . $i++;
            }

            $user->umkmProfile()->create([
                'business_name' => $data['business_name'],
                'slug'          => $slug,
                'city'          => $data['city'] ?? 'Kabupaten Brebes',
                'province'      => 'Jawa Tengah',
                'address'       => $data['address'] ?? null,
                'status'        => 'active',
                'verified_at'   => now(),
            ]);
        });

        return back()->with('success', 'Akun Mitra UMKM dibuat.');
    }

    public function updateStatus(Request $request, UmkmProfile $umkm)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,active,suspended']]);

        $umkm->update([
            'status'      => $data['status'],
            'verified_at' => $data['status'] === 'active' ? now() : null,
        ]);

        $umkm->user?->update(['status' => $data['status'] === 'active' ? 'active' : 'pending']);

        return back()->with('success', 'Status Mitra diperbarui.');
    }
}
