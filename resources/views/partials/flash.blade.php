@if (session('status'))
    <div class="container">
        <div class="alert alert-success alert-dismissible fade show mt-3 mb-0" role="alert" data-auto-dismiss>
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
@endif

@if (session('error'))
    <div class="container">
        <div class="alert alert-danger alert-dismissible fade show mt-3 mb-0" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
@endif

@if ($errors->any() && ! isset($hideErrorSummary))
    <div class="container">
        <div class="alert alert-danger alert-dismissible fade show mt-3 mb-0" role="alert">
            <strong class="d-block mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Periksa kembali data Anda:</strong>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
@endif
