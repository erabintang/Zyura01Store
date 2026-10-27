@extends('layouts.app')

@section('content')
    <div class="account-wrap">
        <div class="container">
            <nav class="crumbs" aria-label="breadcrumb">
                <a href="{{ route('home') }}">Beranda</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>@yield('panel_title', 'Panel')</span>
            </nav>

            <div class="row g-3 g-lg-4 mt-0">
                <div class="col-lg-3">
                    @yield('panel_sidebar')
                </div>
                <div class="col-lg-9">
                    @yield('panel_content')
                </div>
            </div>
        </div>
    </div>
@endsection
