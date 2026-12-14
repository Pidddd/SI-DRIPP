# SI-DRIPP — Sistem Informasi Pendataan Stok dan Transaksi Grosir

> **Mitra Industri:** CV Mitra Kembar Pradipta (MKP Store Malang)  
> **Live Demo:** [https://si-dripp.onrender.com](https://si-dripp.onrender.com)

**SI-DRIPP** adalah aplikasi sistem informasi berbasis web yang dirancang untuk mendigitalkan dan mengotomatisasi proses bisnis distribusi grosir pada **CV Mitra Kembar Pradipta (MKP Store Malang)**. Sistem ini mengintegrasikan pengelolaan katalog produk, pelacakan stok gudang berbasis kedaluwarsa (*First Expired, First Out* / FEFO), pemrosesan transaksi kasir (*Point of Sales*), pencetakan nota A5 digital, manajemen piutang pelanggan (*Term of Payment* / TOP), hingga pelaporan penjualan secara terpusat.

---

## Fitur Utama

- **Autentikasi Multi-Role & Keamanan Akun:** Kontrol akses berbasis peran (`super_admin`, `admin`, `kasir`, `staf_gudang`), perlindungan sesi terpusat, serta pemulihan kata sandi menggunakan kode OTP via email (Brevo API).
- **Dasbor Analitik & Peringatan Dini:** Ringkasan total produk, kategori, transaksi harian, akses cepat operasional, serta notifikasi otomatis untuk stok kritis (`< 12 botol` / `2 karton`).
- **Manajemen Master Data:** Pengelolaan terpusat untuk kategori produk, katalog produk (konversi `1 karton = 6 botol`), data mitra pelanggan (PT/HORECA), dan manajemen akun staf.
- **Inventaris Gudang Berbasis FEFO:**
  - Pencatatan penerimaan barang masuk (*restock*) per kode *batch* dan tanggal kedaluwarsa.
  - Pencatatan barang rusak/cacat (*defect*) beserta alasan kerusakan.
  - Audit penyesuaian stok fisik vs sistem (*stock opname*).
- **Kasir Point of Sales (POS) & Nota A5:**
  - Kalkulasi otomatis diskon grosir untuk pembelian minimal 2 karton, pemisahan biaya ongkos kirim, serta pencatatan sumber transaksi (`Umum` / `Shopee`).
  - Dukungan pembayaran **Tunai/Lunas** maupun **Piutang Tempo (TOP)** dengan pemotongan stok *batch* FEFO secara otomatis.
  - Cetak nota transaksi ukuran **A5 Landscape** siap cetak lengkap dengan stempel digital perusahaan.
- **Manajemen Piutang (TOP):** Pemantauan tagihan jatuh tempo dengan prioritas *overdue*, pelunasan transaksi, serta tombol pengingat tagihan WhatsApp sekali klik.
- **Rekap Laporan Penjualan & Ekspor:** Filter riwayat transaksi berdasarkan rentang tanggal, perhitungan otomatis omzet dan estimasi laba kotor, serta ekspor laporan ke format **PDF**, **Excel**, dan **Google Sheets**.

---

## Matriks Hak Akses Pengguna

Sistem bersifat tertutup (pendaftaran akun hanya dikelola oleh Super Admin) dengan 4 peran utama:

| Role | Tanggung Jawab & Hak Akses Utama |
| :--- | :--- |
| **`super_admin`** | Akses penuh ke seluruh modul operasional serta manajemen pendaftaran, pembaruan, dan penghapusan akun pengguna. |
| **`admin`** | Dasbor analitik, manajemen kategori, master produk, data mitra pelanggan, manajemen piutang (TOP), dan rekap laporan penjualan. |
| **`kasir`** | Pemrosesan transaksi pada layar Kasir POS, pencetakan nota A5, pemantauan riwayat transaksi, dan pengelolaan piutang pelanggan. |
| **`staf_gudang`** | Pemantauan stok per *batch* FEFO, input barang masuk (*restock*), pencatatan barang cacat (*defect*), dan pelaksanaan *stock opname*. |

---

## Arsitektur & Teknologi

Proyek ini dikembangkan menggunakan pendekatan **PHP Native Prosedural Terstruktur** tanpa *framework* pihak ketiga untuk menjaga performa eksekusi yang ringan dan pemeliharaan kode yang transparan:

- **Backend:** PHP 8.2 (Prosedural Terstruktur, pemisahan lapisan tampilan antarmuka dan skrip pemrosesan `process/`)
- **Database:** PostgreSQL (Supabase Cloud & PostgreSQL Lokal)
- **Frontend:** HTML5, CSS3 (*Custom Bento Grid & Responsive Layout*), Vanilla JavaScript
- **Deployment & Kontainer:** Docker (`php:8.2-apache`) pada Render Web Service

---

## Struktur Direktori Produksi

```text
SI-DRIPP/
├── assets/
│   ├── css/
│   │   └── style.css              # Stylesheet utama aplikasi & tampilan cetak nota
│   ├── img/                       # Logo perusahaan, stempel digital, & gambar produk
│   └── js/
│       └── app.js                 # Logika interaktif antarmuka pengguna
├── config/
│   ├── auth_guard.php             # Middleware validasi sesi dan pembatasan hak akses role
│   ├── bootstrap.php              # Inisialisasi sesi, zona waktu WIB, konstanta BASE_PATH & BASE_URL
│   ├── database.example.php       # Contoh template konfigurasi koneksi database
│   ├── database.php               # Koneksi PostgreSQL berbasis environment variable
│   ├── env.php                    # Pembaca konfigurasi file .env lokal
│   └── helper.php                 # Fungsi bantuan pemformatan mata uang, tanggal, & utilitas
├── docs/
│   └── sidripp_database.sql       # Skema lengkap tabel, relasi, constraint, dan data awal PostgreSQL
├── layouts/
│   ├── footer.php                 # Penutup struktur HTML & pemuatan skrip global
│   ├── header.php                 # Pembuka struktur HTML, metadata, & stylesheet
│   ├── mock_data.php              # Struktur referensi pendukung komponen layout
│   └── sidebar.php                # Navigasi menu dinamis sesuai role pengguna
├── modules/
│   ├── auth/                      # Autentikasi login, logout, lupa password, & verifikasi OTP
│   ├── categories/                # Pengelolaan kategori produk
│   ├── customers/                 # Pengelolaan data mitra pelanggan (PT/HORECA)
│   ├── dashboard/                 # Dasbor ringkasan operasional & peringatan stok kritis
│   ├── inventory/                 # Manajemen stok batch FEFO, barang masuk, defect, & stock opname
│   ├── products/                  # Manajemen katalog master produk
│   ├── receivables/               # Manajemen piutang tempo (TOP) & pengingat tagihan
│   ├── reports/                   # Rekapitulasi penjualan & ekspor PDF, Excel, Google Sheets
│   ├── transactions/              # Kasir POS, riwayat transaksi, & cetak nota A5
│   └── users/                     # Manajemen akun & hak akses staf
├── .dockerignore                  # Daftar pengecualian build image Docker
├── .env.example                   # Template variabel lingkungan (.env)
├── .gitignore                     # Daftar file sensitif & lokal yang dikecualikan dari Git
├── Dockerfile                     # Konfigurasi container PHP 8.2 Apache + ekstensi PostgreSQL/ZIP/GD
├── index.php                      # Entry point & pengarah sesi pengguna
└── README.md                      # Dokumentasi utama proyek
```

---

## Panduan Instalasi & Konfigurasi Lokal

### Prasyarat
- PHP 8.2+ dengan ekstensi `pgsql`, `pdo_pgsql`, `zip`, dan `gd` aktif (misalnya melalui **Laragon** atau **XAMPP**)
- **PostgreSQL 14+** (lokal atau instance Supabase)
- Web server **Apache** dengan `mod_rewrite` aktif

### Langkah Menjalankan Aplikasi
1. **Clone Repositori**
   ```bash
   git clone https://github.com/Pidddd/SI-DRIPP.git
   cd SI-DRIPP
   ```
2. **Konfigurasi Environment Variables**
   Salin file `.env.example` menjadi `.env`, lalu sesuaikan kredensial database dan API:
   ```bash
   cp .env.example .env
   ```
   Isi parameter utama pada `.env`:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (kredensial PostgreSQL)
   - `BREVO_API_KEY`, `BREVO_SENDER_EMAIL`, `BREVO_SENDER_NAME` *(opsional, untuk fitur OTP reset password)*
   - `GSHEET_WEBAPP_URL`, `GSHEET_SECRET_TOKEN` *(opsional, untuk fitur ekspor langsung ke Google Sheets)*
3. **Inisialisasi Database PostgreSQL**
   - Buat database baru (misalnya `sidripp_db`) melalui pgAdmin, DBeaver, atau terminal `psql`.
   - Jalankan skrip skema dari `docs/sidripp_database.sql`.
4. **Jalankan Server Lokal**
   - Letakkan folder proyek di direktori root server lokal (misalnya `C:\laragon\www\SI-DRIPP`) dan nyalakan service **Apache** serta **PostgreSQL**.
   - Buka browser dan akses `http://localhost/SI-DRIPP`.

---

## Tim Pengembang

**Kelompok 4 — Tim 404: Sleep Not Found**  
Program Studi D-IV Teknik Informatika (Kelas TI-2B)  
Jurusan Teknologi Informasi — Politeknik Negeri Malang  
*Project Based Learning (PBL) Semester Gasal 2026/2027*

| Nama Lengkap | NIM | Peran dalam Tim |
| :--- | :---: | :--- |
| **Ahmad Rafid Riqkullah** | `254107020078` | Project Manager & Database Engineer |
| **I Gusti Agung Timothy P.A.P.** | `254107020157` | Front-End Developer & Documentation |
| **Inas Asami El Murtadho** | `254107020165` | Front-End Developer & UI/UX Designer |
| **Muhammad Toriq Januarsyah** | `254107020075` | Back-End Developer & Quality Assurance |
