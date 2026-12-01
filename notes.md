# 📌 Gambaran Lengkap Struktur Folder SI-DRIPP & Pembagian PIC Revisi Dosen

- **`assets/`** (Frontend - Kumpulan file pendukung desain visual)
  - `css/style.css` (Frontend - Mengatur warna, tata letak, accordion batch, modal POS, & highlight merah overdue) **'_inas_'**, **'_timothy_'**
  - `js/app.js` (Frontend - Mengatur interaksi browser seperti pop-up/klik)
  - `img/` (Frontend - Tempat menyimpan logo dan gambar aplikasi)

- **`layouts/`** (Frontend - Kerangka UI global yang dipanggil di semua modul)
  - `header.php` (Frontend - Tag pembuka HTML, head tags & pemanggilan CSS)
  - `sidebar.php` (Frontend - Menu navigasi kiri berbasis Role RBAC)
  - `footer.php` (Frontend - Tag penutup HTML dan pemanggilan JS)
  - `mock_data.php` (Frontend - Dummy data statis sementara)

- **`config/`** (Backend - Mesin inti dan pengaturan aplikasi) **'_rafid_'**
  - `bootstrap.php` (Backend - Inisialisasi awal. Semua file UI cukup panggil file ini di baris 1)
  - `auth_guard.php` (Backend - Mengecek session login dan hak akses role)
  - `database.php` & `database.example.php` (Backend - Koneksi PostgreSQL Supabase via `pg_connect`)
  - `helper.php` (Backend - Kumpulan fungsi rumus bantuan prosedural)

- **`docs/`** (Dokumen referensi tim & skema database) **'_rafid_'**, **'_timothy_'**
  - `sidripp_database.sql` (Database - DDL 9 tabel 3NF, View, Trigger FEFO, Batch Expired, & Tabel `customers`) **'_rafid_'**
  - `PANDUAN_KODE_TIM.md` (Dokumentasi panduan arsitektur & persiapan tanya jawab sidang)
  - `WBS_Revisi_Dosen.md` (Tabel WBS Tracker terbaru pasca-revisi dosen + Prompt AI siap pakai per anggota)

