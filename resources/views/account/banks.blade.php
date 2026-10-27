@extends('layouts.account')

@section('title', 'Rekening Bank | SMEXPO')
@section('account_title', 'Rekening bank')

@section('account_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title">Rekening Bank</h2>
            <span class="text-muted-sm">{{ $accounts->count() }} rekening tersimpan</span>
        </div>
        <div class="panel-body">
            @forelse ($accounts as $account)
                <div class="d-flex align-items-center gap-3 py-2" style="border-bottom:1px solid var(--line);">
                    <div style="width:52px;height:32px;border-radius:5px;background:var(--navy);color:var(--yellow);display:grid;place-items:center;font-size:9px;font-weight:800;">
                        {{ Str::limit($account->bank_name, 7, '') }}
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2">
                            <strong style="font-size:13px;">{{ $account->bank_name }}</strong>
                            @if ($account->is_primary)
                                <span class="badge bg-warning text-dark">Utama</span>
                            @endif
                        </div>
                        <div style="font-family:ui-monospace,monospace;font-size:13px;letter-spacing:.04em;">{{ $account->account_number }}</div>
                        <div class="text-muted-sm">a.n. {{ $account->account_holder }}</div>
                    </div>
                    <form method="POST" action="{{ route('account.banks.destroy', $account) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost btn-sm text-danger" onclick="return confirm('Hapus rekening ini?')">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </form>
                </div>
            @empty
                <div class="empty-state py-4">
                    <div class="icon"><i class="fa-solid fa-building-columns"></i></div>
                    <h4>Belum ada rekening</h4>
                    <p>Tambahkan rekening untuk mempermudah pengembalian dana.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Tambah Rekening Baru</h2>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('account.banks.store') }}" novalidate>
                @csrf
                <div class="row g-2">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label" for="bank_name">Bank</label>
                            <select id="bank_name" name="bank_name" class="form-select @error('bank_name') is-invalid @enderror" required>
                                <option value="">Pilih bank</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank }}" @selected(old('bank_name') === $bank)>{{ $bank }}</option>
                                @endforeach
                            </select>
                            @error('bank_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label" for="account_number">Nomor Rekening</label>
                            <input id="account_number" type="text" name="account_number" value="{{ old('account_number') }}"
                                   class="form-control @error('account_number') is-invalid @enderror"
                                   placeholder="0123456789" inputmode="numeric" required>
                            @error('account_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label" for="account_holder">Nama Pemilik</label>
                            <input id="account_holder" type="text" name="account_holder" value="{{ old('account_holder') }}"
                                   class="form-control @error('account_holder') is-invalid @enderror"
                                   placeholder="Sesuai buku tabungan" required>
                            @error('account_holder')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-brand px-4"><i class="fa-solid fa-plus me-1"></i> Tambah Rekening</button>
            </form>
        </div>
    </div>
@endsection
