@extends('layouts.panel')

@section('title', 'Wilayah Layanan')
@section('heading', 'Wilayah Layanan')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__body">
                    <x-filter-bar
                        :action="route('admin.regions.index')"
                        search-placeholder="Nama wilayah…"
                        :fields="[['name' => 'tipe', 'label' => 'Tingkat', 'options' => ['provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten/Kota', 'kecamatan' => 'Kecamatan']]]"
                    />
                </div>
            </div>

            @if ($regions->isEmpty())
                <x-empty title="Belum ada wilayah" text="Tambahkan wilayah layanan pengiriman di panel samping." icon="fa-map-location-dot" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Wilayah</th><th>Tingkat</th><th>Induk</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($regions as $region)
                                <tr>
                                    <td class="strong">{{ $region->name }}</td>
                                    <td class="tiny">{{ ucfirst($region->type) }}</td>
                                    <td class="tiny">{{ $region->parent?->name ?? '-' }}</td>
                                    <td><x-badge :label="$region->is_active ? 'Aktif' : 'Nonaktif'" :tone="$region->is_active ? 'success' : 'muted'" /></td>
                                    <td class="right">
                                        <form method="POST" action="{{ route('admin.regions.destroy', $region->id) }}" data-async data-confirm="Hapus wilayah ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn--xs btn--ghost" type="submit">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $regions->links() }}
            @endif
        </div>

        <aside class="card">
            <div class="card__head"><h2 style="font-size:1rem;">Tambah wilayah</h2></div>
            <div class="card__body">
                <form method="POST" action="{{ route('admin.regions.store') }}" class="stack-sm" data-async>
                    @csrf
                    <div class="field mb-0"><label for="name">Nama wilayah</label><input id="name" type="text" name="name" required></div>
                    <div class="field mb-0">
                        <label for="type">Tingkat</label>
                        <select id="type" name="type" required>
                            <option value="kecamatan">Kecamatan</option>
                            <option value="kabupaten">Kabupaten/Kota</option>
                            <option value="provinsi">Provinsi</option>
                        </select>
                    </div>
                    <div class="field mb-0">
                        <label for="parent_id">Wilayah induk</label>
                        <select id="parent_id" name="parent_id">
                            <option value="">— Tidak ada —</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn--sm" type="submit">Simpan wilayah</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
