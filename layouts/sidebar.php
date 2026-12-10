<?php
/**
 * LAYOUT SIDEBAR DINAMIS
 * File: layouts/sidebar.php
 * Fungsi: Menu navigasi yang di-filter berdasarkan mode role aktif ($view_role).
 *         Saat Super Admin melakukan Switch Role ke Kasir / Staf Gudang / Admin,
 *         sidebar menyesuaikan tampilan menu sesuai role yang dipilih,
 *         namun akun asli Super Admin di kanan atas tidak ikut terganti.
 */

$sidebar_role = (isset($view_role) && !empty($view_role)) ? $view_role : $role;
$sidebar_info = isset($roles[$sidebar_role]) ? $roles[$sidebar_role] : $me;

$menu = [
    'Operasional' => [
        ['key' => 'dashboard',    'label' => 'Dashboard',        'icon' => 'home',      'href' => 'modules/dashboard/index.php',     'roles' => ['super_admin', 'admin'],                  'built' => true],
        ['key' => 'transactions', 'label' => 'Kasir (POS)',      'icon' => 'cart',      'href' => 'modules/transactions/index.php',  'roles' => ['super_admin', 'admin', 'kasir'],          'built' => true],
        ['key' => 'tx_history',   'label' => 'Riwayat Transaksi','icon' => 'clock',     'href' => 'modules/transactions/history.php','roles' => ['super_admin', 'admin', 'kasir'],         'built' => true],
        ['key' => 'receivables',  'label' => 'Manajemen Piutang','icon' => 'wallet',    'href' => 'modules/receivables/index.php',   'roles' => ['super_admin', 'admin'],                  'built' => true],
    ],
    'Master Data' => [
        ['key' => 'categories',   'label' => 'Kategori Produk',  'icon' => 'tag',       'href' => 'modules/categories/index.php',    'roles' => ['super_admin', 'admin'],                  'built' => true],
        ['key' => 'products',     'label' => 'Master Produk',    'icon' => 'box',       'href' => 'modules/products/index.php',      'roles' => ['super_admin', 'admin'],                  'built' => true],
        ['key' => 'customers',    'label' => 'Kelola Mitra',     'icon' => 'users',     'href' => 'modules/customers/index.php',     'roles' => ['super_admin', 'admin', 'kasir'],         'built' => true],
    ],
    'Gudang & Logistik' => [
        ['key' => 'inventory',    'label' => 'Inventaris Stok',  'icon' => 'box',       'href' => 'modules/inventory/index.php',     'roles' => ['super_admin', 'admin', 'staf_gudang'],    'built' => true],
        ['key' => 'defects',      'label' => 'Barang Defect',    'icon' => 'alert',     'href' => 'modules/inventory/defect.php',    'roles' => ['super_admin', 'admin', 'staf_gudang'],    'built' => true],
        ['key' => 'stock_opname', 'label' => 'Stock Opname',     'icon' => 'clipboard', 'href' => 'modules/inventory/opname.php',    'roles' => ['super_admin', 'admin', 'staf_gudang'],    'built' => true],
    ],
    'Laporan & Keuangan' => [
        ['key' => 'reports',      'label' => 'Rekap Penjualan',  'icon' => 'report',    'href' => 'modules/reports/index.php',       'roles' => ['super_admin'],                           'built' => true],
    ],
    'Administrasi' => [
        ['key' => 'users',        'label' => 'Manajemen Akun',   'icon' => 'users',     'href' => 'modules/users/index.php',         'roles' => ['super_admin'],                           'built' => true],
    ],
];
?>
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
  <a class="brand" href="<?= $root . $sidebar_info['home'] ?>">
    <span class="brand-mark">
      <img src="<?= BASE_URL ?>assets/img/siDrippLogo.png" alt="Logo CV. Mitra Kembar Pradipta" class="brand-logo" onerror="this.classList.add('is-hidden'); this.nextElementSibling.classList.add('is-active');">
      <span class="brand-fallback-box">MKP Store</span>
    </span>
    <span class="brand-text">
      <strong>SI-DRIPP</strong>
      <span>MKP Store · Malang</span>
    </span>
  </a>

  <nav class="nav">
    <?php foreach ($menu as $group => $items):
        $visible = array_filter($items, function ($it) use ($sidebar_role) { return in_array($sidebar_role, $it['roles'], true); });
        if (!$visible) continue;
    ?>
      <div class="nav-group">
        <div class="nav-label"><?= e($group) ?></div>
        <?php foreach ($visible as $it): ?>
          <?php if ($it['built']): ?>
            <a class="nav-link <?= $active === $it['key'] ? 'active' : '' ?>" href="<?= BASE_URL . $it['href'] ?>" id="nav-<?= e($it['key']) ?>">
              <?= icon($it['icon']) ?><span><?= e($it['label']) ?></span>
            </a>
          <?php else: ?>
            <span class="nav-link is-soon" title="Belum tersedia di prototype" id="nav-<?= e($it['key']) ?>">
              <?= icon($it['icon']) ?><span><?= e($it['label']) ?></span><span class="tag-soon">Soon</span>
            </span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-foot">
    <div class="role-line">
      <span class="eyebrow">Role Aktif</span>
      <?= role_badge($sidebar_role) ?>
    </div>
    <small><?= e($sidebar_info['desc']) ?></small>
  </div>
</aside>
