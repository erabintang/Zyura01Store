# ✅ IMPLEMENTASI SPLIT PAYMENT - 3 METODE

## 🎯 YANG SUDAH DIKERJAKAN

### 1. **Migration & Database** ✅

File: `database/migrations/2026_12_07_000001_add_platform_fee_payment_split.php`

**Kolom baru di `orders`:**
- `is_pickup_at_store` (boolean) - true jika ambil & bayar di tempat
- `platform_fee_paid` (boolean) - track pembayaran fee
- `platform_fee_paid_at` (timestamp) - kapan fee dibayar

**Kolom baru di `payment_confirmations`:**
- `product_proof_file` (string) - bukti bayar produk
- `fee_proof_file` (string) - bukti bayar fee admin
- `is_pickup_payment` (boolean) - true jika mode pickup

---

### 2. **Model Updates** ✅

**Order.php:**
- Tambah `is_pickup_at_store`, `platform_fee_paid`, `platform_fee_paid_at` ke `$fillable`
- Tambah casts untuk 3 kolom baru

**PaymentConfirmation.php:**
- Tambah `product_proof_file`, `fee_proof_file`, `is_pickup_payment` ke `$fillable`
- Method `productProofUrl()` dan `feeProofUrl()`

---

### 3. **Service Updates** ✅

**OrderService.php:**
```php
// Kalkulasi split
$productTotal = $subtotal + $shippingCost;  // Ke Bakul
$platformFee  = $this->calculatePlatformFee($productTotal);  // Ke Admin

// Jika pickup, produk dibayar cash di tempat
'is_pickup_at_store' => $isPickup,
```

**PaymentConfirmationService.php:**
```php
public function submit(
    Order $order, 
    array $data, 
    ?UploadedFile $productProof = null,  // Bukti produk
    ?UploadedFile $feeProof = null,      // Bukti fee
    // ... 
): PaymentConfirmation
```

**Logika:**
- **Normal**: 2 bukti (produk + fee)
- **Pickup**: 1 bukti (hanya fee, produk cash di tempat)

**SettingService.php:**
```php
public function adminBankAccount(): ?array
public function adminQrisImage(): ?string
public function setAdminBankAccount(...)
public function setAdminQrisImage(...)
```

---

### 4. **Controller Updates** ✅

**CheckoutController.php:**
```php
$data = $request->validate([
    'pickup_mode' => ['nullable', 'boolean'],  // NEW
]);

$order = $this->orders->createFromCart($user, $cart, $address, [
    'is_pickup_at_store' => $isPickup,  // NEW
]);
```

**PembayaranController.php:**

**thankYou():**
```php
$isPickup = $order->is_pickup_at_store;
$productTotal = $order->subtotal + $order->shipping_cost;
$feeTotal = $order->platform_fee;

// Rekening/QR Bakul untuk produk
$banks = $order->bakulUser->bankAccounts();
$sellerQrisPayload = $this->qris->withAmount($productTotal);

// Rekening/QR Admin untuk fee
$adminBank = $this->settings->adminBankAccount();
$adminQrisImage = $this->settings->adminQrisImage();
$adminQrisPayload = $this->qris->withAmount($feeTotal);
```

**submit():**
```php
if ($isPickup) {
    // Hanya butuh bukti fee
    $rules['fee_proof_file'] = ['required', ...];
} else {
    // Butuh 2 bukti
    $rules['product_proof_file'] = ['required', ...];
    $rules['fee_proof_file'] = ['required', ...];
}
```

---

### 5. **Config Updates** ✅

**config/zyura.php:**
```php
'couriers' => [
    'pickup' => ['label' => 'Ambil & Bayar di Tempat', 'etd' => 'Hari ini', 'cost' => 0],
],
```

---

### 6. **View Updates (Sebagian)** ✅

**checkout.blade.php:**
- Tambah radio button "Ambil & Bayar di Tempat"
- Tampilkan notice jika pickup dipilih
- Hidden input `pickup_mode`
- Split display: "Total produk" vs "Fee layanan admin"
- JavaScript untuk toggle pickup mode

---

## ⚠️ YANG BELUM SELESAI

### 1. **View thank-you.blade.php** ❌

Perlu update besar untuk:

**Step 2 - Tampilkan 2 kanal terpisah:**

**Mode Normal (QR/Bank):**
```
┌─────────────────────────────────────┐
│ PEMBAYARAN PRODUK                   │
│ Total: Rp 110.000                   │
│                                      │
│ Transfer ke:                         │
│ BCA 1234567890 a.n. Toko Barokah    │
│ atau Scan QRIS Toko ⬇️              │
│ [QR Code Image]                      │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ FEE LAYANAN ADMIN                   │
│ Total: Rp 1.400                     │
│                                      │
│ Transfer ke:                         │
│ BRI 9876543210 a.n. ZYURA01 Admin   │
│ atau Scan QRIS Admin ⬇️             │
│ [QR Code Admin]                      │
└─────────────────────────────────────┘
```

**Mode Pickup:**
```
┌─────────────────────────────────────┐
│ PRODUK DIBAYAR DI TEMPAT            │
│ Rp 110.000 (Cash di toko)           │
│ ✅ Sudah dianggap lunas             │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ FEE LAYANAN ADMIN (Upload Bukti)    │
│ Total: Rp 1.400                     │
│                                      │
│ Transfer ke rekening admin:          │
│ BRI 9876543210 a.n. ZYURA01 Admin   │
└─────────────────────────────────────┘
```

**Step 3 - Form upload:**

**Normal:**
```html
<input type="file" name="product_proof_file" required>  <!-- Bukti produk -->
<input type="file" name="fee_proof_file" required>      <!-- Bukti fee -->
```