- **`modules/`** (Ruang kerja utama fitur aplikasi — **1 File = 1 PIC Bebas Konflik**)
  - **`auth/`** (Modul Login & Lupa Password — **Revisi Poin 9**)
    - `login.php` (Frontend - Layar antarmuka form login + link Lupa Password) **'_inas_'**
    - `forgot_password.php` (Frontend - Layar form verifikasi & reset password baru) **'_inas_'**
    - `process/login.php` (Backend - Mengecek kecocokan password ke database & set session) **'_toriq_'**
    - `process/forgot_password.php` (Backend - Validasi identitas & update `password_hash` ke tabel `users`) **'_toriq_'**
    - `process/logout.php` (Backend - Menghapus sesi login) **'_toriq_'**

  - **`categories/`** (Modul Kategori Produk)
    - `index.php` (Frontend - Menampilkan layar tabel daftar kategori) **'_inas_'**
    - `create.php` (Frontend - Menampilkan layar form tambah/edit kategori) **'_inas_'**
    - `process/create.php` (Backend - Mengeksekusi simpan/ubah/hapus kategori ke database) **'_rafid_'**

  - **`dashboard/`** (Modul Halaman Utama)
    - `index.php` (Frontend - Menampilkan layar ringkasan statistik & peringatan stok kritis) **'_timothy_'**

  - **`inventory/`** (Modul Gudang Fisik — **Revisi Poin 2, 3, & 4**)
    - `index.php` (Frontend - Tabel stok fisik dengan Bulk Mass Update `[-][+]` + Save All & Accordion `^`/`v` Expired Date per Batch) **'_timothy_'**
    - `stock_in.php` (Frontend - Form pencatatan barang masuk khusus Batch Baru + Input Tanggal Kedaluwarsa) **'_timothy_'**
    - `defect.php` (Frontend - Tabel Bulk Input barang rusak/cacat `[-][+]` dengan 1 tombol Save All) **'_inas_'**
    - `opname.php` (Frontend - Tabel Bulk Audit perbandingan stok sistem vs fisik dengan 1 tombol Save All) **'_timothy_'**
    - `process/stock_in.php` (Backend - Eksekusi Bulk Update stok & simpan Batch Baru beserta `expired_date`) **'_toriq_'**
    - `process/defects.php` (Backend - Eksekusi Bulk Input potong stok barang defect secara atomik) **'_toriq_'**
    - `process/stock_opname.php` (Backend - Eksekusi Bulk Sinkronisasi selisih audit & auto-cut batch expired) **'_rafid_'**

  - **`products/`** (Modul Master Data Produk — **Revisi Poin 1**)
    - `index.php` (Frontend - Menampilkan layar tabel daftar barang/katalog) **'_inas_'**
    - `create.php` (Frontend - Form tambah/edit produk TANPA input jumlah stok) **'_inas_'**
    - `process/create.php` (Backend - Simpan produk baru dengan `stok_aktual = 0` & edit tanpa menyentuh stok) **'_rafid_'**

  - **`receivables/`** (Modul Manajemen Piutang TOP & Pelunasan — **Revisi Poin 8**)
    - `index.php` (Frontend - Tabel piutang dengan prioritas `ORDER BY` Overdue di paling atas & highlight merah menyala) **'_inas_'**
    - `process/update_status.php` (Backend - Eksekusi pelunasan tagihan) **'_toriq_'**

  - **`reports/`** (Modul Laporan)
    - `index.php` (Frontend - Menampilkan layar rekapitulasi dari `v_laporan_penjualan` & GROUP BY/HAVING) **'_timothy_'**
    - `process/export_pdf.php` (Backend - Eksekusi cetak PDF laporan dengan query CTE) **'_rafid_'**
    - `process/delete_report.php` (Backend - Eksekusi hapus rekap dengan otorisasi PIN) **'_rafid_'**

  - **`transactions/`** (Modul Kasir / POS — **Revisi Poin 6**)
    - `index.php` (Frontend - Layar utama kasir POS + Searchable Dropdown Mitra PT + Auto-fill Data PJ + Modal Tambah Mitra Baru) **'_timothy_'**
    - `history.php` (Frontend - Riwayat transaksi harian) **'_timothy_'**
    - `print_invoice.php` (Frontend - Desain struk nota resmi) **'_timothy_'**
    - `process/create_customer.php` (Backend - Simpan data pelanggan/Mitra PT baru dari Modal POS ke tabel `customers`) **'_toriq_'**
    - `process/checkout.php` (Backend - Eksekusi simpan nota dengan `customerid_customer`, validasi subquery stok, & trigger potong stok) **'_toriq_'**

  - **`users/`** (Modul Pengguna Aplikasi)
    - `index.php` (Frontend - Menampilkan layar tabel daftar akun karyawan) **'_inas_'**
    - `create.php` (Frontend - Menampilkan layar form tambah/edit akun) **'_inas_'**
    - `process/create.php` (Backend - Mengeksekusi simpan akun baru ke database) **'_rafid_'**

- **File di Luar (Root):**
  - `index.php` (Backend - Mengarahkan pengunjung web ke login atau dashboard sesuai session)

---

**🔑 KUNCI SINGKAT UNTUK TIM:**

1. Jika file berada di area **luar folder `process/`** (seperti `index.php`, `create.php`, atau `forgot_password.php`), itu adalah **FRONTEND**. Tugasnya mendesain tampilan HTML dan membaca data `SELECT`.
2. Jika file berada di **dalam folder `process/`**, itu adalah **BACKEND**. Tugasnya MURNI PHP Prosedural (`pg_query_params`) untuk menyimpan, mengubah, atau menghapus data ke database. **DILARANG KERAS ada desain tag HTML di dalam folder `process/`**.


---

# Catatan Lengkap Presentasi & Tanya Jawab Basis Data Lanjut (Milestone 3 — SI-DRIPP)

Panduan cepat 3 bagian siap buka saat presentasi & live demo di kelas: peta nomor baris kode persis, jawaban siap ucap untuk pertanyaan jebakan dosen, serta kamus istilah PHP–PostgreSQL yang dipakai di proyek SI-DRIPP.

---

## Bagian 1: Peta Lokasi Eksak Semua Requirement Basis Data Lanjut (File & Nomor Baris)

Gunakan tabel ini saat dosen bertanya *"Coba tunjukkan kodingan View / Trigger / CTE-nya di file mana dan baris berapa?"*

