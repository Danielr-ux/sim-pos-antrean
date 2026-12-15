# SISTEM INFORMASI MANAJEMEN KASIR & STOK - BENGKEL IVAN JAYA MOTOR

Aplikasi **Sistem Informasi Manajemen (SIM)** berbasis web yang sederhana, modern, profesional, dan mudah digunakan untuk **Bengkel Ivan Jaya Motor** (Kedungbanteng, Banyumas).

Aplikasi ini berfokus pada pengelolaan **Stok Barang & Sparepart**, **Transaksi Kasir (Point of Sale / POS)**, **Cetak Struk Thermal**, **Laporan Keuangan & Mutasi Stok**, serta **Manajemen Pengguna**.

---

### 🏪 Profil Toko & Usaha
- **Nama Usaha**: BENGKEL IVAN JAYA MOTOR
- **Alamat**: Jl. R Soepeno, Dusun 1, Karang Nangka, Kedungbanteng, Banyumas
- **Kontak / WhatsApp**: 0813-278-4112
- **Kategori Produk**: Ban Motor, Bearing / Laher, Busi & Pengapian, Oli & Pelumas, Sistem Rem & Kampas, Kelistrikan & Lampu, Rantai & CVT, Suku Cadang, Jasa Servis & Pasang

---

## 🌟 Fitur Utama Aplikasi

### 1. Dashboard Ringkasan
- **4 Metrik Utama Real-time**: Total item terdaftar, total stok fisik tersedia, jumlah transaksi hari ini, dan total pendapatan hari ini.
- **Notifikasi Stok Menipis**: Banner peringatan dan daftar barang yang stoknya di bawah batas minimum (khusus barang fisik, tidak termasuk jasa).
- **Grafik Tren Penjualan 7 Hari**: Visualisasi grafik interaktif menggunakan Chart.js.
- **Ringkasan Transaksi Terbaru**: Tabel 6 transaksi terkini lengkap dengan tombol cetak struk cepat.

### 2. Manajemen Stok Barang & Kategori
- **Katalog Barang Lengkap**: Kode SKU, nama barang, kategori, harga beli, harga jual, sisa stok, satuan, dan status stok (*Cukup / Menipis / Habis / Jasa*).
- **Pencarian & Multi-filter**: Filter instan berdasarkan nama, kode barang, kategori, dan kondisi stok.
- **Tambah & Edit Barang**: Dilengkapi tombol **Auto-Generate Kode Barang**, pengaturan harga modal/jual, dan batas minimum stok.
- **Mutasi Stok (Kartu Stok) & Penyesuaian**: Riwayat keluar-masuk stok barang dari transaksi kasir, restock supplier, barang rusak, maupun opname fisik.
- **Kelola Kategori**: Tambah, edit, dan hapus kategori barang.

### 3. Sistem Kasir (Point of Sale / POS)
- **Tampilan Kasir 2 Kolom**: Katalog barang dengan pencarian/filter kategori di kiri, keranjang belanja & pembayaran di kanan.
- **Dukungan Barang & Jasa**: Mendukung penjualan sparepart (dengan validasi ketat & pengurangan stok otomatis) serta item Jasa Servis/Pasang.
- **Keamanan Data ACID**: Penyimpanan transaksi menggunakan PDO `beginTransaction()`, `commit()`, `rollBack()`, dan `FOR UPDATE` row lock.
- **Cetak Struk Pembayaran**: Layout struk thermal standar (58mm/80mm) siap cetak.
- **Riwayat Transaksi**: Filter tanggal, pencarian faktur/pelanggan, detail item, dan cetak ulang struk.

### 4. Manajemen Laporan
- **Navigasi Tab Terpadu**: Penjualan Harian, Penjualan Bulanan, Stok & Nilai Aset, Mutasi Stok, dan Filter Transaksi.
- **Cetak & Ekspor Excel (CSV)**: Seluruh laporan mendukung cetak dokumen (`@media print`) dan ekspor `.csv` UTF-8 BOM.

### 5. Manajemen Pengguna & Pengaturan
- **Role Admin**: Akses penuh ke seluruh menu, inventori, laporan, pengguna, dan pengaturan toko.
- **Role Kasir**: Akses khusus Dashboard, Kasir (POS), dan Riwayat Transaksi (halaman admin dibatasi 403 Forbidden).

---

## 💻 Teknologi yang Digunakan
- **Backend**: PHP Native (PDO Prepared Statements & ACID Transactions)
- **Database**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3, JavaScript Vanilla, Bootstrap 5.3, Bootstrap Icons, Chart.js, SweetAlert2
- **Web Server**: Apache XAMPP

---

## 🚀 Panduan Instalasi & Menjalankan di XAMPP

1. **Jalankan Apache & MySQL** di **XAMPP Control Panel**.
2. **Akses Proyek**:
   - Lokasi di workspace: `D:\KULIAH\SEMESTER 7\CAPSTONE DESIGN AND PROJECT\sim-pos-antrean`
   - URL Browser: `http://localhost/sim-pos-antrean/`
3. **Inisialisasi Database** *(opsional jika belum diimpor)*:
   - Buka `http://localhost/sim-pos-antrean/setup.php` lalu klik **Mulai Inisialisasi Database Otomatis**, atau impor `database/database.sql` via phpMyAdmin.

---

## 🔑 Akun Login Bawaan

| Hak Akses (Role) | Username | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` |
| **Kasir** | `kasir` | `kasir123` |

---

## 📂 Struktur Direktori Proyek

```
sim-pos-antrean/
├── config/
│   ├── database.php          # Koneksi database PDO & error handler
│   ├── app.php               # Konfigurasi BASE_URL, helper rupiah, tanggal indo, flash message
│   └── auth.php              # Session guard & pembatasan hak akses role
├── database/
│   └── database.sql          # File SQL database siap impor di phpMyAdmin
├── assets/
│   └── css/style.css         # Styling modern dark navy, POS layout, struk print
├── includes/
│   ├── header.php            # Head HTML, library CDN, notifikasi badge
│   ├── sidebar.php           # Sidebar navigasi kiri yang ringkas & responsif
│   ├── navbar.php            # Topbar notifikasi stok menipis & profil user
│   ├── report_tabs.php       # Navigasi tab antar halaman laporan
│   └── footer.php            # Penutup layout & skrip global
├── products/                 # CRUD Data Barang & Kategori
├── stock/                    # Mutasi & Penyesuaian Stok
├── pos/                      # Kasir POS, Proses Transaksi, Struk & Riwayat
├── reports/                  # Laporan Harian, Bulanan, Stok, Mutasi, Transaksi & Ekspor CSV
├── users/                    # Manajemen Pengguna (Admin only)
├── settings/                 # Pengaturan Profil Toko & Footer Struk
├── dashboard.php             # Halaman utama dashboard ringkasan
├── login.php                 # Halaman login dengan tombol akun demo
├── logout.php                # Keluar dari sistem
├── setup.php                 # Web installer inisialisasi database otomatis
└── index.php                 # Redirect ke dashboard atau login
```
