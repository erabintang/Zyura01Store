@extends('layouts.app')

@section('title', $video->title.' | Video SMEXPO')

@section('content')
    <div class="container">
        <nav class="crumbs" aria-label="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <i class="fa-solid fa-chevron-right"></i>
            <a href="{{ route('home') }}#video">Video</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span class="text-truncate" style="max-width:240px;">{{ $video->title }}</span>
        </nav>

        <div class="row g-3 g-lg-4 justify-content-center mt-0">
            <div class="col-lg-4 col-md-6">
                <div style="position:relative;aspect-ratio:9/16;border-radius:16px;overflow:hidden;background:#0b1b2b;">
                    <img src="{{ asset($video->thumbnail) }}" alt="{{ $video->title }}"
                         style="width:100%;height:100%;object-fit:cover;opacity:.85;">
                    <div style="position:absolute;inset:0;background:linear-gradient(180deg,transparent 40%,rgba(5,14,23,.95) 100%);"></div>
                    <a href="{{ $video->video_url }}" target="_blank" rel="noopener"
                       style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:58px;height:58px;border-radius:50%;background:rgba(255,255,255,.25);backdrop-filter:blur(6px);display:grid;place-items:center;color:#fff;font-size:18px;">
                        <i class="fa-solid fa-play"></i>
                    </a>
                    <div style="position:absolute;left:14px;right:14px;bottom:14px;color:#fff;">
                        <h1 style="font-size:15px;font-weight:700;line-height:1.4;">{{ $video->title }}</h1>
                        <div class="d-flex align-items-center justify-content-between mt-2" style="font-size:11px;color:#c3cfda;">
                            <span><i class="fa-solid fa-store me-1"></i>{{ $video->seller_name }}</span>
                            <span><i class="fa-regular fa-eye me-1"></i>{{ number_format($video->views, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
                <a href="{{ $video->video_url }}" target="_blank" rel="noopener" class="btn btn-brand w-100 mt-2">
                    <i class="fa-brands fa-youtube me-1"></i> Tonton Video
                </a>
                <p class="text-muted-sm mt-2 text-center">Video diputar melalui platform sumber. Konten milik penjual.</p>
            </div>

            <div class="col-lg-5 col-md-6">
                <div class="panel">
                    <div class="panel-head">
                        <h2 class="panel-title">Video Lainnya</h2>
                        <span class="text-muted-sm">{{ $related->count() }} video</span>
                    </div>
                    <div class="panel-body">
                        @foreach ($related as $item)
                            <a href="{{ route('videos.show', $item) }}" class="d-flex gap-2 align-items-center py-2"
                               style="border-bottom:1px solid var(--line);">
                                <div style="width:64px;height:64px;border-radius:9px;overflow:hidden;flex:0 0 auto;position:relative;">
                                    <img src="{{ asset($item->thumbnail) }}" alt="{{ $item->title }}" style="width:100%;height:100%;object-fit:cover;">
                                    <span style="position:absolute;inset:0;display:grid;place-items:center;color:#fff;font-size:10px;background:rgba(0,0,0,.25);">
                                        <i class="fa-solid fa-play"></i>
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-truncate" style="font-size:12.5px;font-weight:600;">{{ $item->title }}</div>
                                    <div class="text-muted-sm"><i class="fa-solid fa-store me-1"></i>{{ $item->seller_name }}</div>
                                    <div class="text-muted-sm">{{ number_format($item->views, 0, ',', '.') }} tayangan</div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