| No | Requirement Basis Data Lanjut | File Definisi / Sumber & Baris Eksak | File Pemakaian di PHP & Baris Eksak |
| :-: | :--- | :--- | :--- |
| **1** | **Database View** (`v_laporan_penjualan`) | `docs/sidripp_database.sql` (**baris 105–116**) | `modules/reports/index.php` (**baris 110–115**) — Kartu 5 item transaksi terbaru |
| **2** | **Database Trigger FEFO** (`trigger_kurangi_stok` & `kurangi_stok_otomatis()`) | Fungsi: `docs/sidripp_database.sql` (**baris 119–157**)<br>Trigger: `docs/sidripp_database.sql` (**baris 308–312**) | `modules/transactions/process/checkout.php` (**baris 186–188**: `INSERT INTO transaction_details` yang otomatis memicu trigger; blok `BEGIN` baris 62, `COMMIT` baris 195, `ROLLBACK` baris 200) |
| **3** | **Stored Function Auto-Expired** (`proses_batch_kedaluwarsa()`) | `docs/sidripp_database.sql` (**baris 160–198**) | `modules/inventory/index.php` (**baris 22** — otomatis jalan saat halaman gudang dibuka) & `modules/inventory/process/stock_opname.php` (**baris 83** — sebelum simpan audit opname) |
| **4** | **Multi-Table `LEFT JOIN` + `GROUP BY` + `HAVING`** | Referensi di `docs/sidripp_database.sql` (**baris 316–331**) | `modules/reports/index.php` (**baris 47–61**, klausa `HAVING` persis di **baris 59**) — Rekap omzet, HPP, & laba per kategori |
| **5** | **Join 4 Tabel + Agregasi 30 Hari** (7 Produk Best Seller) | Referensi di `docs/sidripp_database.sql` (**baris 334–348**) | `modules/transactions/index.php` (**baris 29–41**, `INTERVAL '30 days'` di **baris 36**, `LIMIT 7` di **baris 40**) |
| **6** | **Correlated Scalar Subquery** | Referensi di `docs/sidripp_database.sql` (**baris 351–367**) | `modules/transactions/history.php` (**baris 42–52**, subquery `total_botol` di **baris 46–48**) *(plus bonus subquery cek stok di `checkout.php` **baris 175–179**)* |
| **7** | **CTE 3 Tahap (`WITH`)** | Referensi di `docs/sidripp_database.sql` (**baris 370–409**) | `modules/reports/process/export_pdf.php` (**baris 31–68**: `ringkasan_produk` baris 31–47, `kategori_lolos` + `HAVING` baris 48–53, `evaluasi_margin` + `IS NOT DISTINCT FROM` baris 54–64) |

---

## Bagian 2: Jawaban Siap Ucap untuk Pertanyaan Jebakan Dosen

### 1. "Kenapa kalian memakai View biasa (`v_laporan_penjualan`), bukan Materialized View?"
> **Jawaban singkat & lugas:**
> *"Karena `v_laporan_penjualan` dipakai langsung untuk menampilkan **5 transaksi item terbaru secara real-time** di halaman Rekap Penjualan tepat setelah kasir selesai checkout. Kalau memakai Materialized View, datanya disimpan sebagai salinan statis sehingga tidak langsung muncul sebelum di-`REFRESH MATERIALIZED VIEW` secara manual atau terjadwal — itu berisiko membuat pemilik MKP Store melihat laporan yang ketinggalan dari transaksi terbaru. Selain itu, dengan volume transaksi grosir MKP Store (±1.800 botol/bulan) dan hasil uji `EXPLAIN ANALYZE` kami di PostgreSQL 17, eksekusi View biasa hanya butuh **kurang dari 2–3 milidetik**, jadi sangat cepat sekaligus selalu 100% akurat real-time. Materialized View baru tepat dipakai nanti jika data sudah mencapai jutaan baris untuk laporan analitik historis."*

### 2. "Kenapa pemotongan stok FEFO ditaruh di Trigger database, bukan pakai `UPDATE` manual saja di PHP?"
> **Jawaban singkat & lugas:**
> *"Ada tiga alasan utama, Pak/Bu. Pertama, **atomicity (kesatuan transaksi)**: dengan Trigger `AFTER INSERT ON transaction_details`, setiap kali ada item terjual dari jalur mana pun (kasir POS maupun integrasi lain di masa depan), stok produk dan batch FEFO dijamin pasti terpotong di dalam transaksi yang sama — kalau checkout gagal lalu `ROLLBACK`, potongan stok otomatis batal juga. Kedua, **konsistensi aturan FEFO** (`expired_date` terdekat terpotong lebih dulu) terkunci rapi di satu tempat di database sehingga tidak mungkin lupa dipanggil atau beda logika antar file PHP. Ketiga, di dalam fungsi trigger kami memasang **row-level locking (`FOR UPDATE`)**, jadi seandainya dua kasir checkout produk yang sama pada detik yang sama, keduanya tidak akan bentrok memotong batch yang sama (*anti race condition*)."*

