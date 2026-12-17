<?php
/**
 * MODUL TRANSAKSI — CETAK STRUK / INVOICE PENJUALAN
 * File: modules/transactions/print_invoice.php
 * Fungsi: Merender struk/invoice resmi berdasarkan id_transaksi dengan Multi-table JOIN (transactions + users + customers + details + products).
 * Standar Mitra MKP Store (A5 Landscape):
 *   - Logo resmi MKP Store: assets/img/siDrippLogo.png & Stempel: assets/img/stampleDripp.png
 *   - Identitas Toko & Kontak: Jl. Moch Juki No. 40 Malang | Telp: 081237569188 / 08999452617 | Email: cvmitrakembarpradipta@gmail.com
 *   - Penanda Sumber Transaksi & Rincian Ongkos Kirim (Ongkir)
 *   - Blok Terbilang Rupiah Otomatis (terbilang_rupiah)
 *   - Informasi Rekening Pembayaran Transfer (BCA & BRI a.n. Mia Setyaningpala)
 *   - Catatan Retur Barang & Kolom Tanda Tangan Dual (Penerima & Pengirim)
 *   - Format Waktu Standar WIB Bebas Mikrodetik (format_waktu_wib)
 *   - WAJIB ZERO INLINE CSS (Semua styling diatur via assets/css/style.css)
 */

require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../config/auth_guard.php';
cek_hak_akses(['super_admin', 'admin', 'kasir']);

$root       = '../../';
$page_title = 'Cetak Nota Transaksi';
$page_sub   = 'Bukti pembayaran resmi CV. Mitra Kembar Pradipta (MKP Store Malang)';
$active     = 'tx_history';
$allowed    = ['super_admin', 'admin', 'kasir'];

require_once __DIR__ . '/../../layouts/header.php';

$id_trx = trim($_GET['id'] ?? '');
$header_trx = null;
$detail_items = [];

if ($id_trx !== '') {
    // 1. Ambil header transaksi + nama kasir + data pelanggan/mitra PT (Revisi Poin 6)
    $q_head = "SELECT t.*, u.nama AS nama_kasir,
                      c.nama_pt, c.nama_pj, c.nik_pj, c.no_telp AS telp_pt, c.alamat_toko
               FROM transactions t
               LEFT JOIN users u ON t.userid_user = u.id_user
               LEFT JOIN customers c ON t.customerid_customer = c.id_customer
               WHERE t.id_transaksi = $1";
    $res_head = pg_query_params($conn, $q_head, [$id_trx]);
    if ($res_head && pg_num_rows($res_head) > 0) {
        $header_trx = pg_fetch_assoc($res_head);
    }

    // 2. Ambil rincian barang dengan Multi-table JOIN (transaction_details + products + category)
    $q_det = "SELECT td.kuantitas, td.subtotal_harga, p.id_product, p.nama_barang, p.harga_jual, c.nama_category
              FROM transaction_details td
              JOIN products p ON td.productsid_product = p.id_product
              LEFT JOIN category c ON p.categoryid_category = c.id_category
              WHERE td.transactionsid_transaksi = $1
              ORDER BY td.id_detail ASC";
    $res_det = pg_query_params($conn, $q_det, [$id_trx]);
    if ($res_det) {
        while ($d = pg_fetch_assoc($res_det)) {
            $detail_items[] = $d;
        }
    }
}
?>

<div class="page-actions no-print rise">
  <a href="<?= BASE_URL ?>modules/transactions/history.php" class="btn btn-ghost">
    &larr; Kembali ke Riwayat Transaksi
  </a>
  <div class="grow"></div>
  <?php if ($header_trx): ?>
    <div class="invoice-action-controls">
      <label class="invoice-ttd-toggle" for="toggle-ttd-digital">
        <input type="checkbox" id="toggle-ttd-digital" class="invoice-toggle-input">
        <span class="invoice-toggle-slider" aria-hidden="true"></span>
        <span class="invoice-toggle-label">Tampilkan TTD &amp; Stempel Digital</span>
      </label>
      <label class="invoice-ttd-toggle" for="toggle-status-bayar">
        <input type="checkbox" id="toggle-status-bayar" class="invoice-toggle-input" checked>
        <span class="invoice-toggle-slider" aria-hidden="true"></span>
        <span class="invoice-toggle-label">Tampilkan Status Lunas</span>
      </label>
      <button type="button" class="btn btn-ghost invoice-btn-pdf" id="btn-export-pdf">
        <?= icon('download', 18) ?> <span id="btn-export-pdf-label">Export PDF (A5)</span>
      </button>
      <button type="button" class="btn btn-primary" id="btn-print-invoice">
        <?= icon('report', 18) ?> Cetak Invoice
      </button>
    </div>
  <?php endif; ?>
