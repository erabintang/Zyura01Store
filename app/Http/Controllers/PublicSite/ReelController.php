<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Reel;
use Illuminate\Support\Facades\Storage;

class ReelController extends Controller
{
    public function index()
    {
        $reels = Reel::query()
            ->where('is_active', true)
            ->whereHas('bakulProfile', fn ($q) => $q->where('status', 'active'))
            ->with([
                'bakulProfile',
                'resellerProducts.product.images',
                'resellerProducts.product.category',
                'resellerProducts.priceOption',
            ])
            ->latest('id')
            ->paginate(12);

        return view('public.reels.index', compact('reels'));
    }

    /** Streaming video reels dengan dukungan Range agar bisa diputar mundur/maju. */
    public function video(Reel $reel)
    {
        $profile = $reel->bakulProfile;
        $isOwner = auth()->check() && (int) auth()->id() === (int) $profile?->user_id;
        $isPublic = $reel->is_active && $profile && $profile->status === 'active';

        abort_unless($isPublic || $isOwner, 404);

        $disk = Storage::disk('public');
        abort_unless($reel->video_path && $disk->exists($reel->video_path), 404);

        return response()->file($disk->path($reel->video_path), [
            'Content-Type'  => $reel->video_mime ?: 'video/mp4',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
