@extends('layouts.app')

@section('content')
    <div class="account-wrap">
        <div class="container">
            <nav class="crumbs" aria-label="breadcrumb">
                <a href="{{ route('home') }}">Beranda</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="{{ route('account.dashboard') }}">Akun Saya</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>@yield('account_title', 'Dashboard')</span>
            </nav>

            <div class="row g-3 g-lg-4 mt-0">
                <div class="col-lg-3">
                    @include('partials.account-sidebar')
                </div>
                <div class="col-lg-9">
                    @yield('account_content')
                </div>
            </div>
        </div>
    </div>
@endsection