</div>

<?php if (!$header_trx): ?>
  <div class="callout danger rise">
    <?= icon('alert', 18) ?>
    <div>Data nota transaksi dengan nomor <strong><?= e($id_trx ?: '-') ?></strong> tidak ditemukan di database.</div>
  </div>
<?php else:
  $is_lunas         = (int)$header_trx['status_pembayaran'] === 1;
  $sumber_trx       = $header_trx['sumber_transaksi'] ?? 'Umum';
  $ongkir           = (int)($header_trx['ongkir'] ?? 0);
  $diskon           = (int)($header_trx['diskon'] ?? 0);
  $total_harga      = (int)($header_trx['total_harga'] ?? 0);
  $nama_pelanggan   = $header_trx['nama_pt'] ?: ($header_trx['nama_pelanggan'] ?: 'Pelanggan Walk-In');
  $kontak_pelanggan = $header_trx['kontak_pelanggan'] ?: ($header_trx['telp_pt'] ?? '-');
  $waktu_trx_fmt    = format_waktu_wib($header_trx['waktu_transaksi']);
  $terbilang_teks   = terbilang_rupiah($total_harga);

  $subtotal_kotor = 0;
  foreach ($detail_items as $di_row) {
      $subtotal_kotor += (int)$di_row['subtotal_harga'];
  }
  $diskon_pct_label = '';
  if ($diskon > 0 && $subtotal_kotor > 0) {
      $pct_val = ($diskon / $subtotal_kotor) * 100;
      $diskon_pct_label = ' (' . (abs($pct_val - round($pct_val)) < 0.05 ? (int)round($pct_val) : number_format($pct_val, 1, ',', '.')) . '%)';
  }