---

## Bagian 3: Kamus Istilah & Sintaks PHP–PostgreSQL di Proyek SI-DRIPP

### A. Koneksi & Eksekusi Kueri di PHP

### 1. `$conn`
- **Istilah / Potongan Kode:** `$conn = @pg_connect($conn_string);`
- **Artinya Secara Sederhana:** Ibarat **gagang telepon yang sedang tersambung** antara aplikasi web PHP dengan server database Supabase. Selama gagang telepon `$conn` ini dipegang, halaman mana pun bisa langsung "ngobrol" dan kirim perintah SQL ke database.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dibuat sekali di `config/database.php` (dipanggil otomatis lewat `config/bootstrap.php`), lalu dipakai ulang di seluruh halaman seperti `modules/transactions/process/checkout.php`, `modules/reports/index.php`, dan `modules/inventory/process/stock_in.php`.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`$conn` adalah variabel objek koneksi aktif ke PostgreSQL Supabase yang dibuat terpusat di `config/database.php` agar semua modul tidak perlu membuka koneksi berulang-ulang."

### 2. `pg_connect`
- **Istilah / Potongan Kode:** `pg_connect("host=... port=... dbname=... user=... password=... sslmode=require")`
- **Artinya Secara Sederhana:** Ibarat **tombol "Dial / Panggil"** yang mengetik nomor alamat server, nama database, username, dan password supaya koneksi terbuka. Tambahan `sslmode=require` itu seperti jalur telepon terenkripsi agar tidak bisa disadap.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Membuka koneksi langsung (native prosedural) ke PostgreSQL Cloud di Supabase pada `config/database.php` (baris 37) menggunakan kredensial aman dari `.env` / environment server Render.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`pg_connect` adalah fungsi bawaan PHP untuk membuka koneksi native ke PostgreSQL Supabase dengan jalur terenkripsi `sslmode=require`."

### 3. `pg_query`
- **Istilah / Potongan Kode:** `pg_query($conn, "select id_category, nama_category from category order by nama_category asc")`
- **Artinya Secara Sederhana:** Ibarat **kirim pesan perintah langsung tanpa formulir isian dari user** (kueri statis yang teksnya sudah pasti aman dari awal, tidak membawa ketikan bebas dari pengguna).
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai untuk perintah tetap seperti mengatur zona waktu WIB (`set time zone 'Asia/Jakarta'`) di `config/database.php`, memulai/mengakhiri transaksi (`BEGIN`, `COMMIT`, `ROLLBACK`) di `modules/transactions/process/checkout.php`, memanggil fungsi `select proses_batch_kedaluwarsa()` di `modules/inventory/index.php`, serta mengambil daftar kategori statis.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`pg_query` kami pakai hanya untuk perintah SQL statis tanpa input dari user, seperti `BEGIN`/`COMMIT`, set zona waktu WIB, dan pemanggilan fungsi otomatis."

### 4. `pg_query_params`
- **Istilah / Potongan Kode:** `pg_query_params($conn, "select * from users where username = $1", [$username])`
- **Artinya Secara Sederhana:** Ibarat **kirim surat resmi dengan amplop terpisah** — teks perintah SQL-nya dikirim di surat utama, sedangkan ketikan user dikirim di amplop terpisah (`[$username]`). Jadi seandainya ada orang jahil mengetik kode SQL aneh di kolom login/pencarian, database tetap menganggapnya teks biasa, bukan perintah.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di **hampir semua fitur yang menerima input pengguna** untuk mencegah *SQL Injection*, misalnya cek login di `modules/auth/process/login.php`, simpan nota di `modules/transactions/process/checkout.php`, filter periode laporan di `modules/reports/index.php`, dan ekspor PDF di `modules/reports/process/export_pdf.php`.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`pg_query_params` adalah eksekusi *parameterized query* bawaan PostgreSQL yang memisahkan perintah SQL dari input user agar aplikasi aman dari serangan *SQL Injection*."

