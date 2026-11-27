<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

// PERIODE
$periode = $_GET['periode'] ?? 'bulan';
$today   = date('Y-m-d');

switch ($periode) {
    case 'hari':
        $dari = $today; $sampai = $today; break;
    case 'minggu':
        $dari = date('Y-m-d', strtotime('monday this week')); $sampai = $today; break;
    case 'custom':
        $dari   = $_GET['dari']   ?? date('Y-m-01');
        $sampai = $_GET['sampai'] ?? $today;
        break;
    case 'bulan':
    default:
        $dari = date('Y-m-01'); $sampai = $today; break;
}

$dariSql   = mysqli_real_escape_string($koneksi, $dari);
$sampaiSql = mysqli_real_escape_string($koneksi, $sampai);

// PENDAPATAN (order yang sudah lunas)
$pendapatan = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT COALESCE(SUM(total_price),0) AS total FROM orders
    WHERE status = 'completed' AND DATE(created_at) BETWEEN '$dariSql' AND '$sampaiSql'
"))['total'];

// PENGELUARAN
$pengeluaran = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT COALESCE(SUM(amount),0) AS total FROM expenses
    WHERE expense_date BETWEEN '$dariSql' AND '$sampaiSql'
"))['total'];

$laba = $pendapatan - $pengeluaran;