**Pickup:**
```html
<!-- Product proof HIDDEN, sudah lunas cash -->
<input type="file" name="fee_proof_file" required>      <!-- Hanya fee -->
```

---

### 2. **Admin Panel - Upload QR/Rekening Admin** ❌

Perlu buat halaman `/admin/pengaturan-pembayaran`:

```html
<form action="/admin/settings/admin-payment" method="POST" enctype="multipart/form-data">
    <h2>Rekening Admin untuk Fee Layanan</h2>
    
    <input name="admin_bank_name" placeholder="Nama Bank (BRI)">
    <input name="admin_account_number" placeholder="Nomor Rekening">
    <input name="admin_account_holder" placeholder="Nama Pemilik">
    
    <h2>QRIS Admin</h2>
    <input type="file" name="admin_qris_image" accept=".jpg,.png">
    
    <button type="submit">Simpan</button>
</form>
```

Controller:
```php
// AdminController.php
public function updateAdminPayment(Request $request) {
    $data = $request->validate([
        'admin_bank_name' => 'required',
        'admin_account_number' => 'required',
        'admin_account_holder' => 'required',
        'admin_qris_image' => 'nullable|image|max:2048',
    ]);
    
    $settings = app(SettingService::class);
    $settings->setAdminBankAccount(
        $data['admin_bank_name'],
        $data['admin_account_number'],
        $data['admin_account_holder']
    );
    
    if ($request->hasFile('admin_qris_image')) {
        $path = $request->file('admin_qris_image')->store('qris-admin', 'public');
        $settings->setAdminQrisImage($path);
    }
    
    return back()->with('success', 'Pengaturan pembayaran admin berhasil disimpan.');
}
```

---

### 3. **Panel Verifikasi - 2 Bukti Terpisah** ❌

**Bakul/Admin konfirmasi pembayaran:**

Tampilkan:
```
┌─────────────────────────────────────┐
│ Order: ZYR-123456                   │
│                                      │
│ BUKTI PEMBAYARAN PRODUK             │
│ Nominal: Rp 110.000                 │
│ [Lihat Bukti]  [Download]           │
│                                      │
│ BUKTI FEE LAYANAN ADMIN             │
│ Nominal: Rp 1.400                   │
│ [Lihat Bukti]  [Download]           │
│                                      │
│ [✅ Verifikasi] [❌ Tolak]          │
└─────────────────────────────────────┘
```

Update `/bakul/konfirmasi-bayar` dan `/admin/konfirmasi-bayar`:
```php
// Tampilkan 2 bukti
<a href="{{ $confirmation->productProofUrl() }}">Bukti Produk</a>
<a href="{{ $confirmation->feeProofUrl() }}">Bukti Fee</a>
```

---

### 4. **Migrasi Data Lama** ❌

Karena ada perubahan struktur, perlu script migrasi data existing:

```php
// database/migrations/2026_12_07_000002_migrate_old_payment_data.php

// Copy proof_file → product_proof_file
// Copy proof_file_2 → fee_proof_file
PaymentConfirmation::whereNull('product_proof_file')->chunk(100, function($confirmations) {
    foreach ($confirmations as $conf) {
        $conf->update([
            'product_proof_file' => $conf->proof_file,
            'fee_proof_file' => $conf->proof_file_2,
        ]);
    }
});
```

---

### 5. **Testing** ❌

Perlu test:
1. ✅ Checkout normal (QR/Bank) → upload 2 bukti
2. ✅ Checkout pickup → upload 1 bukti fee
3. ✅ Verifikasi 2 bukti terpisah
4. ✅ Admin upload rekening/QR sendiri

---

## 📋 RINGKASAN STATUS

| Komponen | Status | Estimasi |
|----------|--------|----------|
| ✅ Migration | Done | - |
| ✅ Models | Done | - |
| ✅ Services | Done | - |
| ✅ Controllers (backend) | Done | - |
| ✅ Checkout view | Done | - |
| ⚠️ Thank-you view | 50% | 2 jam |
| ❌ Admin panel payment | Not started | 1 jam |
| ❌ Verifikasi view update | Not started | 1 jam |
| ❌ Migrasi data lama | Not started | 30 min |
| ❌ Testing | Not started | 1 jam |

**Total sisa**: ~5.5 jam

---

## 🚀 LANGKAH BERIKUTNYA

1. **Update `thank-you.blade.php`** (2 jam)
   - Split UI untuk produk & fee
   - Form upload 2 bukti terpisah
   - Logic pickup mode

2. **Admin panel** (1 jam)
   - Form upload rekening/QR admin
   - Route + controller

3. **Verifikasi panel** (1 jam)
   - Tampilkan 2 bukti
   - Update Bakul & Admin panel

4. **Testing** (1 jam)
   - Test 3 metode pembayaran
   - Test pickup mode
   - Test verifikasi

5. **Migrasi data** (30 min)
   - Script untuk data existing

---

## 💡 CATATAN PENTING

1. **Backward Compatibility**: Kode sudah disiapkan untuk support data lama dengan fallback `proof_file` → `product_proof_file`

2. **Pickup Mode**: Produk otomatis `paid_at` terisi saat upload bukti fee (menandakan produk lunas cash)

3. **Split Payment Flow**:
   - Normal: 2 transfer terpisah (produk + fee)
   - Pickup: 1 transfer (fee saja), produk cash di tempat

4. **UI/UX**: Perlu jelas komunikasikan ke user bahwa ada 2 pembayaran terpisah

---

**Next Action**: Lanjutkan update `thank-you.blade.php` untuk split UI?