### 5. Placeholder `$1, $2`
- **Istilah / Potongan Kode:** `values ($1, $2, $3, $4)` dengan array parameter `[$qty, $subtotal, $id_transaksi, $id_prod]`
- **Artinya Secara Sederhana:** Ibarat **nomor kursi kosong** di dalam kalimat SQL (`$1` diisi data pertama di array, `$2` diisi data kedua, dan seterusnya). Berbeda dengan MySQL yang memakai tanda tanya `?`, PostgreSQL native memakai nomor `$1, $2, ...`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Selalu berpasangan dengan `pg_query_params`, misalnya saat menyimpan rincian item belanja di `modules/transactions/process/checkout.php` (baris 186) dan menyimpan filter tanggal & ambang `HAVING` di `modules/reports/index.php` (baris 43–61).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`$1, $2` adalah penanda posisi parameter berurutan milik PostgreSQL yang nilainya disuntikkan secara aman lewat array argumen ketiga pada `pg_query_params`."

### 6. `pg_fetch_assoc`
- **Istilah / Potongan Kode:** `while ($row = pg_fetch_assoc($res)) { ... }`
- **Artinya Secara Sederhana:** Ibarat **membaca hasil tabel database satu baris demi satu baris**, di mana tiap kotak datanya langsung diberi label sesuai nama kolomnya (misalnya `$row['nama_barang']`, `$row['stok_aktual']`), jadi gampang dibaca daripada pakai nomor urut kolom `$row[0]`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di seluruh halaman untuk mengambil data hasil `SELECT` ke PHP, seperti membaca data user saat login (`modules/auth/process/login.php`), mengambil daftar rekap kategori (`modules/reports/index.php`), dan menampilkan riwayat transaksi (`modules/transactions/history.php`).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`pg_fetch_assoc` mengambil satu baris hasil kueri menjadi array asosiatif dengan nama kolom sebagai kunci, lalu dipasangkan dengan `while` untuk membaca semua baris."

### 7. `pg_fetch_all`
- **Istilah / Potongan Kode:** `$semua_baris = pg_fetch_all($res);` *(dan padanan PDO `$stmt->fetchAll()`)*
- **Artinya Secara Sederhana:** Ibarat **mengambil seluruh tumpukan lembar hasil kueri sekaligus** ke dalam satu array besar, bukan satu per satu seperti `pg_fetch_assoc`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Pada modul prosedural SI-DRIPP, kami sengaja **lebih memilih `while ($row = pg_fetch_assoc($res))`** (misalnya di `modules/reports/index.php` & `modules/transactions/index.php`) karena sekaligus menghitung total akumulasi/pengelompokan per baris tanpa menyalin data dua kali di memori; sedangkan padanan langsungnya di PDO (`$stmt->fetchAll()`) dipakai di `modules/customers/index.php` (baris 48) untuk menampilkan daftar mitra.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`pg_fetch_all` mengambil seluruh baris hasil kueri sekaligus ke array, namun di modul prosedural SI-DRIPP kami memilih loop `pg_fetch_assoc` agar lebih efisien memproses agregasi dan pengelompokan baris per baris."

### 8. `pg_num_rows`
- **Istilah / Potongan Kode:** `if ($res && pg_num_rows($res) > 0)`
- **Artinya Secara Sederhana:** Ibarat **menghitung ada berapa baris kertas di tumpukan hasil pencarian** — untuk mengecek apakah data yang dicari benar-benar ketemu (`> 0`) atau kosong (`0`).
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai untuk mengecek apakah username ditemukan saat login (`modules/auth/process/login.php` baris 32), mengecek apakah stok produk mencukupi saat checkout (`modules/transactions/process/checkout.php` baris 181), dan menghitung total riwayat transaksi di `modules/transactions/history.php` (baris 53).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`pg_num_rows` digunakan untuk menghitung jumlah baris yang dikembalikan oleh kueri `SELECT`, berguna untuk validasi keberadaan data maupun menampilkan jumlah total catatan di layar."

---

### B. Transaksi Aman & Otomasi PL/pgSQL

### 9. `BEGIN`
- **Istilah / Potongan Kode:** `pg_query($conn, "BEGIN");`
- **Artinya Secara Sederhana:** Ibarat **membuka amplop transaksi sementara** — semua perubahan database setelah `BEGIN` masih bersifat draf (belum diresmikan) sampai kita yakin seluruh langkah selesai tanpa error.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di proses-proses kritis multi-tabel: saat kasir checkout (`modules/transactions/process/checkout.php` baris 62), restock batch massal (`modules/inventory/process/stock_in.php` baris 55), laporan barang rusak (`modules/inventory/process/defects.php` baris 59), dan stock opname (`modules/inventory/process/stock_opname.php`).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`BEGIN` memulai blok transaksi ACID di PostgreSQL agar rangkaian beberapa perintah `INSERT` dan `UPDATE` diperlakukan sebagai satu kesatuan utuh."

