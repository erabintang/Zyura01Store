<?php

namespace Database\Seeders;

use App\Models\BakulProfile;
use App\Models\Category;
use App\Models\Order;
use App\Models\Partnership;
use App\Models\PartnershipAgreement;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\PlatformFeeTransaction;
use App\Models\PriceOption;
use App\Models\Product;
use App\Models\Region;
use App\Models\ResellerProduct;
use App\Models\Settlement;
use App\Models\SettlementDetail;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Data demo ZYURA01 Store.
 *
 * Akun (password di-hash otomatis oleh model User)
 *  - zyura01store@gmail.com / admin123 → Super Admin
 *  - mitra@zyura01.test   → Mitra UMKM (Dapur Bu Tini)
 *  - mitra2@zyura01.test  → Mitra UMKM (Snack Bumiayu)
 *  - bakul@zyura01.test   → Bakul Ingser (Toko Barokah)
 *  - bakul2@zyura01.test  → Bakul Ingser (Etalase Losari)
 *  - pembeli@zyura01.test → Pembeli
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->truncate();

        $admin    = $this->users();
        $regions  = $this->regions();
        $category = $this->categories();

        $mitra  = $this->mitra($regions);
        $bakul  = $this->bakul($regions);
        $buyer  = $this->buyer($regions);

        $products = $this->products($mitra, $category);

        $partnerships = $this->partnerships($mitra, $bakul);
        $this->stock($partnerships, $products);
        $this->orders($buyer, $bakul, $products);
    }

    private function truncate(): void
    {
        Schema::disableForeignKeyConstraints();

        $tables = [
            'platform_fee_transactions', 'platform_fee_rules',
            'settlement_payments', 'settlement_details', 'settlements',
            'payment_confirmations', 'payments',
            'order_status_histories', 'order_items', 'orders',
            'reviews', 'wishlists', 'cart_items', 'carts',
            'stock_movements', 'distributions', 'reseller_products',
            'partnership_agreements', 'partnerships',
            'price_options', 'product_images', 'products',
            'bank_accounts', 'addresses',
            'bakul_profiles', 'umkm_profiles',
            'categories', 'regions', 'notifications', 'settings', 'users',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();
    }

    private function users(): User
    {
        return User::create([
            'name'              => 'Super Admin ZYURA01',
            'username'          => 'admin',
            'email'             => 'zyura01store@gmail.com',
            'password'          => 'admin123',
            'role'              => User::ROLE_SUPER_ADMIN,
            'phone'             => '081200000001',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);
    }

    /** @return array<string, Region> */
    private function regions(): array
    {
        $province = Region::create(['name' => 'Jawa Tengah', 'type' => 'provinsi']);
        $regency  = Region::create(['name' => 'Kabupaten Brebes', 'type' => 'kabupaten', 'parent_id' => $province->id]);

        $regions = ['brebes' => $regency];

        foreach (['Brebes', 'Bumiayu', 'Ketanggungan', 'Larangan', 'Bulakamba', 'Losari'] as $name) {
            $regions[Str::slug($name)] = Region::create([
                'name'      => $name,
                'type'      => 'kecamatan',
                'parent_id' => $regency->id,
            ]);
        }

        return $regions;
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $categories = [];

        foreach (config('zyura.categories') as $index => [$name, $icon, $color]) {
            $categories[Str::slug($name)] = Category::create([
                'name'       => $name,
                'slug'       => Str::slug($name),
                'icon'       => $icon,
                'color'      => $color,
                'sort_order' => $index + 1,
                'is_active'  => true,
            ]);
        }

        return $categories;
    }

    /** @return array<string, UmkmProfile> */
    private function mitra(array $regions): array
    {
        $rows = [
            'dapur-bu-tini' => [
                'owner' => 'Tini Suhartini', 'email' => 'mitra@zyura01.test', 'phone' => '081234500011',
                'city' => 'Brebes', 'region' => 'brebes', 'bank' => ['BRI', '012345678901', 'TINI SUHARTINI'],
                'description' => '<p>Dapur rumahan di Brebes yang memproduksi camilan dan bumbu siap saji tanpa pengawet. Semua bahan dibeli dari petani dan nelayan sekitar Brebes.</p>',
            ],
            'snack-bumiayu' => [
                'owner' => 'Ahmad Fauzi', 'email' => 'mitra2@zyura01.test', 'phone' => '081234500012',
                'city' => 'Bumiayu', 'region' => 'bumiayu', 'bank' => ['Mandiri', '1300012345678', 'AHMAD FAUZI'],
                'description' => '<p>Produsen olahan pisang dan kopi robusta Bumiayu. Dikerjakan bersama 12 ibu rumah tangga binaan.</p>',
            ],
        ];

        $profiles = [];

        foreach ($rows as $slug => $row) {
            $user = User::create([
                'name'              => $row['owner'],
                'email'             => $row['email'],
                'password'          => 'password',
                'role'              => User::ROLE_MITRA,
                'phone'             => $row['phone'],
                'status'            => 'active',
                'email_verified_at' => now(),
            ]);

            $user->bankAccounts()->create([
                'bank_name'      => $row['bank'][0],
                'account_number' => $row['bank'][1],
                'account_holder' => $row['bank'][2],
                'is_primary'     => true,
            ]);

            $profiles[$slug] = UmkmProfile::create([
                'user_id'       => $user->id,
                'business_name' => $slug === 'dapur-bu-tini' ? 'Dapur Bu Tini' : 'Snack Bumiayu',
                'slug'          => $slug,
                'description'   => $row['description'],
                'phone'         => $row['phone'],
                'address'       => 'Jl. Raya Brebes No. ' . random_int(10, 90),
                'region_id'     => $regions[$row['region']]->id,
                'province'      => 'Jawa Tengah',
                'city'          => $row['city'],
                'postal_code'   => '5221' . random_int(0, 9),
                'rating'        => 4.8,
                'status'        => 'active',
                'verified_at'   => now(),
            ]);
        }

        return $profiles;
    }

    /** @return array<string, User> */
    private function bakul(array $regions): array
    {
        $rows = [
            'toko-barokah' => [
                'name' => 'Siti Barokah', 'email' => 'bakul@zyura01.test', 'phone' => '081234500021',
                'store' => 'Toko Barokah Brebes', 'city' => 'Brebes', 'region' => 'brebes',
                'description' => '<p>Menjual camilan khas Brebes, telur asin, dan bumbu dapur siap masak.</p>',
            ],
            'etalase-losari' => [
                'name' => 'Rizki Maulana', 'email' => 'bakul2@zyura01.test', 'phone' => '081234500022',
                'store' => 'Etalase Losari', 'city' => 'Losari', 'region' => 'losari',
                'description' => '<p>Etalase camilan dan oleh-oleh khas pesisir Losari.</p>',
            ],
        ];

        $users = [];

        foreach ($rows as $slug => $row) {
            $user = User::create([
                'name'              => $row['name'],
                'email'             => $row['email'],
                'password'          => 'password',
                'role'              => User::ROLE_BAKUL,
                'phone'             => $row['phone'],
                'status'            => 'active',
                'email_verified_at' => now(),
            ]);

            $user->bankAccounts()->create([
                'bank_name'      => 'BNI',
                'account_number' => '0888' . random_int(100000, 999999),
                'account_holder' => strtoupper($row['name']),
                'is_primary'     => true,
            ]);

            $user->bakulProfile()->create([
                'store_name'  => $row['store'],
                'slug'        => $slug,
                'description' => $row['description'],
                'phone'       => $row['phone'],
                'address'     => 'Jl. Pasar ' . $row['city'] . ' No. ' . random_int(2, 40),
                'region_id'   => $regions[$row['region']]->id,
                'province'    => 'Jawa Tengah',
                'city'        => $row['city'],
                'status'      => 'active',
                'verified_at' => now(),
            ]);

            $users[$slug] = $user;
        }

        return $users;
    }

    private function buyer(array $regions): User
    {
        $user = User::create([
            'name'              => 'Era Bintang Mahardika',
            'email'             => 'pembeli@zyura01.test',
            'password'          => 'password',
            'role'              => User::ROLE_PEMBELI,
            'phone'             => '081234500031',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);

        $user->addresses()->create([
            'label'          => 'Rumah',
            'recipient_name' => 'Era Bintang Mahardika',
            'phone'          => '081234500031',
            'province'       => 'Jawa Tengah',
            'city'           => 'Kabupaten Brebes',
            'district'       => 'Brebes',
            'postal_code'    => '52212',
            'address'        => 'Jl. Kapten Pierre Tendean No. 18, RT 03 / RW 02',
            'is_primary'     => true,
        ]);

        return $user;
    }

    /**
     * @param  array<string, UmkmProfile>  $mitra
     * @param  array<string, Category>     $categories
     * @return array<string, Product>
     */
    private function products(array $mitra, array $categories): array
    {
        $rows = [
            // key, nama, gambar, mitra, kategori, harga dasar, stok, tag, unggulan
            ['keripik-singkong', 'Keripik Singkong Pedas Bu Tini 200g', 'p01', 'dapur-bu-tini', 'snack-cemilan', 12000, 120, 'keripik,pedas,camilan,singkong', true],
            ['telur-asin', 'Telur Asin Brebes Matang 10 Butir', 'p02', 'dapur-bu-tini', 'makanan-ringan', 32000, 60, 'telur asin,brebes,oleh-oleh', true],
            ['bawang-goreng', 'Bawang Goreng Renyah 250g', 'p03', 'dapur-bu-tini', 'bumbu-rempah', 18000, 80, 'bawang goreng,pelengkap,masakan', false],
            ['sambal-pecel', 'Sambal Pecel Siap Pakai 200ml', 'p04', 'dapur-bu-tini', 'bumbu-rempah', 22000, 70, 'sambal,pecel,bumbu,pedas', false],
            ['rengginang', 'Rengginang Gurih Mentah 500g', 'p05', 'dapur-bu-tini', 'snack-cemilan', 15000, 90, 'rengginang,kerupuk,camilan', false],
            ['mendoan', 'Tempe Mendoan Frozen 10 Keping', 'p06', 'dapur-bu-tini', 'frozen-food', 25000, 40, 'tempe,mendoan,frozen,brebes', true],
            ['bandeng-presto', 'Bandeng Presto Durian 2 Ekor', 'p07', 'dapur-bu-tini', 'olahan-ikan-laut', 38000, 30, 'bandeng,presto,laut,duri lunak', true],
            ['kue-semprong', 'Kue Semprong Wijen 250g', 'p08', 'dapur-bu-tini', 'kue-roti', 20000, 55, 'semprong,kue tradisional,wijen', false],
            ['sale-pisang', 'Sale Pisang Manis Bumiayu 500g', 'p09', 'snack-bumiayu', 'snack-cemilan', 24000, 100, 'sale,pisang,bumiayu,camilan', true],
            ['kopi-robusta', 'Kopi Robusta Bumiayu Bubuk 200g', 'p10', 'snack-bumiayu', 'minuman-jus', 28000, 65, 'kopi,robusta,bumiayu,kopi bubuk', true],
            ['pisang-caramel', 'Pisang Caramel Crispy 300g', 'p11', 'snack-bumiayu', 'snack-cemilan', 26000, 75, 'pisang,caramel,crispy,camilan', false],
            ['gula-ant', 'Gula Jawa Organik 1kg', 'p12', 'snack-bumiayu', 'bumbu-rempah', 30000, 45, 'gula jawa,gula aren,organik', false],
            ['madu-hutan', 'Madu Hutan Murni 250ml', 'p13', 'snack-bumiayu', 'minuman-jus', 45000, 35, 'madu,hutan,sehat,murni', false],
            ['hamper-brebes', 'Hampers Oleh-oleh Khas Brebes', 'p14', 'dapur-bu-tini', 'hampers-parsel', 95000, 25, 'hampers,parsel,oleh-oleh,brebes', true],
        ];

        $products = [];

        foreach ($rows as [$key, $name, $image, $mitraKey, $catSlug, $price, $stock, $tags, $featured]) {
            $product = Product::create([
                'umkm_profile_id'   => $mitra[$mitraKey]->id,
                'category_id'       => $categories[$catSlug]->id,
                'name'              => $name,
                'slug'              => $key,
                'short_description' => Str::limit(str_replace(',', ', ', $tags) . ' — produksi UMKM Kabupaten Brebes.', 290),
                'description'       => '<p>' . $name . ' dibuat oleh <strong>' . $mitra[$mitraKey]->business_name . '</strong> di Kabupaten Brebes dengan bahan baku lokal.</p>'
                    . '<p>Dikemas aman, tahan perjalanan, dan cocok untuk oleh-oleh maupun konsumsi harian.</p>'
                    . '<ul><li>Tanpa pengawet tambahan</li><li>Diproduksi dalam batch kecil</li><li>Mendukung UMKM Brebes</li></ul>',
                'base_price'        => $price,
                'stock_mitra'       => $stock,
                'weight'            => 250,
                'min_order'         => 1,
                'rating'            => 4.8,
                'sold_count'        => random_int(12, 240),
                'is_featured'       => $featured,
                'is_active'         => true,
                'tags'              => array_map('trim', explode(',', $tags)),
            ]);

            $product->images()->create(['path' => 'assets/img/products/' . $image . '.jpg', 'sort_order' => 1, 'is_primary' => true]);

            foreach ([['Harga Normal', 15], ['Harga Reseller', 30]] as [$label, $margin]) {
                PriceOption::create([
                    'product_id'     => $product->id,
                    'label'          => $label,
                    'sell_price'     => round($price * (1 + $margin / 100)),
                    'margin_percent' => $margin,
                    'is_active'      => true,
                ]);
            }

            $products[$key] = $product;
        }

        return $products;
    }

    /**
     * @param  array<string, UmkmProfile>  $mitra
     * @param  array<string, User>         $bakul
     * @return array<string, Partnership>
     */
    private function partnerships(array $mitra, array $bakul): array
    {
        $rows = [
            'utama'  => ['mitra' => 'dapur-bu-tini', 'bakul' => 'toko-barokah', 'status' => 'active'],
            'kedua'  => ['mitra' => 'snack-bumiayu', 'bakul' => 'toko-barokah', 'status' => 'active'],
            'baru'   => ['mitra' => 'dapur-bu-tini', 'bakul' => 'etalase-losari', 'status' => 'pending'],
        ];

        $partnerships = [];

        foreach ($rows as $key => $row) {
            $active = $row['status'] === 'active';
            $pending = $row['status'] === 'pending';

            $partnership = Partnership::create([
                'umkm_profile_id'    => $mitra[$row['mitra']]->id,
                'bakul_user_id'      => $bakul[$row['bakul']]->id,
                'status'             => $row['status'],
                'notes'              => $pending ? 'Saya ingin menjual camilan Dapur Bu Tini di Losari.' : null,
                'mitra_approved_at'  => $active ? now()->subDays(21) : null,
                'bakul_approved_at'  => $active ? now()->subDays(20) : null,
                'activated_at'       => $active ? now()->subDays(20) : null,
            ]);

            PartnershipAgreement::create([
                'partnership_id'  => $partnership->id,
                'version'         => 1,
                'is_current'      => true,
                'mitra_signed'    => true,
                'mitra_signed_at' => now()->subDays(21),
                'bakul_signed'    => $active,
                'bakul_signed_at' => $active ? now()->subDays(20) : null,
                'content'         => '<h2>Perjanjian Kemitraan ZYURA01 Store</h2>'
                    . '<p>Perjanjian ini dibuat antara <strong>' . $mitra[$row['mitra']]->business_name . '</strong> (Mitra UMKM) dan Bakul Ingser yang bersangkutan.</p>'
                    . '<h3>Ketentuan Umum</h3><ol>'
                    . '<li>Bakul memasarkan produk Mitra sesuai opsi harga yang ditetapkan.</li>'
                    . '<li>Bakul tidak menjual di bawah harga minimum.</li>'
                    . '<li>Setoran hasil penjualan wajib dilakukan sesuai jadwal.</li>'
                    . '<li>Kemitraan dapat diakhiri dengan pemberitahuan 7 hari.</li>'
                    . '</ol>',
            ]);

            if ($active) {
                $mitra[$row['mitra']]->increment('total_bakul');
            }

            $partnerships[$key] = $partnership;
        }

        return $partnerships;
    }

    /**
     * Distribusi + stok Bakul (reseller_products).
     *
     * @param array<string, Partnership> $partnerships
     * @param array<string, Product>     $products
     */
    private function stock(array $partnerships, array $products): void
    {
        $map = [
            'utama' => ['keripik-singkong', 'telur-asin', 'bawang-goreng', 'mendoan', 'hamper-brebes'],
            'kedua' => ['sale-pisang', 'kopi-robusta', 'pisang-caramel'],
        ];

        foreach ($map as $partnershipKey => $productKeys) {
            $partnership = $partnerships[$partnershipKey];

            foreach ($productKeys as $productKey) {
                $product = $products[$productKey];
                $option  = $product->priceOptions()->orderBy('sell_price')->first();
                $qty     = 20;

                $distribution = \App\Models\Distribution::create([
                    'partnership_id'      => $partnership->id,
                    'product_id'          => $product->id,
                    'price_option_id'     => $option?->id,
                    'quantity'            => $qty,
                    'base_price_snapshot' => $product->base_price,
                    'sell_price_snapshot' => $option?->sell_price ?? $product->base_price,
                    'notes'               => 'Distribusi awal untuk etalase Bakul.',
                    'status'              => 'confirmed',
                ]);

                $product->decrement('stock_mitra', $qty);

                \App\Models\StockMovement::create([
                    'product_id'      => $product->id,
                    'partnership_id'  => $partnership->id,
                    'distribution_id' => $distribution->id,
                    'type'            => 'out_distribution',
                    'quantity'        => -$qty,
                    'actor_type'      => 'mitra',
                    'actor_id'        => $product->umkmProfile->user_id,
                    'notes'           => 'Distribusi ke ' . $partnership->bakulUser->name,
                ]);

                ResellerProduct::create([
                    'partnership_id'  => $partnership->id,
                    'product_id'      => $product->id,
                    'price_option_id' => $option?->id,
                    'stock_available' => $qty,
                    'stock_sold'      => 0,
                    'stock_total'     => $qty,
                    'is_listed'       => true,
                ]);
            }
        }
    }

    /**
     * @param array<string, Product> $products
     */
    private function orders(User $buyer, array $bakul, array $products): void
    {
        $bakulUser = $bakul['toko-barokah'];
        $address   = $buyer->primaryAddress();
        $reseller  = ResellerProduct::with('priceOption')
            ->whereHas('partnership', fn ($q) => $q->where('bakul_user_id', $bakulUser->id)->where('status', 'active'))
            ->get()
            ->keyBy('product_id');

        $blueprint = [
            ['status' => Order::COMPLETED,            'days' => 9,  'items' => ['keripik-singkong' => 2, 'telur-asin' => 1], 'confirmation' => 'verified'],
            ['status' => Order::SHIPPED,              'days' => 3,  'items' => ['mendoan' => 2],                            'confirmation' => 'verified'],
            ['status' => Order::PROCESSING,           'days' => 2,  'items' => ['bawang-goreng' => 1, 'sale-pisang' => 2],  'confirmation' => 'verified'],
            ['status' => Order::WAITING_CONFIRMATION, 'days' => 1,  'items' => ['kopi-robusta' => 1],                        'confirmation' => 'pending'],
            ['status' => Order::PENDING_PAYMENT,      'days' => 0,  'items' => ['pisang-caramel' => 3],                      'confirmation' => null],
        ];

        foreach ($blueprint as $row) {
            $createdAt = now()->subDays($row['days'])->setTime(10, 15);

            $subtotal = 0;
            $lines    = [];

            foreach ($row['items'] as $productKey => $qty) {
                $product = $products[$productKey];
                $item    = $reseller[$product->id] ?? null;
                $sell    = (float) ($item?->sellPrice() ?? $product->base_price);
                $line    = $sell * $qty;

                $lines[] = [
                    'product' => $product,
                    'item'    => $item,
                    'qty'     => $qty,
                    'sell'    => $sell,
                    'subtotal' => $line,
                ];

                $subtotal += $line;
            }

            $shipping = 10000;
            $fee      = app(\App\Services\OrderService::class)->calculatePlatformFee($subtotal);

            $order = Order::create([
                'order_number'     => 'ZYR-' . $createdAt->format('ymd') . '-' . strtoupper(Str::random(5)),
                'user_id'          => $buyer->id,
                'bakul_user_id'    => $bakulUser->id,
                'umkm_profile_id'  => $products[array_key_first($row['items'])]->umkm_profile_id,
                'address_id'       => $address->id,
                'shipping_address' => [
                    'recipient_name' => $address->recipient_name,
                    'phone'          => $address->phone,
                    'province'       => $address->province,
                    'city'           => $address->city,
                    'district'       => $address->district,
                    'postal_code'    => $address->postal_code,
                    'address'        => $address->address,
                ],
                'status'        => $row['status'],
                'subtotal'      => $subtotal,
                'shipping_cost' => $shipping,
                'platform_fee'  => $fee,
                'total'         => $subtotal + $shipping + $fee,
                'courier'       => 'JNE Reguler',
                'courier_service' => '2-4 hari',
                'tracking_number' => in_array($row['status'], [Order::SHIPPED, Order::COMPLETED], true) ? 'JNE' . random_int(1000000000, 9999999999) : null,
                'notes'         => 'Mohon dikemas rapi.',
                'created_at'    => $createdAt,
                'updated_at'    => $createdAt,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id'          => $line['product']->id,
                    'reseller_product_id' => $line['item']?->id,
                    'price_option_id'     => $line['item']?->price_option_id,
                    'product_name'        => $line['product']->name,
                    'product_image'       => asset($line['product']->images()->value('path') ?? 'assets/img/product-default.svg'),
                    'base_price_snapshot' => $line['product']->base_price,
                    'sell_price_snapshot' => $line['sell'],
                    'quantity'            => $line['qty'],
                    'subtotal'            => $line['subtotal'],
                ]);
            }

            $order->histories()->create([
                'status'     => Order::PENDING_PAYMENT,
                'note'       => 'Pesanan dibuat, menunggu pembayaran.',
                'actor_type' => 'pembeli',
                'actor_id'   => $buyer->id,
                'created_at' => $createdAt,
            ]);

            $payment = Payment::create([
                'order_id'       => $order->id,
                'method'         => 'bank_transfer',
                'payment_to'     => 'BRI',
                'account_number' => '012345678901',
                'amount'         => $order->total,
                'status'         => $row['confirmation'] === 'verified' ? 'confirmed' : 'pending',
                'confirmed_at'   => $row['confirmation'] === 'verified' ? $createdAt->copy()->addHours(2) : null,
            ]);

            if ($row['confirmation']) {
                PaymentConfirmation::create([
                    'payment_id'           => $payment->id,
                    'order_id'             => $order->id,
                    'confirmed_by'         => $row['confirmation'] === 'verified' ? $bakulUser->id : null,
                    'payment_method'       => 'bank_transfer',
                    'payment_destination'  => 'BRI',
                    'account_number'       => '012345678901',
                    'amount'               => $order->total,
                    'sender_name'          => $buyer->name,
                    'sender_bank'          => 'BRI',
                    'buyer_email'          => $buyer->email,
                    'proof_file'           => null,
                    'notes'                => 'Sudah transfer via m-banking.',
                    'status'               => $row['confirmation'],
                    'submitted_at'         => $createdAt->copy()->addHour(),
                    'verified_at'          => $row['confirmation'] === 'verified' ? $createdAt->copy()->addHours(2) : null,
                    'created_at'           => $createdAt->copy()->addHour(),
                    'updated_at'           => $createdAt->copy()->addHour(),
                ]);

                $order->histories()->create([
                    'status'     => Order::WAITING_CONFIRMATION,
                    'note'       => 'Pembeli mengirim bukti pembayaran.',
                    'actor_type' => 'pembeli',
                    'actor_id'   => $buyer->id,
                ]);
            }

            if ($row['confirmation'] === 'verified') {
                $order->histories()->create([
                    'status'     => Order::PROCESSING,
                    'note'       => 'Pembayaran diverifikasi, pesanan diproses.',
                    'actor_type' => 'bakul',
                    'actor_id'   => $bakulUser->id,
                ]);

                PlatformFeeTransaction::create([
                    'order_id'           => $order->id,
                    'transaction_amount' => $order->total,
                    'fee_amount'         => $fee,
                    'created_at'         => $createdAt,
                    'updated_at'         => $createdAt,
                ]);
            }

            if (in_array($row['status'], [Order::SHIPPED, Order::COMPLETED], true)) {
                $order->histories()->create([
                    'status'     => Order::SHIPPED,
                    'note'       => 'Pesanan dikirim, resi ' . $order->tracking_number . '.',
                    'actor_type' => 'bakul',
                    'actor_id'   => $bakulUser->id,
                ]);
            }

            if ($row['status'] === Order::COMPLETED) {
                $order->histories()->create([
                    'status'     => Order::COMPLETED,
                    'note'       => 'Pesanan diterima pembeli.',
                    'actor_type' => 'pembeli',
                    'actor_id'   => $buyer->id,
                ]);

                $this->settlement($order);
            }
        }
    }

    private function settlement(Order $order): void
    {
        $partnership = Partnership::where('bakul_user_id', $order->bakul_user_id)
            ->where('umkm_profile_id', $order->umkm_profile_id)
            ->where('status', 'active')
            ->first();

        if (! $partnership) {
            return;
        }

        $order->load('items');

        $sales = $order->items->sum(fn ($item) => (float) $item->sell_price_snapshot * $item->quantity);
        $base  = $order->items->sum(fn ($item) => (float) $item->base_price_snapshot * $item->quantity);

        $settlement = Settlement::create([
            'partnership_id'     => $partnership->id,
            'bakul_user_id'      => $order->bakul_user_id,
            'umkm_profile_id'    => $order->umkm_profile_id,
            'settlement_number'  => Settlement::generateNumber(),
            'total_sales'        => $sales,
            'total_commission'   => $sales - $base,
            'amount_due'         => $base,
            'amount_paid'        => 0,
            'platform_fee_total' => $order->platform_fee,
            'status'             => 'open',
            'due_date'           => now()->addDays(7),
        ]);

        foreach ($order->items as $item) {
            $line = (float) $item->sell_price_snapshot * $item->quantity;
            $cost = (float) $item->base_price_snapshot * $item->quantity;

            SettlementDetail::create([
                'settlement_id'   => $settlement->id,
                'order_id'        => $order->id,
                'order_item_id'   => $item->id,
                'sell_price'      => $line,
                'base_price'      => $cost,
                'commission'      => $line - $cost,
                'platform_fee'    => round((float) $order->platform_fee / max(1, $order->items->count())),
                'amount_to_mitra' => $cost,
                'quantity'        => $item->quantity,
            ]);
        }
    }
}
