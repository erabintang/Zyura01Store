<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\Reel;
use App\Models\ResellerProduct;
use App\Services\ChunkUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReelsController extends Controller
{
    public function __construct(private readonly ChunkUploadService $uploads)
    {
    }

    public function index(Request $request)
    {
        $profile = $this->profile($request);

        $reels = Reel::query()
            ->where('bakul_profile_id', $profile->id)
            ->with(['resellerProducts.product.images', 'resellerProducts.priceOption'])
            ->latest('id')
            ->paginate(config('zyura.pagination.panel'));

        return view('bakul.reels.index', [
            'profile' => $profile,
            'reels'   => $reels,
        ]);
    }

    public function create(Request $request)
    {
        $profile = $this->profile($request);

        return view('bakul.reels.create', [
            'profile'  => $profile,
            'products' => $this->ownProducts($request),
        ]);
    }

    public function store(Request $request)
    {
        $profile = $this->profile($request);

        $data = $request->validate([
            'description'    => ['required', 'string', 'max:2000'],
            'products'       => ['required', 'array', 'min:1', 'max:6'],
            'products.*'     => ['required', 'integer'],
            'uploaded_video' => ['nullable', 'string', 'max:80'],
            'video'          => ['nullable', 'file', 'mimes:mp4,webm', 'max:81920'],
        ], [
            'description.required' => 'Deskripsi reels wajib diisi.',
            'products.required'    => 'Pilih minimal satu produk milikmu untuk ditampilkan di reels.',
            'products.max'         => 'Maksimal 6 produk dalam satu reels.',
        ]);

        if (! $request->filled('uploaded_video') && ! $request->hasFile('video')) {
            return back()->withInput()->with('error', 'Pilih video reels (MP4/WebM) terlebih dahulu.');
        }

        $ids = array_values(array_unique(array_map('intval', (array) $data['products'])));
        $ownedIds = ResellerProduct::query()
            ->whereIn('id', $ids)
            ->whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $request->user()->id)->where('status', 'active'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($ownedIds) !== count($ids)) {
            return back()->withInput()->with('error', 'Produk yang dipilih harus produk dari kemitraan aktifmu sendiri.');
        }

        $directory = 'reels/' . $profile->slug;

        try {
            if ($request->filled('uploaded_video')) {
                $file = $this->uploads->claim(
                    (int) $request->user()->id,
                    (string) $data['uploaded_video'],
                    'video',
                    $directory
                );
            } else {
                $file = $this->uploads->storeDirectVideo($request->file('video'), $directory, (int) $request->user()->id);
            }
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $reel = Reel::create([
            'bakul_profile_id' => $profile->id,
            'description'      => trim($data['description']),
            'video_path'       => $file['path'],
            'video_mime'       => $file['mime'] ?: 'video/mp4',
            'video_size'       => $file['size'],
            'is_active'        => true,
        ]);

        $reel->resellerProducts()->sync($ownedIds);

        return redirect()->route('bakul.reels.index')
            ->with('success', 'Reels promosi terbit. Produk yang ditandai langsung tampil di video.');
    }

    public function toggle(Request $request, Reel $reel)
    {
        $this->authorizeReel($request, $reel);

        $reel->update(['is_active' => ! $reel->is_active]);

        return back()->with('success', $reel->is_active ? 'Reels ditampilkan di halaman publik.' : 'Reels disembunyikan dari publik.');
    }

    public function destroy(Request $request, Reel $reel)
    {
        $this->authorizeReel($request, $reel);

        if ($reel->video_path) {
            Storage::disk('public')->delete($reel->video_path);
        }

        $reel->resellerProducts()->detach();
        $reel->delete();

        return back()->with('success', 'Reels dihapus.');
    }

    private function profile(Request $request)
    {
        $profile = $request->user()->bakulProfile;
        abort_unless($profile !== null, 404);

        return $profile;
    }

    private function ownProducts(Request $request)
    {
        return ResellerProduct::query()
            ->whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $request->user()->id)->where('status', 'active'))
            ->whereHas('product', fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'))
            ->with(['product.images', 'product.category', 'priceOption'])
            ->get()
            ->sortBy(fn (ResellerProduct $rp) => $rp->product?->name)
            ->values();
    }

    private function authorizeReel(Request $request, Reel $reel): void
    {
        $profile = $this->profile($request);
        abort_unless((int) $reel->bakul_profile_id === (int) $profile->id, 403);
    }
}