### 10. `COMMIT`
- **Istilah / Potongan Kode:** `pg_query($conn, "COMMIT");`
- **Artinya Secara Sederhana:** Ibarat **stempel "SAH / RESMI"** — begitu semua langkah di dalam blok `BEGIN` berjalan mulus tanpa error, `COMMIT` menyimpan seluruh perubahan secara permanen ke database.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dijalankan tepat di akhir blok `try` setelah header nota, seluruh item detail, dan trigger potong stok sukses pada `modules/transactions/process/checkout.php` (baris 195), serta pada akhir proses gudang di `stock_in.php`, `defects.php`, dan `stock_opname.php`.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`COMMIT` mengesahkan seluruh perubahan di dalam blok transaksi secara permanen setelah seluruh validasi dan operasi multi-tabel berhasil."

### 11. `ROLLBACK`
- **Istilah / Potongan Kode:** `pg_query($conn, "ROLLBACK");`
- **Artinya Secara Sederhana:** Ibarat **tombol "Undo / Batalkan Semua"** — kalau di tengah proses ada 1 saja item yang stoknya kurang atau gagal simpan, seluruh langkah sebelumnya otomatis dibatalkan sehingga database kembali bersih seperti sebelum transaksi dimulai.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipasang di blok `catch (Exception $e)` pada `modules/transactions/process/checkout.php` (baris 200), `defects.php` (baris 143), dan `stock_in.php` (baris 191); juga kita pakai di `docs/presentasi_basis_data_lanjut.sql` (`begin; ... rollback;`) agar live demo trigger tidak mengotori data asli.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`ROLLBACK` membatalkan seluruh perubahan termasuk efek trigger jika terjadi kegagalan di tengah proses, sehingga tidak pernah muncul nota setengah jadi atau stok selisih."

### 12. `NEW` & `OLD` di Trigger
- **Istilah / Potongan Kode:** `new.kuantitas`, `new.productsid_product` (di dalam fungsi `kurangi_stok_otomatis()`)
- **Artinya Secara Sederhana:** Saat ada data yang baru masuk atau berubah di sebuah tabel, PostgreSQL otomatis menaruh **isi baris yang baru masuk** di kantong bernama `NEW`, sedangkan **isi baris lama sebelum diubah/dihapus** ditaruh di kantong bernama `OLD`. Karena trigger SI-DRIPP berjalan pada `AFTER INSERT`, yang dipakai adalah `NEW`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Di `docs/sidripp_database.sql` (fungsi `kurangi_stok_otomatis()`), `new.productsid_product` dan `new.kuantitas` memberitahu trigger produk mana yang baru dibeli kasir dan berapa botol yang harus dipotong dari `products` dan `restocks`.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`NEW` berisi nilai baris data yang baru saja di-insert atau di-update pada tabel pemicu, sedangkan `OLD` berisi nilai sebelum diubah atau dihapus; di trigger checkout SI-DRIPP kita memakai `NEW` untuk membaca produk dan kuantitas yang terjual."

### 13. `FOR UPDATE`
- **Istilah / Potongan Kode:** `select id_restock, sisa_stok_batch from restocks ... order by expired_date asc for update`
- **Artinya Secara Sederhana:** Ibarat **mengunci pintu rak gudang sebentar** saat satu kasir sedang mengambil stok dari batch tertentu. Kalau di detik yang sama ada kasir kedua mau memotong batch yang sama, kasir kedua diminta antre sepersekian detik sampai kasir pertama selesai — mencegah stok bentrok (*race condition*).
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di dalam trigger FEFO `kurangi_stok_otomatis()` dan fungsi `proses_batch_kedaluwarsa()` (`docs/sidripp_database.sql`), serta saat pengurangan stok batch di `modules/inventory/process/defects.php` (baris 76) dan `stock_in.php` (baris 75).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`FOR UPDATE` melakukan *row-level locking* pada baris stok yang sedang diproses agar transaksi paralel dari beberapa kasir atau staf gudang tidak saling menimpa (*race condition*)."

