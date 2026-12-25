@extends('layouts.panel')

@section('title', 'Kelola Pengguna')
@section('heading', 'Kelola Pengguna')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <x-filter-bar
                :action="route('admin.users.index')"
                search-placeholder="Nama atau email…"
                :fields="[
                    ['name' => 'peran', 'label' => 'Peran', 'options' => $roles],
                    ['name' => 'status', 'label' => 'Status', 'options' => ['active' => 'Aktif', 'pending' => 'Menunggu', 'suspended' => 'Ditangguhkan']],
                ]"
            />
        </div>
    </div>

    <div class="row row--between mb-2">
        <h2 style="font-size:1.1rem;margin:0;">{{ $users->total() }} akun</h2>
        <a href="{{ route('admin.users.create') }}" class="btn"><i class="fa-solid fa-user-plus"></i> Akun baru</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Login terakhir</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>
                            <div class="row" style="gap:8px;">
                                <span class="avatar" style="width:32px;height:32px;font-size:11px;">{{ initials($user->name) }}</span>
                                <span class="strong">{{ $user->name }}</span>
                            </div>
                        </td>
                        <td class="tiny">{{ $user->email }}</td>
                        <td><x-badge :label="$user->roleLabel()" tone="brand" /></td>
                        <td>
                            <x-badge :label="$user->status === 'active' ? 'Aktif' : ($user->status === 'pending' ? 'Menunggu' : 'Ditangguhkan')"
                                     :tone="$user->status === 'active' ? 'success' : ($user->status === 'pending' ? 'warning' : 'danger')" />
                        </td>
                        <td class="tiny">{{ $user->last_login_at ? tanggal_waktu_id($user->last_login_at) : '-' }}</td>
                        <td class="right nowrap">
                            <form method="POST" action="{{ route('admin.users.status', $user) }}" data-async style="display:inline;">
                                @csrf
                                @method('PATCH')
                                <select name="status" style="width:auto;padding:4px 6px;font-size:11px;" onchange="this.form.requestSubmit()">
                                    <option value="active" @selected($user->status === 'active')>Aktif</option>
                                    <option value="pending" @selected($user->status === 'pending')>Menunggu</option>
                                    <option value="suspended" @selected($user->status === 'suspended')>Tangguhkan</option>
                                </select>
                            </form>
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn--xs btn--outline">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
@endsection
