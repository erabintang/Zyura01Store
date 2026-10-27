<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (['messages', 'conversations', 'reviews', 'order_status_histories', 'order_items', 'orders',
            'wishlists', 'cart_items', 'carts', 'bank_accounts', 'addresses', 'product_images', 'products',
            'stores', 'categories', 'videos', 'banners', 'users'] as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();

        $this->seedAdmin();
        $this->seedCategories();
        $stores = $this->seedStores();
        $this->seedBanners();
        $this->seedVideos();
        $products = $this->seedProducts($stores);
        $customer = $this->seedDemoCustomer();
        $this->seedReviews($products, $customer);
        $this->seedConversations($customer, $stores, $products);
        $this->seedOrders($customer, $products);
    }

    /**
     * Akun super admin bawaan untuk mengelola web app.
     */
    private function seedAdmin(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@smexpo.com'],
            [
                'name' => 'Super Admin SMEXPO',
                'password' => Hash::make('admin123'),
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ]
        );
    }

    private function seedCategories(): void
    {
        $tree = [
            ['Fashion', 'fa-shirt', '#C9A227', ['Wastra', 'Batik', 'Fashion Wanita', 'Fashion Pria', 'Fashion Anak', 'Tas & Dompet']],
            ['Food & Beverages', 'fa-utensils', '#D4A24C', ['Snack & Cemilan', 'Kue & Roti', 'Kopi & Teh', 'Madu & Herbal', 'Bumbu & Rempah', 'Frozen Food']],
            ['Craft', 'fa-hands-holding-circle', '#B8860B', ['Rajut & Bordir', 'Kerajinan Kayu', 'Souvenir Khas', 'Aksesoris Handmade']],
            ['Homedecor', 'fa-couch', '#C9A227', ['Dekorasi Ruang', 'Peralatan Makan', 'Lilin & Diffuser', 'Furniture']],
            ['Body & Health Care', 'fa-spa', '#D4A24C', ['Perawatan Tubuh', 'Perawatan Wajah', 'Aromaterapi', 'Kesehatan Herbal']],
            ['Souvenir', 'fa-gift', '#B8860B', ['Hampers', 'Batik & Tenun', 'Merchandise', 'Aksesoris']],
        ];

        foreach ($tree as $index => [$name, $icon, $color, $children]) {
            $parent = Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'icon' => $icon,
                'sort_order' => $index + 1,
            ]);

            foreach ($children as $childIndex => $child) {
                Category::create([
                    'parent_id' => $parent->id,
                    'name' => $child,
                    'slug' => Str::slug($parent->name.'-'.$child),
                    'sort_order' => $childIndex + 1,
                ]);
            }
        }
    }

    /**
     * @return array<string, Store>
     */
    private function seedStores(): array
    {
        $rows = [
            'uwais-craft' => [
                'name' => 'Uwais Craft', 'city' => 'Kabupaten Klungkung', 'province' => 'Bali',
                'official' => true, 'followers' => 12400, 'rating' => 4.9,
                'description' => 'Kriya tenun endek dan tas goni etnik Bali yang dikerjakan tangan oleh perajin lokal Klungkung.',
            ],
            'awicarita' => [
                'name' => 'Awicarita', 'city' => 'Jakarta Selatan', 'province' => 'DKI Jakarta',
                'official' => true, 'followers' => 8900, 'rating' => 4.8,
                'description' => 'Hampers dan kudapan Nusantara untuk momen spesial, dikemas rapi dan siap kirim.',
            ],
            'kainnesia' => [
                'name' => 'Kainnesia', 'city' => 'Yogyakarta', 'province' => 'DI Yogyakarta',
                'official' => true, 'followers' => 15600, 'rating' => 4.9,
                'description' => 'Wastra Nusantara pilihan: batik tulis, tenun ikat, dan outer premium dari perajin binaan.',
            ],
            'cimandala' => [
                'name' => 'CV Cimandala Makmur Sejahtera', 'city' => 'Kabupaten Bogor', 'province' => 'Jawa Barat',
                'official' => true, 'followers' => 6700, 'rating' => 4.7,
                'description' => 'Produsen camilan sehat dan bumbu rempah dengan bahan baku petani lokal Bogor.',
            ],
            'rasyida-alam' => [
                'name' => 'Rasyida Alam', 'city' => 'Surabaya', 'province' => 'Jawa Timur',
                'official' => true, 'followers' => 5200, 'rating' => 4.8,
                'description' => 'Olahan pangan rumahan tanpa pengawet dari Sidoarjo dan Surabaya.',
            ],
            'lasambora' => [
                'name' => 'Lasambora Leather', 'city' => 'Kabupaten Sidoarjo', 'province' => 'Jawa Timur',
                'official' => false, 'followers' => 3400, 'rating' => 4.8,
                'description' => 'Produk kulit asli handmade: jaket, rompi, dan tas kulit pari.',
            ],
            'java-mellifera' => [
                'name' => 'Java Mellifera', 'city' => 'Kabupaten Sidoarjo', 'province' => 'Jawa Timur',
                'official' => false, 'followers' => 4100, 'rating' => 4.9,
                'description' => 'Madu murni raw honey dari peternakan lebah lokal Jawa Timur.',
            ],
            'sriwijaya-honey' => [
                'name' => 'Sriwijaya Honey', 'city' => 'Palembang', 'province' => 'Sumatera Selatan',
                'official' => false, 'followers' => 2800, 'rating' => 4.8,
                'description' => 'Madu hutan asli Sumatera, dipanen langsung oleh petani hutan Sriwijaya.',
            ],
        ];

        $stores = [];

        foreach ($rows as $slug => $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $slug.'@smexpo.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SELLER,
                'phone' => '0812'.random_int(10000000, 99999999),
                'email_verified_at' => now(),
            ]);

            $stores[$slug] = Store::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'],
                'logo' => 'assets/img/products/'.sprintf('p%02d.jpg', random_int(1, 35)),
                'phone' => $user->phone,
                'address' => 'Jl. Merdeka No. '.random_int(1, 120),
                'province' => $data['province'],
                'city' => $data['city'],
                'postal_code' => (string) random_int(40100, 99999),
                'is_official' => $data['official'],
                'status' => 'active',
                'rating' => $data['rating'],
                'followers' => $data['followers'],
            ]);
        }

        return $stores;
    }

    private function seedBanners(): void
    {
        Banner::insert([
            [
                'title' => 'Belanja Produk UMKM Binaan Pertamina',
                'subtitle' => 'Ribuan produk asli Indonesia dari perajin dan pelaku usaha lokal.',
                'image' => 'assets/img/banners/hero1.webp',
                'link' => '/produk',
                'cta_label' => 'Belanja Sekarang',
                'sort_order' => 1,
            ],
            [
                'title' => 'E-Katalog Nasional SMEXPO 2026',
                'subtitle' => 'Temukan katalog produk unggulan dari seluruh penjuru Nusantara.',
                'image' => 'assets/img/banners/hero2.webp',
                'link' => '/produk?sort=popular',
                'cta_label' => 'Lihat Katalog',
                'sort_order' => 2,
            ],
            [
                'title' => 'Hampers Lebaran Pilihan',
                'subtitle' => 'Hadiah istimewa untuk keluarga, dikemas oleh UMKM terbaik.',
                'image' => 'assets/img/banners/hero3.webp',
                'link' => '/produk?hampers=1',
                'cta_label' => 'Pesan Hampers',
                'sort_order' => 3,
            ],
        ]);
    }

    private function seedVideos(): void
    {
        $rows = [
            ['Dari Tenun Endek ke Tas Laptop Handmade', 'p24.jpg', 'Uwais Craft'],
            ['Proses Batik Tulis Rengganis', 'p13.jpg', 'Kainnesia'],
            ['Madu Hutan Asli, Panen Langsung', 'p09.jpg', 'Sriwijaya Honey'],
            ['Hampers Lebaran Rapi dalam 5 Menit', 'p27.jpg', 'Awicarita'],
            ['Kulit Pari jadi Tas Premium', 'p15.jpg', 'Lasambora Leather'],
            ['Brownies Fudge Lumer Anti Gagal', 'p03.jpg', 'Rasyida Alam'],
        ];

        foreach ($rows as $index => [$title, $image, $seller]) {
            Video::create([
                'title' => $title,
                'thumbnail' => 'assets/img/products/'.$image,
                'video_url' => 'https://www.youtube.com/shorts/'.Str::random(11),
                'seller_name' => $seller,
                'views' => random_int(1200, 48000),
                'sort_order' => $index + 1,
            ]);
        }
    }

    /**
     * @param  array<string, Store>  $stores
     * @return array<string, Product>
     */
    private function seedProducts(array $stores): array
    {
        $rows = [
            // key, name, price, discount, image, store, category, city, province, flags
            ['kepok', 'Kepok Lumer Aneka Rasa', 30000, 24000, 'p01', 'rasyida-alam', 'food-beverages-snack-cemilan', 'Kabupaten Sidoarjo', 'Jawa Timur', ['is_featured']],
            ['amewa', 'Souvenir Batik Amewa Mundam', 25000, null, 'p02', 'awicarita', 'souvenir-batik-tenun', 'Dumai', 'Riau', []],
            ['brownies', 'Chip-Thin Crunchy Fudge Brownies 70g', 17500, null, 'p03', 'rasyida-alam', 'food-beverages-kue-roti', 'Kabupaten Sidoarjo', 'Jawa Timur', ['is_new']],
            ['pucuk-rebung', 'Tenun Motif Pucuk Rebung', 750000, null, 'p04', 'kainnesia', 'fashion-wastra', 'Kabupaten Aceh Tamiang', 'Aceh', ['is_featured']],
            ['diffuser', 'CAR DIFFUSER', 30000, 25500, 'p05', 'uwais-craft', 'homedecor-lilin-diffuser', 'Kabupaten Gianyar', 'Bali', []],
            ['nastar', 'Nastar Keju', 150000, null, 'p06', 'awicarita', 'souvenir-hampers', 'Jakarta Timur', 'DKI Jakarta', ['is_hamper', 'is_featured']],
            ['renang', 'Baju Renang Muslim Anak dan Dewasa Guzubar', 295000, null, 'p07', 'kainnesia', 'fashion-fashion-wanita', 'Bandung', 'Jawa Barat', ['is_new']],
            ['onggu', 'Madu Murni Onggu Java Mellifera Raw Honey 650 gr - 100% Nektar Alami, Tanpa Campuran', 162500, 149000, 'p08', 'java-mellifera', 'body-health-care-kesehatan-herbal', 'Kabupaten Sidoarjo', 'Jawa Timur', ['is_featured']],
            ['stiwijaya-putih', 'Madu hutan asli stiwijaya, varian madu putih apis dorsata', 70000, null, 'p09', 'sriwijaya-honey', 'body-health-care-kesehatan-herbal', 'Palembang', 'Sumatera Selatan', []],
            ['elfath', 'Elfath Cheese Crackers', 14000, 25000, 'p10', 'cimandala', 'food-beverages-snack-cemilan', 'Kabupaten Purbalingga', 'Jawa Tengah', ['is_new']],
            ['jacal', 'JACAL.CO - Classic Immune Boost - 150g', 80000, null, 'p11', 'cimandala', 'body-health-care-kesehatan-herbal', 'Kabupaten Bandung', 'Jawa Barat', []],
            ['akasia', 'Madu Hutan Asli Sriwijaya varian akasia 150 gram', 100000, 28000, 'p12', 'sriwijaya-honey', 'body-health-care-kesehatan-herbal', 'Palembang', 'Sumatera Selatan', []],
            ['rengganis', 'Outer Batik Rengganis R502', 600000, 540000, 'p13', 'kainnesia', 'fashion-batik', 'Kabupaten Magelang', 'Jawa Tengah', ['is_featured']],
            ['rujak', 'Bumbu Rujak Manis 250ml', 15900, null, 'p14', 'rasyida-alam', 'food-beverages-bumbu-rempah', 'Surabaya', 'Jawa Timur', []],
            ['pari', 'Tas Selempang Kulit Pari', 1500000, null, 'p15', 'lasambora', 'fashion-tas-dompet', 'Kabupaten Tangerang', 'Banten', ['is_featured']],
            ['cushion', 'Cushion Garis X Benang Emas Tumanggal', 95000, 105000, 'p16', 'cimandala', 'homedecor-dekorasi-ruang', 'Kabupaten Purbalingga', 'Jawa Tengah', []],
            ['tas-sulam', 'Tas sulam 2 way bag (limited edition)', 200000, null, 'p17', 'uwais-craft', 'craft-rajut-bordir', 'Pasuruan', 'Jawa Timur', []],
            ['wastra-alika', 'Wastra batik by alika', 80000, null, 'p18', 'kainnesia', 'fashion-batik', 'Tasikmalaya', 'Jawa Barat', []],
            ['rompi', 'Rompi kulit premium Lasambora', 890000, null, 'p19', 'lasambora', 'fashion-fashion-pria', 'Kabupaten Sidoarjo', 'Jawa Timur', []],
            ['jaket', 'Jaket kulit super Lasambora', 1250000, null, 'p20', 'lasambora', 'fashion-fashion-pria', 'Kabupaten Sidoarjo', 'Jawa Timur', ['is_featured']],
            ['keychain', 'Miby Keychain', 100000, null, 'p21', 'uwais-craft', 'craft-souvenir-khas', 'Malang', 'Jawa Timur', []],
            ['seruni', 'Seruni series 500g', 155000, null, 'p22', 'rasyida-alam', 'food-beverages-snack-cemilan', 'Kabupaten Tuban', 'Jawa Timur', []],
            ['bross', 'Bross Bordir', 40000, null, 'p23', 'kainnesia', 'craft-rajut-bordir', 'Madiun', 'Jawa Timur', []],
            ['uwaisgen', 'UWAISGEN Tas Laptop Mirah Bag 12 inchi Goni Endek Etnik Bali Handmade', 160000, 145000, 'p24', 'uwais-craft', 'craft-rajut-bordir', 'Kabupaten Klungkung', 'Bali', ['is_featured']],
            ['vco', 'VCO / Virgin Coconut Carrier Oil 100% Pure', 156975, null, 'p25', 'cimandala', 'body-health-care-perawatan-tubuh', 'Kabupaten Karanganyar', 'Jawa Tengah', []],
            ['lampion', 'Lampion Gantung Model Bulat', 115000, null, 'p26', 'kainnesia', 'homedecor-dekorasi-ruang', 'Bandung', 'Jawa Barat', []],
            ['hamper-tea', 'Hamper Idul Fitri Tea Delights', 480000, 420000, 'p27', 'awicarita', 'souvenir-hampers', 'Bandung', 'Jawa Barat', ['is_hamper', 'is_featured']],
            ['bros', 'Geo Wire Brooch - Circle | Bros Kawat Geometri', 69000, null, 'p28', 'uwais-craft', 'craft-aksesoris-handmade', 'Depok', 'Jawa Barat', ['is_new']],
            ['bagore', 'Bagore jeruk purut pedas', 42000, null, 'p29', 'rasyida-alam', 'food-beverages-snack-cemilan', 'Kabupaten Indramayu', 'Jawa Barat', []],
            ['mug', 'Mug Set', 75000, null, 'p30', 'uwais-craft', 'homedecor-peralatan-makan', 'Kabupaten Bantul', 'DI Yogyakarta', ['is_new']],
            ['tea-drip', 'Tea Drip Box 19,5 Gr', 85000, null, 'p31', 'awicarita', 'food-beverages-kopi-teh', 'Kabupaten Gianyar', 'Bali', ['is_hamper']],
            ['hamper-kopi', 'Hamper Kopi Nusantara', 265000, 240000, 'p35', 'awicarita', 'souvenir-hampers', 'Bandung', 'Jawa Barat', ['is_hamper', 'is_featured']],
            ['hamper-batik', 'Hamper Batik Signature Kainnesia', 385000, null, 'p04', 'kainnesia', 'souvenir-hampers', 'Yogyakarta', 'DI Yogyakarta', ['is_hamper']],
            ['hamper-camilan', 'Hamper Camilan Sehat Nusantara', 195000, null, 'p06', 'rasyida-alam', 'souvenir-hampers', 'Kabupaten Sidoarjo', 'Jawa Timur', ['is_hamper']],
            ['kebuli', 'Nasi Kebuli Instan', 65000, null, 'p32', 'rasyida-alam', 'food-beverages-frozen-food', 'Balikpapan', 'Kalimantan Timur', []],
            ['fishskin', 'FISH SKIN ORIGINAL 50 g', 27500, null, 'p33', 'cimandala', 'food-beverages-snack-cemilan', 'Kabupaten Bogor', 'Jawa Barat', ['is_new']],
            ['chicken-skin', 'Original Keripik Kulit Ayam Krispi NGEKREZ Chicken Skin Renyah Gurih', 20000, 16000, 'p34', 'cimandala', 'food-beverages-snack-cemilan', 'Tangerang Selatan', 'Banten', ['is_featured']],
            ['kopi', 'Kopi Susu Walatra', 25000, null, 'p35', 'rasyida-alam', 'food-beverages-kopi-teh', 'Bandung', 'Jawa Barat', ['is_new']],
        ];

        $products = [];

        foreach ($rows as [$key, $name, $price, $discount, $image, $storeKey, $categorySlug, $city, $province, $flags]) {
            $category = Category::where('slug', $categorySlug)->firstOrFail();
            $store = $stores[$storeKey];

            $product = Product::create([
                'store_id' => $store->id,
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name).'-'.$key,
                'description' => $this->description($name, $store->name),
                'price' => max($price, $discount ?? 0),
                'discount_price' => $discount,
                'stock' => random_int(8, 120),
                'sold_count' => random_int(3, 850),
                'weight' => random_int(2, 15) * 100,
                'rating' => random_int(40, 50) / 10,
                'review_count' => random_int(2, 120),
                'is_featured' => in_array('is_featured', $flags, true),
                'is_new' => in_array('is_new', $flags, true),
                'is_hamper' => in_array('is_hamper', $flags, true),
                'is_active' => true,
            ]);

            $product->images()->create(['path' => 'assets/img/products/'.$image.'.jpg', 'sort_order' => 1]);
            $product->images()->create(['path' => 'assets/img/products/'.sprintf('p%02d', ((int) substr($image, 1)) % 35 + 1).'.jpg', 'sort_order' => 2]);

            $products[$key] = $product;
        }

        return $products;
    }

    private function description(string $name, string $store): string
    {
        return $name.' diproduksi oleh '.$store.' dengan bahan baku pilihan dan dikerjakan oleh pelaku UMKM binaan Pertamina. '
            .'Setiap produk melewati pemeriksaan kualitas sebelum dikirim, dikemas aman, dan siap menjadi pilihan terbaik untuk Anda. '
            ."Warna dapat sedikit berbeda tergantung layar. Tersedia layanan grosir untuk pemesanan dalam jumlah besar.\n\n"
            ."• Bahan baku lokal berkualitas\n• Dikemas aman dan rapi\n• Mendukung UMKM Indonesia\n• Pengiriman dari lokasi penjual";
    }

    private function seedDemoCustomer(): User
    {
        $customer = User::create([
            'name' => 'Rania Putri',
            'email' => 'customer@smexpo.test',
            'password' => Hash::make('password'),
            'phone' => '081298765432',
            'gender' => 'female',
            'birth_date' => '1997-04-12',
            'role' => User::ROLE_CUSTOMER,
            'email_verified_at' => now(),
        ]);

        Address::create([
            'user_id' => $customer->id,
            'label' => 'Rumah',
            'recipient_name' => 'Rania Putri',
            'phone' => '081298765432',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'postal_code' => '12140',
            'address' => 'Jl. Senopati No. 24, RT 04 / RW 03',
            'is_primary' => true,
        ]);

        Address::create([
            'user_id' => $customer->id,
            'label' => 'Kantor',
            'recipient_name' => 'Rania Putri',
            'phone' => '081298765432',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Pusat',
            'district' => 'Tanah Abang',
            'postal_code' => '10250',
            'address' => 'Gedung Pertamina, Jl. Medan Merdeka Timur No. 1A',
            'is_primary' => false,
        ]);

        $customer->bankAccounts()->create([
            'bank_name' => 'BNI',
            'account_number' => '0123456789',
            'account_holder' => 'RANIA PUTRI',
            'is_primary' => true,
        ]);

        return $customer;
    }

    /**
     * @param  array<string, Product>  $products
     */
    private function seedReviews(array $products, User $customer): void
    {
        $comments = [
            'kepok' => 'Rasanya lembut dan manisnya pas. Packing rapi, sampai dengan selamat.',
            'pucuk-rebung' => 'Motif tenunnya cantik banget, warna sesuai foto. Worth it untuk harga segini.',
            'onggu' => 'Madunya kental, tidak bau asam. Cocok untuk keluarga.',
            'uwaisgen' => 'Jahitan rapi, muat laptop 12 inci. Puas belanja di UMKM lokal.',
            'nastar' => 'Nastar keju nya lumer, kemasan hampers rapi banget. Recommended!',
        ];

        foreach ($comments as $key => $comment) {
            if (! isset($products[$key])) {
                continue;
            }

            Review::create([
                'product_id' => $products[$key]->id,
                'user_id' => $customer->id,
                'rating' => 5,
                'comment' => $comment,
                'replied_at' => now()->subDay(),
                'reply' => 'Terima kasih sudah berbelanja! Kami tunggu pesanan berikutnya.',
            ]);
        }
    }

    /**
     * @param  array<string, Store>  $stores
     * @param  array<string, Product>  $products
     */
    private function seedConversations(User $customer, array $stores, array $products): void
    {
        $conversation = Conversation::create([
            'user_id' => $customer->id,
            'store_id' => $stores['uwais-craft']->id,
            'product_id' => $products['uwaisgen']->id,
            'subject' => 'Tas laptop Mirah Bag',
        ]);

        $conversation->messages()->create([
            'sender_id' => $customer->id,
            'body' => 'Halo, tas laptopnya masih ready? Bisa custom nama di label?',
            'is_read' => true,
        ]);

        $conversation->messages()->create([
            'sender_id' => $stores['uwais-craft']->user_id,
            'body' => 'Hai Kak Rania! Ready ya. Bisa custom nama, tambah Rp15.000 dan pengerjaan 2 hari.',
            'is_read' => true,
        ]);

        $conversation->messages()->create([
            'sender_id' => $customer->id,
            'body' => 'Siap, aku order yang custom ya kak. Makasih infonya!',
            'is_read' => false,
        ]);
    }

    /**
     * @param  array<string, Product>  $products
     */
    private function seedOrders(User $customer, array $products): void
    {
        $address = $customer->addresses()->first();
        $blueprint = [
            ['pucuk-rebung', Order::SHIPPED],
            ['kepok', Order::PACKING],
            ['nastar', Order::COMPLETED],
            ['kopi', Order::PENDING_PAYMENT],
            ['bros', Order::CANCELLED],
        ];

        foreach ($blueprint as $index => [$key, $status]) {
            $product = $products[$key];
            $subtotal = $product->finalPrice();
            $shipping = 18000;

            $order = Order::create([
                'order_number' => 'SMX-'.now()->subDays($index + 1)->format('ymd').'-'.strtoupper(Str::random(5)),
                'user_id' => $customer->id,
                'store_id' => $product->store_id,
                'status' => Order::PENDING_PAYMENT,
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'total' => $subtotal + $shipping,
                'payment_method' => 'BRIVA',
                'payment_channel' => 'BRIVA',
                'va_number' => '88888'.random_int(1000000000, 9999999999),
                'courier' => 'Gojek',
                'courier_service' => 'Instant',
                'shipping_address' => $address->toShippingArray(),
                'notes' => null,
                'created_at' => now()->subDays($index + 1),
                'updated_at' => now()->subDays($index + 1),
            ]);

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_image' => $product->images()->value('path'),
                'price' => $product->finalPrice(),
                'quantity' => 1,
                'subtotal' => $subtotal,
            ]);

            $order->histories()->create([
                'status' => Order::PENDING_PAYMENT,
                'note' => 'Pesanan dibuat, menunggu pembayaran.',
                'actor' => 'customer',
                'created_at' => $order->created_at,
            ]);

            foreach (array_slice(Order::FLOW, 1, array_search($status, Order::FLOW, true)) as $step) {
                $order->transitionTo($step, 'Status diperbarui.', 'system');
            }

            if ($status === Order::CANCELLED) {
                $order->transitionTo(Order::CANCELLED, 'Dibatalkan oleh pembeli.', 'customer');
            }
        }
    }
}