// HASIL PEMBAYARAN
$metode = mysqli_query($koneksi, "
    SELECT COUNT(*) AS jumlah, SUM(total_price) AS total
    FROM orders
    WHERE status = 'completed' AND DATE(created_at) BETWEEN '$dariSql' AND '$sampaiSql'
");

// MENU TERLARIS (berdasarkan nilai rupiah, order yang selesai)
$menu_terlaris = mysqli_query($koneksi, "
    SELECT m.name, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS total
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN menus m ON oi.menu_id = m.id
    WHERE o.status = 'completed' AND DATE(o.created_at) BETWEEN '$dariSql' AND '$sampaiSql'
    GROUP BY oi.menu_id
    ORDER BY total DESC
    LIMIT 5
");

// TREN PENDAPATAN HARIAN (untuk grafik batang)
$tren = mysqli_query($koneksi, "
    SELECT DATE(created_at) AS tgl, SUM(total_price) AS total
    FROM orders
    WHERE status = 'completed' AND DATE(created_at) BETWEEN '$dariSql' AND '$sampaiSql'
    GROUP BY DATE(created_at)
    ORDER BY tgl ASC
");
$tren_data = [];
while ($t = mysqli_fetch_assoc($tren)) { $tren_data[] = $t; }
$tren_max = 1;
foreach ($tren_data as $t) { if ($t['total'] > $tren_max) $tren_max = $t['total']; }

?>

<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1">
   <title>Laporan Keuangan - Kedai Himajas</title>
   <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet"/>
   <link rel="stylesheet" href="../assets/css/admin.css"/>
   <link rel="stylesheet" href="../assets/css/all.min.css"/>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
   <div class="sidebar-logo">
      <div class="logo-name">Kedai<span>Himajas</span></div>
      <small>Admin Panel</small>
   </div>
   <nav class="sidebar-nav">
      <div class="nav-label">Menu Utama</div>
      <a href="dashboard.php" class="nav-item"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
      <a href="menu.php" class="nav-item"><i class="fas fa-utensils"></i> Kelola Menu</a>
      <a href="pesanan.php" class="nav-item"><i class="fas fa-receipt"></i> Pesanan</a>
      <div class="nav-label">Keuangan</div>
      <a href="keuangan.php" class="nav-item active"><i class="fas fa-chart-line"></i> Laporan Keuangan</a>
      <a href="pengeluaran.php" class="nav-item"><i class="fas fa-money-bill-wave"></i> Pengeluaran</a>
      <div class="nav-label">Lainnya</div>
      <a href="../index.php" class="nav-item"><i class="fas fa-store"></i> Lihat Landing Page</a>
   </nav>
   <div class="sidebar-footer">
      <div class="admin-info">
         <div class="admin-avatar"><i class="fas fa-user"></i></div>
         <div>
            <div class="admin-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
            <div class="admin-role">Administrator</div>
         </div>
      </div>
      <a href="../auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Keluar</a>
   </div>
</aside>

<!-- MAIN -->
<main class="main">
   <div class="topbar">
      <h1><i class="fas fa-chart-line me-2" style="color:var(--secondary);"></i>Laporan Keuangan</h1>
   </div>
   <div class="content">

      <!-- FILTER PERIODE -->
      <form method="GET" class="fin-filter">
         <select name="periode" onchange="this.form.submit()">
            <option value="hari"   <?= $periode === 'hari'   ? 'selected' : '' ?>>Hari Ini</option>
            <option value="minggu" <?= $periode === 'minggu' ? 'selected' : '' ?>>Minggu Ini</option>
            <option value="bulan"  <?= $periode === 'bulan'  ? 'selected' : '' ?>>Bulan Ini</option>
            <option value="custom" <?= $periode === 'custom' ? 'selected' : '' ?>>Rentang Tanggal</option>
         </select>
         <?php if ($periode === 'custom'): ?>
            <label>Dari</label>
            <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>">
            <label>Sampai</label>
            <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>">
            <button type="submit">Terapkan</button>
         <?php endif; ?>
      </form>

      <!-- RINGKASAN -->
      <div class="fin-grid">
         <div class="fin-card">
            <div class="fin-label">TOTAL PENDAPATAN</div>
            <div class="fin-value">Rp <?= number_format($pendapatan, 0, ',', '.') ?></div>
         </div>
         <div class="fin-card">
            <div class="fin-label">TOTAL PENGELUARAN</div>
            <div class="fin-value neg">Rp <?= number_format($pengeluaran, 0, ',', '.') ?></div>
         </div>
         <div class="fin-card">
            <div class="fin-label">LABA BERSIH</div>
            <div class="fin-value <?= $laba < 0 ? 'neg' : '' ?>">Rp <?= number_format($laba, 0, ',', '.') ?></div>
         </div>
      </div>

      <!-- GRAFIK TREN PENDAPATAN -->
      <div class="card">
         <div class="card-header">
            <h5><i class="fas fa-chart-bar me-2" style="color:var(--secondary);"></i>Tren Pendapatan Harian</h5>
         </div>
         <div class="card-body">
            <?php if (count($tren_data) > 0): ?>
               <div class="chart-bars">
                  <?php foreach ($tren_data as $t): ?>
                     <div class="chart-bar-col">
                        <div class="chart-bar" style="height: <?= max(4, ($t['total'] / $tren_max) * 160) ?>px;" title="Rp <?= number_format($t['total'], 0, ',', '.') ?>"></div>
                        <div class="chart-bar-label"><?= date('d/m', strtotime($t['tgl'])) ?></div>
                     </div>
                  <?php endforeach; ?>
               </div>
            <?php else: ?>
               <p class="empty-state">Belum ada pendapatan pada periode ini.</p>
            <?php endif; ?>
         </div>
      </div>

      <!-- BREAKDOWN METODE PEMBAYARAN & MENU TERLARIS -->
      <div class="fin-grid" style="grid-template-columns: 1fr 1fr;">
         <div class="card">
            <div class="card-header"><h5><i class="fas fa-wallet me-2" style="color:var(--secondary);"></i>Hasil Pembayaran</h5></div>
            <table>
               <thead><tr><th>Deskripsi</th><th>Jumlah Transaksi</th><th>Total</th></tr></thead>
               <tbody>
                  <?php if ($metode && mysqli_num_rows($metode) > 0): ?>
                     <?php $m = mysqli_fetch_assoc($metode); ?>
                     <tr>
                        <td>Pesanan Selesai</td>
                        <td><?= $m['jumlah'] ?></td>
                        <td>Rp <?= number_format($m['total'], 0, ',', '.') ?></td>
                     </tr>
                  <?php else: ?>
                     <tr><td colspan="3" class="empty-state">Belum ada data.</td></tr>
                  <?php endif; ?>
               </tbody>
            </table>
         </div>
         <div class="card">
            <div class="card-header"><h5><i class="fas fa-star me-2" style="color:var(--secondary);"></i>Menu Terlaris</h5></div>
            <table>
               <thead><tr><th>Menu</th><th>Terjual</th><th>Total</th></tr></thead>
               <tbody>
                  <?php if (mysqli_num_rows($menu_terlaris) > 0): ?>
                     <?php while ($mt = mysqli_fetch_assoc($menu_terlaris)): ?>
                     <tr>
                        <td><?= htmlspecialchars($mt['name']) ?></td>
                        <td><?= $mt['qty'] ?>x</td>
                        <td>Rp <?= number_format($mt['total'], 0, ',', '.') ?></td>
                     </tr>
                     <?php endwhile; ?>
                  <?php else: ?>
                     <tr><td colspan="3" class="empty-state">Belum ada data.</td></tr>
                  <?php endif; ?>
               </tbody>
            </table>
         </div>
      </div>

   </div>
</main>

</body>
</html>
