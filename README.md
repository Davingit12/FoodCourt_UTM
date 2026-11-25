# SISTEM INFORMASI TERPADU PENGELOLAAN FOOD COURT
## UNIVERSITAS TRUNODJOYO MADURA (UTM)

Proyek ini dikembangkan guna memenuhi tugas **Capstone Project** Program Studi Sistem Informasi, Jurusan Teknik Informatika, Fakultas Teknik, Universitas Trunodjoyo Madura (2026).

- **Dosen Pengampu:** Ibu Dr. Yeni Kustiyahningsih, S.Kom., M.Kom.
- **Ketua Kelompok:** Davin Zanjabyla A. (240441100020)
- **Anggota Kelompok:**
  - Galih Samudra Mubin (240441100105)
  - Frasinka Josa Anassya (240441100028)
  - Moh Irsyad Abdillah (240441100017)

---

## 🌟 Fitur Utama Sistem (Sesuai Proposal Bab I - III)

### 1. Panel Admin Pusat (Pengelola Food Court UTM)
- **Dashboard Eksekutif:** Visualisasi 4 metrik utama (Total Tenant, Tenant Aktif, Penjualan Hari Ini, Tagihan Belum Lunas), grafik tren penjualan 7 hari interaktif (Chart.js), dan tombol akses cepat.
- **Kelola Data & Akun Tenant:** Manajemen master tenant (tambah, edit, hapus, filter, atur penanggung jawab, kontak, lokasi stand, username & password).
- **Kelola Tagihan Sewa:** Pembuatan tagihan sewa bulanan, jatuh tempo, nominal, dan pemantauan status tagihan.
- **Verifikasi Pembayaran Sewa:** Memeriksa bukti transfer/slip pembayaran tenant, menyetujui (approve) hingga status Lunas otomatis, atau menolak dengan catatan.
- **Riwayat Pembayaran Sewa:** Arsip lengkap seluruh histori pembayaran sewa stand dengan filter status.
- **Rekapitulasi Penjualan Food Court:** Mengagregasi data penjualan dari seluruh tenant per periode bulan, kalkulasi kontribusi persen omset per tenant, omset tunai vs QRIS, dan cetak laporan resmi untuk pimpinan universitas.
- **Laporan Penjualan:** Statistik rentang tanggal, total transaksi, tenant terlaris, dan grafik tren.
- **Profil Admin:** Pengaturan data profil dan keamanan kata sandi.

### 2. Panel Tenant (Stand / Usaha Food Court)
- **Dashboard Tenant:** Ringkasan omset hari ini, pesanan hari ini, total menu aktif, status tagihan sewa, dan grafik omset harian toko.
- **Sistem Kasir (POS):**
  - Pemilihan menu berbasis kartu visual dan filter kategori.
  - Keranjang pesanan dinamis (+ / - kuantitas, subtotal otomatis).
  - Pilihan metode bayar **Cash** (kalkulator uang tunai & kembalian otomatis) dan **QRIS** (tampilan kode QRIS dinamis untuk scan smartphone).
  - Cetak Struk Kasir Thermal (format struk 80mm standar kasir, print preview browser).
- **Produk & Menu:** Tambah, ubah foto/kategori/harga, stok, ketersediaan (Tersedia / Habis).
- **Riwayat Transaksi:** Riwayat seluruh pesanan, detail isi struk, dan pencarian transaksi.
- **Laporan Penjualan Toko:** Filter rentang tanggal, omset, rata-rata transaksi, menu terlaris, dan ekspor/cetak.
- **Pembayaran Sewa Stand:** Informasi rekening resmi UTM (BSI & Mandiri), form upload bukti transfer untuk verifikasi admin.
- **Riwayat Sewa Stand:** Catatan histori sewa toko.
- **Profil Tenant:** Update nama stand, pemilik, nomor WhatsApp, email, dan password.

---

## 💻 Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| **Bahasa Pemrograman Back-End** | PHP 8.x (Native Modern & Bersih) |
| **Basis Data** | MySQL 8.x / MariaDB (Dilengkapi SQLite Auto-Fallback) |
| **Front-End & Styling** | HTML5, Tailwind CSS, Custom Theme UTM Navy & Gold |
| **Grafik & Visualisasi** | Chart.js 4.x |
| **Ikon** | Font Awesome 6.x |
| **Struk Kasir** | Format Cetak Thermal Print Ready (CSS `@media print`) |

---

## 🔑 Akun Demo Siap Pakai

Sistem telah dilengkapi data awal (seed data) yang persis seperti pada mock-up proposal:

