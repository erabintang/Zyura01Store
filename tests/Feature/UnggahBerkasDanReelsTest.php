<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Reel;
use App\Models\ResellerProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji unggah berpotongan (chunk) untuk gambar/video dan reels promosi Bakul.
 * Berjalan di SQLite :memory: (lihat phpunit.xml).
 */
class UnggahBerkasDanReelsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function buyer(): User  { return User::findByEmail('pembeli@zyura01.test'); }
    private function mitra(): User  { return User::findByEmail('mitra@zyura01.test'); }
    private function bakul(): User  { return User::findByEmail('bakul@zyura01.test'); }
    private function bakul2(): User { return User::findByEmail('bakul2@zyura01.test'); }

    private function resellerProduct(string $slug): ResellerProduct
    {
        return ResellerProduct::query()
            ->whereHas('product', fn ($q) => $q->where('slug', $slug))
            ->whereHas('partnership', fn ($q) => $q->where('status', 'active'))
            ->firstOrFail();
    }

    private function uploadViaChunks(User $user, string $bytes, string $fileName, string $purpose, int $partSize = 30): string
    {
        $parts = str_split($bytes, max(1, $partSize));
        $uploadId = 'uji' . bin2hex(random_bytes(8));

        foreach ($parts as $index => $part) {
            $this->actingAs($user)
                ->withSession(['active_role' => $purpose === 'video' ? 'bakul' : $user->role])
                ->post('/unggah/potongan', [
                    'upload_id'    => $uploadId,
                    'chunk_index'  => $index,
                    'total_chunks' => count($parts),
                    'file_name'    => $fileName,
                    'file_size'    => strlen($bytes),
                    'purpose'      => $purpose,
                    'chunk'        => UploadedFile::fake()->createWithContent('blob', $part),
                ], ['Accept' => 'application/json'])
                ->assertOk()
                ->assertJson(['ok' => true]);
        }

        return $this->actingAs($user)
            ->withSession(['active_role' => $purpose === 'video' ? 'bakul' : $user->role])
            ->post('/unggah/gabung', [
                'upload_id' => $uploadId,
                'purpose'   => $purpose,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true])
            ->json('token');
    }

    public function test_gambar_produk_diunggah_berpotongan_lalu_tersimpan(): void
    {
        $png = base64_decode(self::PNG_1X1);
        $token = $this->uploadViaChunks($this->mitra(), $png, 'foto-keripik.png', 'image');

        $category = Category::query()->firstOrFail();

        $this->actingAs($this->mitra())
            ->post('/mitra/produk', [
                'name'            => 'Keripik Uji Unggah',
                'category_id'     => $category->id,
                'base_price'      => 12000,
                'stock_mitra'     => 5,
                'weight'          => 250,
                'min_order'       => 1,
                'is_active'       => 1,
                'uploaded_images' => [$token],
            ])
            ->assertRedirect();

        $product = Product::where('name', 'Keripik Uji Unggah')->firstOrFail();
        $image = ProductImage::where('product_id', $product->id)->firstOrFail();

        $this->assertTrue(Storage::disk('public')->exists($image->path));
        $this->assertStringStartsWith('produk/', $image->path);
        $this->assertTrue((bool) $image->is_primary);
    }

    public function test_unggah_video_hanya_untuk_bakul_dan_token_tidak_bisa_dipakai_ulang(): void
    {
        $mp4 = "\x00\x00\x00\x18ftypmp42" . str_repeat("\x00", 100);

        // Mitra/pembeli ditolak saat mencoba mengunggah video.
        $this->actingAs($this->mitra())
            ->post('/unggah/potongan', [
                'upload_id'    => 'uji' . bin2hex(random_bytes(8)),
                'chunk_index'  => 0,
                'total_chunks' => 1,
                'file_name'    => 'promo.mp4',
                'purpose'      => 'video',
                'chunk'        => UploadedFile::fake()->createWithContent('blob', $mp4),
            ], ['Accept' => 'application/json'])
            ->assertForbidden();

        // Pembeli tidak bisa membuat reels.
        $rp = $this->resellerProduct('keripik-singkong');
        $token = $this->uploadViaChunks($this->bakul(), $mp4, 'promo.mp4', 'video');
        $payload = [
            'description'    => 'Promo reels',
            'products'       => [$rp->id],
            'uploaded_video' => $token,
        ];

        $this->actingAs($this->buyer())
            ->post('/bakul/reels', $payload)
            ->assertForbidden();

        // Bakul membuat reels dengan token video -> berhasil.
        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/reels', $payload)
            ->assertRedirect(route('bakul.reels.index'));

        $reel = Reel::query()->firstOrFail();
        $this->assertTrue(Storage::disk('public')->exists($reel->video_path));
        $this->assertSame('Promo reels', $reel->description);
        $this->assertDatabaseHas('reel_product', [
            'reel_id'             => $reel->id,
            'reseller_product_id' => $rp->id,
        ]);

        // Token yang sudah dipakai tidak bisa dipakai ulang.
        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/reels', $payload)
            ->assertSessionHas('error');
        $this->assertSame(1, Reel::count());
    }

    public function test_reels_wajib_deskripsi_dan_produk_milik_sendiri(): void
    {
        $mp4 = "\x00\x00\x00\x18ftypmp42" . str_repeat("\x00", 100);
        $rp = $this->resellerProduct('keripik-singkong');

        $token = $this->uploadViaChunks($this->bakul(), $mp4, 'promo.mp4', 'video');

        // Deskripsi kosong ditolak.
        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/reels', [
                'description'    => '',
                'products'       => [$rp->id],
                'uploaded_video' => $token,
            ])
            ->assertSessionHasErrors('description');

        // Produk yang bukan milik Bakul ini ditolak.
        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->post('/bakul/reels', [
                'description'    => 'Produk orang lain',
                'products'       => [999999],
                'uploaded_video' => $token,
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Reel::count());
    }

    public function test_halaman_reels_publik_menampilkan_deskripsi_produk_dan_video(): void
    {
        $rp = $this->resellerProduct('keripik-singkong');

        $reel = Reel::create([
            'bakul_profile_id' => $this->bakul()->bakulProfile->id,
            'description'      => 'Keripik singkong renyah panas langsung dari Brebes',
            'video_path'       => 'reels/uji/promo.mp4',
            'video_mime'       => 'video/mp4',
            'video_size'       => 1234,
            'is_active'        => true,
        ]);
        $reel->resellerProducts()->sync([$rp->id]);
        Storage::disk('public')->put('reels/uji/promo.mp4', "\x00\x00\x00\x18ftypmp42" . str_repeat("\x00", 100));

        $this->get('/reels')
            ->assertOk()
            ->assertSee('Reels Bakul')
            ->assertSee('Keripik singkong renyah panas langsung dari Brebes')
            ->assertSee($rp->product->name)
            ->assertSee(rupiah($rp->sellPrice()));

        $this->get(route('reels.video', $reel))->assertOk();

        // Reels tampil di beranda dan halaman toko Bakul.
        $this->get('/')->assertOk()->assertSee('Reels Bakul');
        $this->get(route('storefront.bakul', $this->bakul()->bakulProfile->slug))
            ->assertOk()
            ->assertSee('Reels promosi toko');

        // Panel Bakul menampilkan daftar & formulir reels.
        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul/reels')
            ->assertOk()
            ->assertSee('Reels Promosi');

        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->get('/bakul/reels/baru')
            ->assertOk()
            ->assertSee('data-chunk-upload', false)
            ->assertSee('uploaded_video', false);

        // Bakul lain tidak bisa menghapus reels milik Bakul ini.
        $this->actingAs($this->bakul2())
            ->withSession(['active_role' => 'bakul'])
            ->delete('/bakul/reels/' . $reel->id)
            ->assertForbidden();

        // Pemilik bisa menghapus.
        $this->actingAs($this->bakul())
            ->withSession(['active_role' => 'bakul'])
            ->delete('/bakul/reels/' . $reel->id)
            ->assertRedirect();
        $this->assertSame(0, Reel::count());
        $this->assertFalse(Storage::disk('public')->exists('reels/uji/promo.mp4'));
    }
}
