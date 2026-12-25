@foreach (['success' => 'fa-circle-check', 'error' => 'fa-circle-exclamation', 'warning' => 'fa-triangle-exclamation', 'info' => 'fa-circle-info'] as $key => $icon)
    @if (session($key))
        <div class="flash flash--{{ $key }}" role="alert" data-auto-dismiss>
            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
            <div>{{ session($key) }}</div>
        </div>
    @endif
@endforeach

@if ($errors->any())
    <div class="flash flash--error" role="alert">
        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
        <div>
            <strong>Periksa kembali isian berikut:</strong>
            <ul class="mb-0 mt-1" style="padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