### 14. `$$ language plpgsql`
- **Istilah / Potongan Kode:** `create or replace function ... as $$ declare ... begin ... end; $$ language plpgsql;`
- **Artinya Secara Sederhana:** Tanda `$$ ... $$` adalah **pembungkus isi fungsi** (pengganti tanda kutip tunggal `'...'` supaya di dalam fungsi kita bebas menulis teks berkutip seperti `'aktif'` atau `'expired'` tanpa bentrok). Sedangkan `language plpgsql` memberitahu PostgreSQL bahwa isi fungsi ini memakai bahasa pemrograman prosedural miliknya yang mendukung variabel, `if-else`, dan `for loop`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai untuk membungkus logika looping pemotongan batch FEFO pada `kurangi_stok_otomatis()` dan logika penarikan otomatis batch kedaluwarsa pada `proses_batch_kedaluwarsa()` di `docs/sidripp_database.sql`.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`$$` adalah *dollar-quoting* untuk membungkus badan fungsi tanpa konflik tanda kutip, dan `language plpgsql` mengaktifkan bahasa prosedural PostgreSQL agar kita bisa memakai variabel, percabangan, dan perulangan FEFO di level database."

### 15. `RETURNS TRIGGER`
- **Istilah / Potongan Kode:** `create or replace function kurangi_stok_otomatis() returns trigger as $$ ... return new; end; $$`
- **Artinya Secara Sederhana:** Ini adalah **tanda pengenal khusus** bahwa sebuah fungsi bukan fungsi biasa yang dipanggil lewat `SELECT`, melainkan fungsi khusus yang dirancang untuk ditempelkan ke sebuah `CREATE TRIGGER` agar berjalan otomatis setiap ada kejadian `INSERT/UPDATE/DELETE`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai pada `kurangi_stok_otomatis()` di `docs/sidripp_database.sql` agar bisa dipasang pada `trigger_kurangi_stok` (`after insert on transaction_details`). Bandingkan dengan `proses_batch_kedaluwarsa()` yang memakai `returns integer` karena dipanggil manual lewat `SELECT` dari PHP dan mengembalikan angka jumlah botol expired.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`RETURNS TRIGGER` menandakan fungsi PL/pgSQL khusus yang hanya dijalankan otomatis oleh event `TRIGGER` di PostgreSQL, bukan dipanggil langsung lewat `SELECT`."

---

### C. Fungsi & Kata Kunci SQL yang Sering Muncul di Kueri SI-DRIPP

### 16. `COALESCE`
- **Istilah / Potongan Kode:** `coalesce(sum(td.kuantitas), 0)` atau `coalesce(c.nama_category, 'Tanpa Kategori')`
- **Artinya Secara Sederhana:** Ibarat **ban serep untuk data kosong (`NULL`)** — kalau nilai pertama ternyata kosong (`NULL`), langsung ganti otomatis dengan nilai cadangan di sebelahnya (misalnya angka `0` atau teks `'Umum'`), supaya hasil perhitungan tidak ikut rusak jadi `NULL`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai luas di `modules/reports/index.php` (baris 47–59), `modules/reports/process/export_pdf.php` (baris 35–40), `modules/transactions/history.php` (baris 46), dan `modules/products/index.php` (baris 18) agar kategori yang belum terjual tetap tampil `0` (bukan kosong/error).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`COALESCE` mengganti nilai `NULL` menjadi nilai default seperti `0` atau label cadangan agar operasi aritmatika dan tampilan laporan tetap akurat."

### 17. `CASE WHEN`
- **Istilah / Potongan Kode:** `sum(case when t.id_transaksi is not null then td.kuantitas else 0 end)`
- **Artinya Secara Sederhana:** Ibarat **rumus `IF ... ELSE ...` di dalam SQL**. Kalau syaratnya terpenuhi (`WHEN`), pakai nilai A (`THEN`); kalau tidak, pakai nilai B (`ELSE`).
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di `modules/reports/index.php` (baris 49–52) dan `export_pdf.php` untuk menjumlahkan penjualan **hanya** yang masuk rentang tanggal filter, di `modules/receivables/index.php` (baris 19) untuk menaruh piutang *overdue* di urutan paling atas, dan di trigger `kurangi_stok_otomatis()` untuk mengubah status batch menjadi `'habis'` saat sisa stok menyentuh `0`.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`CASE WHEN` adalah logika percabangan kondisional di dalam SQL yang kami gunakan untuk agregasi bersyarat pada laporan, pengurutan prioritas piutang jatuh tempo, dan pembaruan status batch."

