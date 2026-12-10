<?php
/**
 * BACKEND MODUL PRODUK - PROSES TAMBAH, EDIT, HAPUS DATA & UPLOAD FOTO PRODUK
 * File: modules/products/process/create.php
 * Revisi Dosen Poin 1: Dilarang ada input/edit jumlah stok di Master Produk.
 *                      Stok awal produk baru otomatis 0, dan penambahan stok murni lewat modul Gudang.
 */

require_once '../../../config/bootstrap.php';
require_once '../../../config/auth_guard.php';

cek_hak_akses(['super_admin', 'admin']);

// 1. Tangani aksi Hapus produk via GET (?hapus_id=...)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hapus_id'])) {
    $hapus_id = trim($_GET['hapus_id']);
    if ($hapus_id !== '') {
        // Ambil nama barang sebelum dihapus untuk membersihkan index.json & file foto
        $res_find = pg_query_params($conn, "SELECT id_product, nama_barang FROM products WHERE id_product = $1 LIMIT 1", array($hapus_id));
        $nama_hapus = '';
        if ($res_find && pg_num_rows($res_find) > 0) {
            $row_find = pg_fetch_assoc($res_find);
            $nama_hapus = $row_find['nama_barang'];
        }

        $res_del = pg_query_params($conn, "DELETE FROM products WHERE id_product = $1", array($hapus_id));
        if ($res_del) {
            // Hapus file fisik foto produk di assets/img/products/
            $clean_id = preg_replace('/[^A-Za-z0-9_-]/', '', $hapus_id);
            $target_dir = dirname(__DIR__, 3) . '/assets/img/products';
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
            foreach ($allowed_ext as $ext) {
                $file_path = $target_dir . '/' . $clean_id . '.' . $ext;
                if (is_file($file_path)) {
                    @unlink($file_path);
                }
            }

            // Bersihkan entri mapping di index.json
            $map_file = $target_dir . '/index.json';
            if (is_file($map_file)) {
                $decoded = json_decode((string) file_get_contents($map_file), true);
                if (is_array($decoded)) {
                    $key_id    = strtolower(trim($hapus_id));
                    $key_nama  = strtolower(trim($nama_hapus));
                    $key_short = strtolower(trim(substr($nama_hapus, 0, 10)));
                    unset($decoded[$key_id], $decoded[$key_nama], $decoded[$key_short]);
                    @file_put_contents($map_file, json_encode($decoded, JSON_PRETTY_PRINT));
                }
            }

            header("Location: ../index.php?pesan=sukses_hapus_produk");
            exit();
        }
    }
    header("Location: ../index.php?error=gagal_menghapus_produk");
    exit();
}

// 2. Pastikan method POST untuk Tambah / Edit produk
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../create.php");
    exit();
}

$mode                = isset($_POST['mode']) ? trim($_POST['mode']) : 'create';
$id_product          = isset($_POST['id_product']) ? trim($_POST['id_product']) : '';
$nama_barang         = isset($_POST['nama_barang']) ? trim($_POST['nama_barang']) : '';
$harga_beli_raw      = isset($_POST['harga_beli']) ? preg_replace('/[^0-9]/', '', (string) $_POST['harga_beli']) : '';
$harga_jual_raw      = isset($_POST['harga_jual']) ? preg_replace('/[^0-9]/', '', (string) $_POST['harga_jual']) : '';
$harga_beli          = $harga_beli_raw !== '' ? max(0, (int) $harga_beli_raw) : 0;
$harga_jual          = $harga_jual_raw !== '' ? max(0, (int) $harga_jual_raw) : 0;
$categoryid_category = isset($_POST['categoryid_category']) ? (int) $_POST['categoryid_category'] : 0;

if ($id_product === '' || $nama_barang === '' || $categoryid_category <= 0) {
    $redir = ($mode === 'edit' && $id_product !== '')
        ? "../create.php?edit=" . urlencode($id_product) . "&error=data_produk_tidak_lengkap"
        : "../create.php?error=data_produk_tidak_lengkap";
    header("Location: " . $redir);
    exit();
}

