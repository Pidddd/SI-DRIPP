<?php
/**
 * AUTH GUARD (Penjaga Halaman & Hak Akses RBAC)
 * File: config/auth_guard.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Deteksi apakah request saat ini adalah request AJAX / API JSON
 */
if (!function_exists('is_ajax_request')) {
    function is_ajax_request() {
        $xhr    = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        $accept = isset($_SERVER['HTTP_ACCEPT']) && stripos((string)$_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
        return $xhr || $accept;
    }
}

$session_uid  = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (!empty($_SESSION['id_user']) ? (int)$_SESSION['id_user'] : 0);
$session_role = isset($_SESSION['role']) ? trim((string)$_SESSION['role']) : '';

if ($session_uid <= 0 || $session_role === '') {
    if (is_ajax_request()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => 'Sesi login tidak aktif. Silakan login kembali.',
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $login_url = defined('BASE_URL') ? BASE_URL . "modules/auth/login.php" : "../../modules/auth/login.php";
    header("Location: " . $login_url);
    exit();
}

// Sinkronkan kedua key session ID agar konsisten di seluruh modul
$_SESSION['id_user'] = $session_uid;
$_SESSION['user_id'] = $session_uid;

/**
 * Menormalisasi variasi penulisan nama role ke standar snake_case sistem
 */
if (!function_exists('normalisasi_role')) {
    function normalisasi_role($role_str) {
        $clean = strtolower(trim((string)$role_str));
        $map = [
            'super admin'  => 'super_admin',
            'super_admin'  => 'super_admin',
            'owner'        => 'super_admin',
            'admin'        => 'admin',
            'kasir'        => 'kasir',
            'staff gudang' => 'staf_gudang',
            'staf gudang'  => 'staf_gudang',
            'staf_gudang'  => 'staf_gudang',
            'gudang'       => 'staf_gudang',
        ];
        return isset($map[$clean]) ? $map[$clean] : $clean;
    }
}

function cek_hak_akses($allowed_roles) {
    if (empty($_SESSION['role']) || (empty($_SESSION['user_id']) && empty($_SESSION['id_user']))) {
        if (is_ajax_request()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'  => 'error',
                'message' => 'Sesi login tidak valid. Silakan login kembali.',
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $login_url = defined('BASE_URL') ? BASE_URL . "modules/auth/login.php" : "../../modules/auth/login.php";
        header("Location: " . $login_url);
        exit();
    }

    $user_role = normalisasi_role($_SESSION['role']);

    // Super Admin memiliki hak akses penuh ke seluruh role dan seluruh fitur tanpa terkecuali
    if ($user_role === 'super_admin') {
        return;
    }

    $normalized_allowed = array_map('normalisasi_role', (array)$allowed_roles);

    if (!in_array($user_role, $normalized_allowed, true)) {
        if (is_ajax_request()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'  => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin untuk aksi ini.',
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $dash_url = defined('BASE_URL') ? BASE_URL . "modules/dashboard/index.php?error=Akses_Ditolak" : "../../modules/dashboard/index.php?error=Akses_Ditolak";
        header("Location: " . $dash_url);
        exit();
    }
}

/**
 * Fungsi alias kompatibilitas untuk modul yang memanggil auth_guard()
 */
if (!function_exists('auth_guard')) {
    function auth_guard($allowed_roles) {
        cek_hak_akses($allowed_roles);
    }
}
?>
