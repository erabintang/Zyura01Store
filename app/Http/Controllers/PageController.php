<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function help(): View
    {
        return view('pages.help', [
            'faqs' => [
                [
                    'question' => 'Bagaimana cara berbelanja di SMEXPO?',
                    'answer' => 'Pilih kategori atau gunakan pencarian, buka detail produk, lalu tekan "Masuk Keranjang". Setelah itu buka keranjang dan lanjutkan ke checkout untuk memilih alamat, kurir, serta metode pembayaran.',
                ],
                [
                    'question' => 'Metode pembayaran apa saja yang tersedia?',
                    'answer' => 'SMEXPO mendukung pembayaran melalui Virtual Account BRIVA (BRI), BNI, Mandiri, dan PermataBank. Nomor Virtual Account dibuat otomatis untuk setiap pesanan.',
                ],
                [
                    'question' => 'Kurir apa yang bisa saya gunakan?',
                    'answer' => 'Tersedia Gojek Instant, GrabExpress Same Day, Deliveree Cargo, dan JNE Reguler. Tarif yang tampil pada checkout adalah tarif simulasi untuk keperluan demo.',
                ],
                [
                    'question' => 'Bagaimana cara menjadi penjual?',
                    'answer' => 'Klik tombol kuning "Daftar Toko Gratis" pada navbar, lengkapi data toko, lalu kirim. Akun Anda langsung berubah menjadi penjual dan toko dapat menerima pesanan.',
                ],
                [
                    'question' => 'Bagaimana status pesanan saya berubah?',
                    'answer' => 'Alur pesanan mengikuti status baku: Belum bayar → Menunggu konfirmasi → Sedang dikemas → Dikirim → Selesai. Pesanan juga dapat dibatalkan sebelum dikirim.',
                ],
                [
                    'question' => 'Bagaimana cara mengubah foto profil?',
                    'answer' => 'Buka Akun Saya → Profil saya. Foto harus berformat JPG/JPEG/PNG, maksimal 1 MB, dan dimensi maksimal 300×300 piksel.',
                ],
            ],
        ]);
    }
}