/**
 * Fungsi Prosedural Upload Foto Produk ke assets/img/products/
 */
function proses_upload_foto_produk($id_product, $nama_barang)
{
    if (!isset($_FILES['foto_produk']) || $_FILES['foto_produk']['error'] === UPLOAD_ERR_NO_FILE) {
        return true; // Tidak ada file yang diunggah (opsional)
    }

    if ($_FILES['foto_produk']['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
    $orig_name   = $_FILES['foto_produk']['name'];
    $ext         = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_ext, true)) {
        return false;
    }

    $target_dir = dirname(__DIR__, 3) . '/assets/img/products';
    if (!is_dir($target_dir)) {
        @mkdir($target_dir, 0777, true);
    }

    $clean_id = preg_replace('/[^A-Za-z0-9_-]/', '', $id_product);
    if ($clean_id === '') {
        $clean_id = 'PRD-' . time();
    }

    // Hapus file foto lama dengan ekstensi berbeda jika ada
    foreach ($allowed_ext as $old_ext) {
        $old_file = $target_dir . '/' . $clean_id . '.' . $old_ext;
        if (is_file($old_file)) {
            @unlink($old_file);
        }
    }

    $filename    = $clean_id . '.' . $ext;
    $target_path = $target_dir . '/' . $filename;

    if (!move_uploaded_file($_FILES['foto_produk']['tmp_name'], $target_path)) {
        return false;
    }

    // Catat ke index.json agar Kasir (POS) yang memanggil bottle_svg(substr($nama,0,10)) langsung mengenali foto produk ini
    $map_file = $target_dir . '/index.json';
    $map      = [];
    if (is_file($map_file)) {
        $decoded = json_decode((string) file_get_contents($map_file), true);
        if (is_array($decoded)) {
            $map = $decoded;
        }
    }

    $key_id    = strtolower(trim($id_product));
    $key_nama  = strtolower(trim($nama_barang));
    $key_short = strtolower(trim(substr($nama_barang, 0, 10)));

    $map[$key_id]    = $filename;
    $map[$key_nama]  = $filename;
    $map[$key_short] = $filename;

    @file_put_contents($map_file, json_encode($map, JSON_PRETTY_PRINT));
    return true;
}

// 3. Eksekusi Query sesuai Mode (Revisi Poin 1: Tanpa memanipulasi stok dari input form)
if ($mode === 'edit') {
    $query  = "UPDATE products 
               SET nama_barang = $1, harga_beli = $2, harga_jual = $3, categoryid_category = $4 
               WHERE id_product = $5";
    $result = pg_query_params($conn, $query, array($nama_barang, $harga_beli, $harga_jual, $categoryid_category, $id_product));

    if ($result) {
        proses_upload_foto_produk($id_product, $nama_barang);
        header("Location: ../index.php?pesan=sukses_edit_produk");
        exit();
    } else {
        header("Location: ../create.php?edit=" . urlencode($id_product) . "&error=gagal_mengubah_produk");
        exit();
    }
} else {
    // Mode Tambah Baru: stok_aktual dikunci otomatis bernilai 0 (penambahan stok wajib lewat modul Gudang)
    $stok_default = 0;
    $query  = "INSERT INTO products (id_product, nama_barang, harga_beli, harga_jual, stok_aktual, categoryid_category) 
               VALUES ($1, $2, $3, $4, $5, $6)";
    $result = pg_query_params($conn, $query, array($id_product, $nama_barang, $harga_beli, $harga_jual, $stok_default, $categoryid_category));

    if ($result) {
        proses_upload_foto_produk($id_product, $nama_barang);
        header("Location: ../index.php?pesan=sukses_tambah_produk_stok_awal_0");
        exit();
    } else {
        header("Location: ../create.php?error=gagal_menyimpan_produk");
        exit();
    }
}