| Peran | Username | Password | Deskripsi Stand |
|---|---|---|---|
| **Admin Pusat** | `admin` | `admin123` | Pengelola Pusat Food Court UTM |
| **Tenant 1** | `tenant` | `tenant123` | Kantin Sejahtera (Stand A-01) |
| **Tenant 2** | `kopi` | `tenant123` | Kopi Kampus (Stand B-02) |
| **Tenant 3** | `dapur` | `tenant123` | Dapur Madura (Stand C-03) |

---

## 🚀 Cara Menjalankan Program

### Cara 1: Menggunakan PHP Built-in Server (Paling Cepat & Praktis)

1. Buka folder proyek ini di terminal / PowerShell:
   ```powershell
   cd C:\Users\User\.gemini\antigravity\scratch\foodcourt-utm
   ```
2. Jalankan perintah server:
   ```powershell
   php -S localhost:8000
   ```
   *Atau cukup klik dua kali file **`start-server.bat`** pada Windows Explorer.*
3. Buka browser dan akses alamat:
   👉 **http://localhost:8000**

---

### Cara 2: Menjalankan di Laragon / XAMPP

1. Buat symbolic link atau salin folder `foodcourt-utm` ke folder web server:
   - Laragon: `C:\laragon\www\foodcourt-utm`
   - XAMPP: `C:\xampp\htdocs\foodcourt-utm`
2. Pastikan service Apache dan MySQL sudah diaktifkan (Start All).
3. Import file database:
   - Buka phpMyAdmin (`http://localhost/phpmyadmin`)
   - Buat database baru bernama: `foodcourt_utm`
   - Import file: `database/database.sql`
4. Buka browser dan akses:
   👉 **http://localhost/foodcourt-utm**

---

## 📂 Struktur Direktori Proyek

```text
foodcourt-utm/
├── assets/
│   ├── css/
│   │   └── style.css            # Styling kustom tema UTM Navy-Gold & Struk Thermal
│   └── img/
│       └── uploads/             # Direktori penyimpanan bukti transfer & foto menu
│           ├── products/
│           └── sewa/
├── config/
│   ├── app.php                  # Konfigurasi aplikasi & helper functions
│   └── database.php             # Koneksi PDO MySQL (dengan SQLite fallback)
├── database/
│   ├── database.sql             # Skema DDL & DML lengkap MySQL
│   └── migrate.php              # Script migrasi & reset data via web/CLI
├── includes/
│   ├── auth.php                 # Middleware otentikasi & kontrol hak akses
│   ├── header.php               # Komponen header, navigasi atas & flash message
│   ├── sidebar.php              # Navigasi sidebar dinamis (Admin / Tenant)
│   └── footer.php               # Komponen footer & modal controller
├── admin/
│   ├── index.php                # Dashboard Admin & Grafik 7 Hari
│   ├── tenant.php               # CRUD Data & Akun Tenant
│   ├── tagihan.php              # Kelola Tagihan Sewa Bulanan
│   ├── pembayaran.php           # Verifikasi Pembayaran Sewa (Setujui/Tolak)
│   ├── riwayat_sewa.php         # Riwayat Seluruh Pembayaran Sewa
│   ├── rekap.php                # Rekapitulasi Penjualan Seluruh Tenant UTM
│   ├── laporan.php              # Laporan & Statistik Penjualan Global
│   └── profil.php               # Profil Pengelola Food Court
├── tenant/
│   ├── index.php                # Dashboard Tenant & Omset
│   ├── kasir.php                # Kasir POS Interaktif (Cash/QRIS & Cetak Struk)
│   ├── produk.php               # CRUD Daftar Produk & Menu Stand
│   ├── riwayat.php              # Riwayat Transaksi Penjualan Stand
│   ├── laporan.php              # Laporan Penjualan Harian/Bulanan Stand
│   ├── sewa.php                 # Form Pengajuan Pembayaran Sewa Stand
│   ├── riwayat_sewa.php         # Riwayat Tagihan & Pembayaran Sewa Stand
│   └── profil.php               # Profil Toko & Pengaturan Akun
├── api/
│   ├── kasir_order.php          # AJAX Handler pembuatan pesanan kasir
│   └── cetak_struk.php          # JSON data struk transaksi kasir
├── index.php                    # Router otomatis (Redirect login / dashboard)
├── login.php                    # Halaman login split-screen bertema UTM
├── logout.php                   # Logout & destroy session
├── start-server.bat             # Launcher praktis 1-klik di Windows
└── README.md                    # Dokumentasi lengkap proyek
```

---

*Disusun dengan bangga untuk Universitas Trunodjoyo Madura (2026).*