?>
  <div class="invoice-box invoice-a5-sheet rise" id="invoice-sheet" data-invoice-id="<?= e($header_trx['id_transaksi']) ?>">
    <div class="invoice-scale-stage" id="invoice-scale-stage">
      <div class="invoice-scale-inner" id="invoice-scale-inner">
        <div class="invoice-top-band">
          <div class="invoice-brand-col">
            <img src="<?= BASE_URL ?>assets/img/siDrippLogo.png" alt="Logo CV. Mitra Kembar Pradipta" class="invoice-logo">
            <div class="invoice-brand-text">
              <h2>CV. MITRA KEMBAR PRADIPTA</h2>
              <div class="invoice-company-sub">MKP STORE MALANG &middot; Distributor Sirup HORECA DRIPP </div>
              <div class="invoice-company-contact">Jl. Moch Juki No. 40 Malang &middot; Telp: 081237569188 / 08999452617</div>
              <div class="invoice-company-contact">Email: cvmitrakembarpradipta@gmail.com &middot; Kasir: <strong><?= e($header_trx['nama_kasir'] ?? 'Admin Kasir') ?></strong></div>
            </div>
          </div>

          <div class="invoice-cust-col">
            <div class="invoice-cust-title-row">
              <div class="invoice-title-group">
                <span class="invoice-title">INVOICE</span>
                <span class="invoice-no mono">#<?= e($header_trx['id_transaksi']) ?></span>
              </div>
              <div class="invoice-badges">
                <span class="badge <?= $is_lunas ? 'success' : 'warn' ?>" id="invoice-payment-badge">
                  <i class="dot"></i><?= $is_lunas ? 'LUNAS' : 'PIUTANG TOP' ?>
                </span>
                <span class="badge info">
                  <i class="dot"></i><?= e($sumber_trx) ?>
                </span>
              </div>
            </div>

            <div class="invoice-cust-meta">
              <div class="invoice-kv-line">
                <span class="invoice-kv-k">Tanggal</span>
                <span class="invoice-kv-v">
                  <strong><?= e($waktu_trx_fmt) ?></strong>
                </span>
              </div>
              <?php if (!$is_lunas && !empty($header_trx['jatuh_tempo'])): ?>
                <div class="invoice-kv-line">
                  <span class="invoice-kv-k">Jatuh Tempo</span>
                  <span class="invoice-kv-v">
                    <strong class="text-danger"><?= e(date('d M Y', strtotime($header_trx['jatuh_tempo']))) ?></strong>
                  </span>
                </div>
              <?php endif; ?>
              <div class="invoice-kv-line">
                <span class="invoice-kv-k">Customer</span>
                <span class="invoice-kv-v">
                  <strong><?= e($nama_pelanggan) ?></strong>
                  <?php if (!empty($header_trx['nama_pj'])): ?>
                    (PJ: <?= e($header_trx['nama_pj']) ?>)
                  <?php endif; ?>
                </span>
              </div>
              <div class="invoice-kv-line">
                <span class="invoice-kv-k">Alamat/Telp</span>
                <span class="invoice-kv-v">
                  <?php if (!empty($header_trx['alamat_toko'])): ?><?= e($header_trx['alamat_toko']) ?> &middot; <?php endif; ?><?= e($kontak_pelanggan) ?>
                </span>
              </div>
            </div>
          </div>
        </div>

        <div class="invoice-table-wrap">
          <table class="invoice-table invoice-table-compact">
            <colgroup>
              <col class="inv-col-no">
              <col class="inv-col-sku">
              <col class="inv-col-nama">
              <col class="inv-col-harga">
              <col class="inv-col-qty">
              <col class="inv-col-total">
            </colgroup>
            <thead>
              <tr>
                <th class="text-center">NO</th>
                <th class="inv-cell-sku">SKU</th>
                <th>NAMA BARANG</th>
                <th class="text-right">HARGA / BOTOL</th>
                <th class="text-center">QTY</th>
                <th class="text-right">TOTAL</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              foreach ($detail_items as $item):
              ?>
                <tr>
                  <td class="mono text-center"><?= $no++ ?></td>
                  <td class="mono inv-cell-nowrap inv-cell-sku"><?= e($item['id_product']) ?></td>
                  <td class="inv-cell-name"><?= e($item['nama_barang']) ?></td>
                  <td class="text-right mono inv-cell-nowrap"><?= rupiah($item['harga_jual']) ?></td>
                  <td class="text-center mono inv-cell-nowrap"><strong><?= (int)$item['kuantitas'] ?></strong></td>
                  <td class="text-right mono inv-cell-nowrap"><strong><?= rupiah($item['subtotal_harga']) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="invoice-footer-block">
          <div class="invoice-bottom-grid">
            <div class="invoice-info-pane">
              <div class="invoice-terbilang">
                <strong>Terbilang:</strong> <em># <?= e($terbilang_teks) ?> #</em>
              </div>

              <div class="invoice-bank-box">
                <span class="invoice-bank-title">Transfer Resmi:</span>
                <span>BCA <strong>8161762920</strong> &middot; BRI <strong>0368.01.0261.28.501</strong> (a.n. Mia Setyaningpala)</span>
              </div>

              <div class="invoice-retur-note">
                *Barang yang sudah dibeli tidak dapat dikembalikan atau ditukar kembali
              </div>
            </div>

            <div class="invoice-calc-pane">
              <div class="invoice-calc-row">
                <span>Subtotal</span>
                <strong class="mono"><?= rupiah($subtotal_kotor) ?></strong>
              </div>
              <div class="invoice-calc-row">
                <span>Diskon<?= e($diskon_pct_label) ?></span>
                <strong class="mono text-success">- <?= rupiah($diskon) ?></strong>
              </div>
              <div class="invoice-calc-row">
                <span>Ongkos Kirim</span>
                <strong class="mono"><?= rupiah($ongkir) ?></strong>
              </div>
              <div class="invoice-calc-total">
                <span>Total Tagihan</span>
                <strong class="mono"><?= rupiah($total_harga) ?></strong>
              </div>
            </div>
          </div>

          <div class="invoice-signatures">
            <div class="invoice-sign-box">
              <div class="invoice-sign-title">Penerima</div>
              <div class="invoice-sign-space"></div>
              <div class="invoice-sign-name">( ...................................... )</div>
            </div>
            <div class="invoice-sign-box">
              <div class="invoice-sign-title">CV. MITRA KEMBAR PRADIPTA</div>
              <div class="invoice-sign-space">
                <div class="invoice-stamp-wrap is-hidden" id="invoice-stamp-wrap">
                  <img
                    src="<?= BASE_URL ?>assets/img/stampleDripp.png"
                    alt="Stempel Resmi CV. Mitra Kembar Pradipta"
                    class="invoice-stamp-img"
                    id="invoice-stamp-img"
                  >
                  <span class="invoice-stamp-fallback is-hidden" id="invoice-stamp-fallback">
                    Area TTD &amp; Stempel
                  </span>
                </div>
              </div>
              <div class="invoice-sign-name">( ...................................... )</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script>
    (function () {
      var STORAGE_KEY_TTD = 'sidripp_invoice_ttd';
      var STORAGE_KEY_STATUS = 'sidripp_invoice_status_bayar';
      var MIN_SCALE = 0.72;

      var sheet = document.getElementById('invoice-sheet');
      var stage = document.getElementById('invoice-scale-stage');
      var inner = document.getElementById('invoice-scale-inner');
      var toggleTtd = document.getElementById('toggle-ttd-digital');
      var toggleStatus = document.getElementById('toggle-status-bayar');
      var paymentBadge = document.getElementById('invoice-payment-badge');
      var stampWrap = document.getElementById('invoice-stamp-wrap');
      var stampImg = document.getElementById('invoice-stamp-img');
      var stampFallback = document.getElementById('invoice-stamp-fallback');
      var btnPrint = document.getElementById('btn-print-invoice');
      var btnPdf = document.getElementById('btn-export-pdf');
      var btnPdfLabel = document.getElementById('btn-export-pdf-label');

      if (!sheet || !stage || !inner) {
        return;
      }

      function readStoredBool(key, defaultValue) {
        try {
          var value = window.localStorage.getItem(key);
          if (value === null) {
            return defaultValue;
          }
          return value === '1';
        } catch (err) {
          return defaultValue;
        }
      }

      function saveStoredBool(key, isActive) {
        try {
          window.localStorage.setItem(key, isActive ? '1' : '0');
        } catch (err) {
          // Abaikan jika browser membatasi akses localStorage
        }
      }

      function syncTtdVisibility(isActive) {
        if (stampWrap) {
          stampWrap.classList.toggle('is-hidden', !isActive);
        }
      }

      function syncStatusBadgeVisibility(isActive) {
        if (paymentBadge) {
          paymentBadge.classList.toggle('is-hidden', !isActive);
        }
      }

      function showStampFallback() {
        if (stampImg) {
          stampImg.classList.add('is-hidden');
        }
        if (stampFallback) {
          stampFallback.classList.remove('is-hidden');
        }
      }

      function showStampImage() {
        if (stampImg) {
          stampImg.classList.remove('is-hidden');
        }
        if (stampFallback) {
          stampFallback.classList.add('is-hidden');
        }
      }

      if (stampImg) {
        stampImg.addEventListener('error', showStampFallback);
        stampImg.addEventListener('load', function () {
          if (stampImg.naturalWidth > 0) {
            showStampImage();
          } else {
            showStampFallback();
          }
        });
        if (stampImg.complete) {
          if (stampImg.naturalWidth === 0) {
            showStampFallback();
          } else {
            showStampImage();
          }
        }
      }

      if (toggleTtd) {
        var initialTtd = readStoredBool(STORAGE_KEY_TTD, false);
        toggleTtd.checked = initialTtd;
        syncTtdVisibility(initialTtd);

        toggleTtd.addEventListener('change', function () {
          var active = Boolean(toggleTtd.checked);
          saveStoredBool(STORAGE_KEY_TTD, active);
          syncTtdVisibility(active);
        });
      }

      if (toggleStatus) {
        var initialStatus = readStoredBool(STORAGE_KEY_STATUS, true);
        toggleStatus.checked = initialStatus;
        syncStatusBadgeVisibility(initialStatus);

        toggleStatus.addEventListener('change', function () {
          var active = Boolean(toggleStatus.checked);
          saveStoredBool(STORAGE_KEY_STATUS, active);
          syncStatusBadgeVisibility(active);
        });
      }

      function getMaxA5HeightPx() {
        var probe = document.createElement('div');
        probe.className = 'invoice-a5-height-probe';
        document.body.appendChild(probe);
        var px = probe.getBoundingClientRect().height;
        document.body.removeChild(probe);
        return px > 0 ? px : (136 * 96 / 25.4);
      }

      function resetAutoScaleA5(removeExportClass) {
        inner.classList.remove('is-auto-scaled');
        inner.style.removeProperty('--inv-scale');
        stage.classList.remove('is-auto-scaled-stage');
        stage.style.removeProperty('--inv-stage-h');
        if (removeExportClass) {
          sheet.classList.remove('is-a5-export');
        }
      }

      function applyAutoScaleA5(keepExportClass) {
        resetAutoScaleA5(false);
        sheet.classList.add('is-a5-export');

        var maxHeightPx = getMaxA5HeightPx();
        var contentHeightPx = inner.scrollHeight;

        if (contentHeightPx > maxHeightPx) {
          var ratio = maxHeightPx / contentHeightPx;
          var scale = Math.max(MIN_SCALE, Math.min(1, ratio));
          if (scale < 0.995) {
            inner.style.setProperty('--inv-scale', scale.toFixed(4));
            inner.classList.add('is-auto-scaled');
            var scaledHeightPx = Math.ceil(inner.scrollHeight * scale);
            stage.style.setProperty('--inv-stage-h', scaledHeightPx + 'px');
            stage.classList.add('is-auto-scaled-stage');
          }
        }

        if (!keepExportClass) {
          sheet.classList.remove('is-a5-export');
        }
      }

      window.addEventListener('beforeprint', function () {
        applyAutoScaleA5(false);
      });

      window.addEventListener('afterprint', function () {
        resetAutoScaleA5(true);
      });

      if (btnPrint) {
        btnPrint.addEventListener('click', function () {
          applyAutoScaleA5(false);
          window.print();
        });
      }

      if (btnPdf) {
        btnPdf.addEventListener('click', function () {
          if (typeof window.html2pdf !== 'function') {
            if (typeof window.showAlertModal === 'function') {
              window.showAlertModal('Library PDF Belum Termuat', 'Pastikan koneksi internet aktif untuk memuat html2pdf.js, lalu coba lagi.');
            } else {
              window.alert('Library html2pdf.js belum termuat. Periksa koneksi internet Anda lalu coba lagi.');
            }
            return;
          }

          var rawId = sheet.getAttribute('data-invoice-id') || 'transaksi';
          var safeId = rawId.replace(/[^A-Za-z0-9_-]/g, '_');

          btnPdf.disabled = true;
          if (btnPdfLabel) {
            btnPdfLabel.textContent = 'Menyiapkan PDF...';
          }

          applyAutoScaleA5(true);

          var options = {
            margin: 5,
            filename: 'Invoice_' + safeId + '.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: {
              scale: 2,
              useCORS: true,
              backgroundColor: '#FFFFFF',
              scrollX: 0,
              scrollY: 0,
              windowWidth: Math.max(document.documentElement.scrollWidth, sheet.scrollWidth + 40)
            },
            jsPDF: {
              unit: 'mm',
              format: 'a5',
              orientation: 'landscape'
            },
            pagebreak: { mode: ['css', 'legacy'] }
          };

          window.html2pdf()
            .set(options)
            .from(sheet)
            .save()
            .catch(function () {
              if (typeof window.showAlertModal === 'function') {
                window.showAlertModal('Gagal Export PDF', 'Terjadi kendala saat membuat berkas PDF invoice. Silakan coba lagi.');
              }
            })
            .finally(function () {
              resetAutoScaleA5(true);
              btnPdf.disabled = false;
              if (btnPdfLabel) {
                btnPdfLabel.textContent = 'Export PDF (A5)';
              }
            });
        });
      }
    })();
  </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
