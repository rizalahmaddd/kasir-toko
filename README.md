# Kasir Toko (Web POS)

[![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Livewire](https://img.shields.io/badge/Livewire-3.x-FB70A9?logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Multi-Tenant](https://img.shields.io/badge/Multi--Tenant-SaaS-8A2BE2)](docs/ARCHITECTURE.md#2-arsitektur-multi-tenant-saas)
[![Tests](https://img.shields.io/badge/Tests-472_passed-success?logo=pest&logoColor=white)](#pengujian--kualitas-kode)

Aplikasi kasir (Point of Sale) modern berbasis web, dirancang responsif untuk tablet, smartphone, maupun komputer kasir. Dibangun di atas **Laravel 11**, **Livewire 3**, **Alpine.js**, dan **Tailwind CSS**.

Aplikasi ini siap digunakan langsung sebagai **SaaS Multi-Tenant** (banyak toko dalam satu instalasi dengan isolasi data ketat) ataupun sebagai aplikasi kasir toko mandiri (*single-tenant*).

---

## ✨ Fitur Unggulan

### 🛒 Layar Kasir Cepat & Responsif (`/kasir`)
- **Katalog & Navigasi Cepat**: Pencarian instan nama/SKU, filter kategori, penanda stok habis, dan tata letak ramah sentuh.
- **Dukungan Barcode**: Scan menggunakan scanner barcode USB/Bluetooth otomatis tanpa perlu klik kolom input, atau gunakan kamera perangkat.
- **Kalkulasi Fleksibel**: Kuantitas desimal untuk barang timbangan, diskon per barang atau diskon total (persen/nominal), dan pengaturan pajak opsional.
- **Pintasan Keyboard**: Akses kilat di laptop/PC (`F2` cari barang, `F9` buka modal bayar, `Enter` proses transaksi).

### 💳 Pembayaran Lengkap & QRIS Dinamis
- **Metode Pembayaran**: Tunai dengan pilihan pecahan uang & hitung kembalian otomatis, QRIS, transfer bank, kartu debit/kredit, pembayaran campuran (*split payment*), dan kasbon/piutang.
- **QRIS Dinamis Otomatis**: Cukup unggah gambar QRIS statis toko; aplikasi secara otomatis mengonversinya menjadi QR dinamis bernominal tagihan pas (EMVCo compliance).
- **Layar Pelanggan (Customer Display)**: Tampilkan daftar belanjaan, total tagihan, kode QRIS, dan slideshow promo secara realtime di tablet/monitor hadap pembeli via WebSocket.
- **Cetak Struk Thermal**: Format cetak struk 58mm & 80mm langsung ke printer thermal browser/Bluetooth, atau kirim struk langsung ke nomor WhatsApp pembeli.

### 🏢 Arsitektur Multi-Tenant (SaaS Ready)
- **10 Preset Industri**: Wizard persiapan toko sekali klik untuk Warung, Minimarket, Kafe, Restoran, Toko Fashion, Bangunan, Konter Pulsa, Apotek, Bakery, atau Toko Umum.
- **Paket & Siklus Langganan**: Manajemen paket Free, Trial, Pro, dan Lifetime. Dilengkapi integrasi pembayaran otomatis SumoPod QRIS dan webhook perpanjangan instan.
- **Panel Pengelola Platform (`/platform`)**: Manajemen seluruh penyewa toko, pantau omzet langganan, jejak audit aktivitas admin, backup database, dan mode impersonasi dukungan teknis.

### 📦 Manajemen Inventori & Data
- **Stok Akurat**: Lacak riwayat mutasi stok, stok masuk dengan HPP rata-rata tertimbang, stok opname fisik, dan kartu stok.
- **Impor Massal Excel/CSV**: Tambahkan ratusan produk beserta kategori dan stok awal dalam hitungan detik.
- **Ekspor Data Mandiri**: Pemilik toko dapat mengunduh arsip ZIP berisi seluruh data transaksi dan produk dalam format CSV kapan saja.

### 📱 Autentikasi Modern & Mobile Companion
- **Social Login**: Masuk cepat dengan akun Google dan Apple.
- **Kepatuhan Store**: Dilengkapi halaman publik Kebijakan Privasi, Syarat Layanan, dan Form Permintaan Hapus Akun mandiri.
- **Aplikasi Mobile Flutter**: Terintegrasi penuh dengan REST API v1 aplikasi pendamping [Kasir Toko Mobile](../kasir-toko-mobile).

---

## 🛡️ Penanganan Kasus Khusus (Edge Cases)

| Skenario | Solusi Sistem |
|---|---|
| Tombol bayar tertekan dobel / koneksi lambat | `client_uuid` mencegah transaksi ganda tercatat dobel di server |
| Halaman ter-refresh / tab browser tertutup | Keranjang otomatis dipulihkan dari penyimpanan lokal perangkat |
| Harga atau ketersediaan stok berubah saat transaksi berlangsung | Sistem menolak checkout, memperbarui data terbaru, dan meminta konfirmasi kasir |
| Dua kasir menjual sisa stok terakhir bersamaan | Pessimistic locking di tingkat database menjamin stok tidak minus |
| Kasir lupa menutup shift kerja | Pengingat visual muncul di dashboard pemilik toko dan layar kasir |

---

## ⚡ Cara Instalasi Cepat (Quick Start)

### Prasyarat
- PHP 8.3 atau lebih baru (ekstensi: `pdo_sqlite` / `pdo_mysql`, `mbstring`, `gd` / `imagick`)
- Composer
- Node.js & NPM

### Langkah Instalasi
1. **Clone repositori**:
   ```bash
   git clone https://github.com/rizalahmaddd/kasir-toko.git
   cd kasir-toko
   ```

2. **Jalankan instalasi otomatis**:
   ```bash
   composer run setup
   ```
   *Perintah ini akan menginstal dependensi, membuat file `.env`, generate `APP_KEY`, menyiapkan database, dan menjalankan instalasi awal.*

3. **Jalankan server aplikasi**:
   ```bash
   composer run dev
   ```
   Aplikasi siap diakses di [http://localhost:8000](http://localhost:8000).

---

## 👥 Akun Demo Bawaan

Jika Anda menjalankan seeder pengembangan (`php artisan migrate:fresh --seed`), gunakan akun berikut (password: `password`):

| Peran | Email / Login | Lingkup Akses |
|---|---|---|
| **Admin Platform** | `platform@demo.com` | Mengelola seluruh penyewa toko di panel `/platform` |
| **Pemilik Toko (Superadmin)** | `owner@demo.com` | Akses penuh seluruh modul bisnis, laporan, dan pengaturan toko |
| **Kasir** | `kasir@demo.com` | Layar kasir POS, shift kasir, dan penerimaan transaksi |
| **Staf Gudang** | `staff@demo.com` | Akses manajemen katalog produk dan mutasi stok |

---

## 🧪 Pengujian & Kualitas Kode

Proyek ini menerapkan standar pengujian ketat untuk menjamin keandalan transaksi:

```bash
php artisan test --compact     # Menjalankan 472 unit & feature tests (Pest)
vendor/bin/phpstan analyse     # Analisis statis tipe data (Larastan)
vendor/bin/pint                # Standarisasi gaya penulisan kode (Laravel Pint)
```

---

## 📚 Dokumentasi Teknis Lanjutan

Untuk developer yang ingin mempelajari cara kerja arsitektur sistem secara mendalam, silakan baca:
- [**Dokumentasi Arsitektur & SaaS Guide**](docs/ARCHITECTURE.md):
  - Cara kerja isolasi tenant & middleware `IdentifyTenant`
  - Struktur integrasi webhook payment gateway & Svix HMAC
  - Detail gating perizinan & proteksi reverse proxy / CSP

---

## 📱 Aplikasi Mobile

Aplikasi client Flutter untuk smartphone dan tablet tersedia di repositori:
👉 **[Kasir Toko Mobile (Flutter)](../kasir-toko-mobile)**

---

## ☕ Dukung & Donasi (Support / Donation)

Jika proyek ini bermanfaat bagi usaha atau proyek Anda, Anda dapat memberikan dukungan dan apresiasi pengembangan melalui **QRIS**:

<p align="center">
  <img src="docs/qris.png" width="280" alt="QRIS Donasi - RZ Printing" />
  <br>
  <em>Scan QRIS menggunakan BCA, Mandiri, BRI, BNI, GoPay, OVO, DANA, ShopeePay, atau aplikasi mobile banking lainnya.</em>
</p>

---

## 📬 Kontak & Pengembang

Dikembangkan oleh **rizalahmaddd**:
- **WhatsApp**: [+62 857-7777-5477](https://wa.me/6285777775477)
- **GitHub**: [@rizalahmaddd](https://github.com/rizalahmaddd)
- **Lokasi**: Kota Malang, Jawa Timur, Indonesia

Untuk diskusi teknis, konsultasi implementasi SaaS, atau kerja sama kustomisasi, silakan hubungi kontak di atas.