### 18. `INTERVAL '30 days'`
- **Istilah / Potongan Kode:** `where t.waktu_transaksi >= current_timestamp - interval '30 days'`
- **Artinya Secara Sederhana:** Ibarat **menarik mundur kalender persis 30 hari dari hari ini** secara otomatis tanpa perlu mengetik tanggal manual setiap hari.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di `modules/transactions/index.php` (baris 36) untuk menghitung peringkat **7 Produk Best Seller dalam 30 hari terakhir** di katalog Kasir POS, serta di `modules/receivables/index.php` (baris 26) untuk menghitung fallback tanggal jatuh tempo (+14 hari).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`INTERVAL '30 days'` digunakan untuk aritmatika waktu dinamis di PostgreSQL sehingga filter 30 hari terakhir pada Best Seller selalu bergerak otomatis mengikuti tanggal hari ini."

### 19. `WITH` (CTE — Common Table Expression)
- **Istilah / Potongan Kode:** `with ringkasan_produk as (...), kategori_lolos as (...), evaluasi_margin as (...) select * from evaluasi_margin`
- **Artinya Secara Sederhana:** Ibarat **memecah masakan rumit ke dalam beberapa mangkuk sementara berurutan** (Mangkuk 1 olah data produk → Mangkuk 2 saring kategori yang lolos → Mangkuk 3 hitung laba kotor). Begitu kueri selesai dijalankan, mangkuk sementaranya langsung hilang sendiri.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di `modules/reports/process/export_pdf.php` (baris 31–66) untuk menyusun laporan omzet, HPP (modal), dan laba kotor per produk dalam 3 tahap yang rapi dan mudah diaudit.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`WITH` (CTE) memecah kueri laporan yang kompleks menjadi beberapa tahap sementara yang modular sehingga jauh lebih mudah dibaca, dirawat, dan menghindari penulisan ulang agregasi dibanding subquery berlapis."

### 20. `HAVING` vs `WHERE`
- **Istilah / Potongan Kode:** `where ... group by c.id_category having sum(td.kuantitas) >= $2`
- **Artinya Secara Sederhana:** Bedanya di **waktu penyaringan**:
  - **`WHERE`** menyaring **bahan mentah satu per satu** *sebelum* dikelompokkan dan dijumlahkan (contoh: ambil hanya nota di bulan November).
  - **`HAVING`** menyaring **hasil rekap/penjumlahan** *setelah* `GROUP BY` selesai (contoh: tampilkan hanya kategori yang **total penjualannya** ≥ 10 botol). `WHERE` tidak bisa dipakai untuk menyaring hasil `SUM()` atau `COUNT()`.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai pada fitur filter "Ambang Minimal Unit Terjual" di `modules/reports/index.php` (baris 59) dan pada tahap kedua CTE (`kategori_lolos`) di `modules/reports/process/export_pdf.php` (baris 52).
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`WHERE` menyaring baris data mentah sebelum dikelompokkan, sedangkan `HAVING` menyaring hasil agregasi seperti `SUM()` setelah `GROUP BY`."

### 21. `IS NOT DISTINCT FROM`
- **Istilah / Potongan Kode:** `inner join kategori_lolos kl on rp.id_category is not distinct from kl.id_category`
- **Artinya Secara Sederhana:** Ibarat **tanda sama dengan (`=`) versi anti-error untuk `NULL`**. Di SQL biasa, `NULL = NULL` dianggap *tidak cocok* (bukan *true*), jadi produk yang belum punya kategori bisa mendadak hilang saat di-join. Dengan `IS NOT DISTINCT FROM`, `NULL` dianggap cocok dengan `NULL`, dan angka cocok dengan angka seperti biasa.
- **Fungsinya di Proyek SI-DRIPP & Letak Filenya:** Dipakai di tahap ketiga CTE `evaluasi_margin` pada `modules/reports/process/export_pdf.php` (baris 63) agar seandainya ada produk yang `id_category`-nya kosong (`NULL`), produk tersebut tetap ikut tampil di laporan PDF dan tidak hilang diam-diam saat di-`INNER JOIN`.
- **Cara Jawab Singkat Jika Ditanya Dosen:** "`IS NOT DISTINCT FROM` adalah operator pembanding *NULL-safe* di PostgreSQL yang memperlakukan `NULL` sama dengan `NULL` sehingga produk tanpa kategori tidak hilang saat proses `INNER JOIN` pada laporan CTE."
