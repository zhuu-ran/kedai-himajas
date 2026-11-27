<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$edit_data = null;

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM expenses WHERE id = $id");
    header('Location: pengeluaran.php?msg=hapus');
    exit();
}

// AMBIL DATA EDIT
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM expenses WHERE id = $id"));
}

// SIMPAN (tambah / update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id           = (int)($_POST['id'] ?? 0);
    $category_id  = (int)$_POST['category_id'];
    $description  = mysqli_real_escape_string($koneksi, $_POST['description']);
    $amount_raw   = $_POST['amount'] ?? '0';
    $amount       = (int)preg_replace('/[^0-9]/', '', $amount_raw);
    $expense_date = mysqli_real_escape_string($koneksi, $_POST['expense_date']);
    $userId       = (int)$_SESSION['id'];

    if ($id > 0) {
        mysqli_query($koneksi, "
            UPDATE expenses
            SET category_id=$category_id, description='$description', amount=$amount, expense_date='$expense_date'
            WHERE id=$id
        ");
        header('Location: pengeluaran.php?msg=update');
    } else {
        mysqli_query($koneksi, "
            INSERT INTO expenses (category_id, description, amount, expense_date, created_by)
            VALUES ($category_id, '$description', $amount, '$expense_date', $userId)
        ");
        header('Location: pengeluaran.php?msg=tambah');
    }
    exit();
}

// FILTER TANGGAL
$dari    = $_GET['dari'] ?? date('Y-m-01');
$sampai  = $_GET['sampai'] ?? date('Y-m-d');
$dariSql = mysqli_real_escape_string($koneksi, $dari);
$sampaiSql = mysqli_real_escape_string($koneksi, $sampai);

$kategoriList = mysqli_query($koneksi, "SELECT * FROM expense_categories ORDER BY name");

$expenses = mysqli_query($koneksi, "
    SELECT e.*, c.name AS category_name
    FROM expenses e
    JOIN expense_categories c ON e.category_id = c.id
    WHERE e.expense_date BETWEEN '$dariSql' AND '$sampaiSql'
    ORDER BY e.expense_date DESC, e.id DESC
");

$total_pengeluaran = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT COALESCE(SUM(amount),0) AS total FROM expenses
    WHERE expense_date BETWEEN '$dariSql' AND '$sampaiSql'
"))['total'];

// PESAN NOTIF
$notif = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'tambah') $notif = 'Pengeluaran berhasil ditambahkan.';
    if ($_GET['msg'] === 'update') $notif = 'Pengeluaran berhasil diperbarui.';
    if ($_GET['msg'] === 'hapus')  $notif = 'Pengeluaran berhasil dihapus.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1">
   <title>Pengeluaran - Kedai Himajas</title>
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
      <a href="keuangan.php" class="nav-item"><i class="fas fa-chart-line"></i> Laporan Keuangan</a>
      <a href="pengeluaran.php" class="nav-item active"><i class="fas fa-money-bill-wave"></i> Pengeluaran</a>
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
      <h1><i class="fas fa-money-bill-wave me-2" style="color:var(--secondary);"></i>Pengeluaran</h1>
   </div>
   <div class="content">

      <?php if ($notif): ?>
         <div class="notif"><i class="fas fa-check-circle me-2"></i><?= $notif ?></div>
      <?php endif; ?>

      <!-- FORM TAMBAH / EDIT -->
      <div class="card">
         <div class="card-header">
            <h5><?= $edit_data ? '<i class="fas fa-edit me-2"></i>Edit Pengeluaran' : '<i class="fas fa-plus me-2"></i>Tambah Pengeluaran' ?></h5>
         </div>
         <div class="card-body">
            <form method="POST">
               <input type="hidden" name="id" value="<?= $edit_data['id'] ?? 0 ?>">
               <div class="form-grid">
                  <div class="form-group">
                     <label>Kategori *</label>
                     <select name="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php mysqli_data_seek($kategoriList, 0); while ($k = mysqli_fetch_assoc($kategoriList)): ?>
                           <option value="<?= $k['id'] ?>" <?= (($edit_data['category_id'] ?? '') == $k['id']) ? 'selected' : '' ?>>
                              <?= htmlspecialchars($k['name']) ?>
                           </option>
                        <?php endwhile; ?>
                     </select>
                  </div>
                  <div class="form-group">
                     <label>Jumlah (Rp) *</label>
                     <input type="number" name="amount" value="<?= $edit_data['amount'] ?? '' ?>" placeholder="50000" required min="0">
                  </div>
                  <div class="form-group">
                     <label>Tanggal *</label>
                     <input type="date" name="expense_date" value="<?= $edit_data['expense_date'] ?? date('Y-m-d') ?>" required>
                  </div>
                  <div class="form-group full">
                     <label>Deskripsi *</label>
                     <input type="text" name="description" value="<?= htmlspecialchars($edit_data['description'] ?? '') ?>" placeholder="Contoh: Belanja ayam &amp; bumbu" required>
                  </div>
               </div>
               <div class="form-actions">
                  <button type="submit" class="btn-save">
                     <i class="fas fa-save me-1"></i><?= $edit_data ? 'Simpan Perubahan' : 'Tambah Pengeluaran' ?>
                  </button>
                  <?php if ($edit_data): ?>
                     <a href="pengeluaran.php" class="btn-cancel">Batal</a>
                  <?php endif; ?>
               </div>
            </form>
         </div>
      </div>

      <!-- FILTER TANGGAL -->
      <form method="GET" class="fin-filter">
         <label>Dari</label>
         <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>">
         <label>Sampai</label>
         <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>">
         <button type="submit"><i class="fas fa-filter me-1"></i>Terapkan</button>
      </form>

      <!-- TABEL PENGELUARAN -->
      <div class="card">
         <div class="card-header">
            <h5><i class="fas fa-list me-2" style="color:var(--secondary);"></i>Daftar Pengeluaran (<?= mysqli_num_rows($expenses) ?>)</h5>
            <strong style="color:#dc3545;">Total: Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></strong>
         </div>
         <table>
            <thead>
               <tr>
                  <th>Tanggal</th>
                  <th>Kategori</th>
                  <th>Deskripsi</th>
                  <th>Jumlah</th>
                  <th>Aksi</th>
               </tr>
            </thead>
            <tbody>
               <?php if (mysqli_num_rows($expenses) > 0): ?>
                  <?php while ($e = mysqli_fetch_assoc($expenses)): ?>
                  <tr>
                     <td><?= date('d/m/Y', strtotime($e['expense_date'])) ?></td>
                     <td><?= htmlspecialchars($e['category_name']) ?></td>
                     <td><?= htmlspecialchars($e['description']) ?></td>
                     <td>Rp <?= number_format($e['amount'], 0, ',', '.') ?></td>
                     <td>
                        <a href="pengeluaran.php?edit=<?= $e['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i> Edit</a>
                        <button class="btn-hapus" onclick="if(confirm('Hapus pengeluaran ini?')) window.location.href='pengeluaran.php?hapus=<?= $e['id'] ?>'">
                           <i class="fas fa-trash"></i> Hapus
                        </button>
                     </td>
                  </tr>
                  <?php endwhile; ?>
               <?php else: ?>
                  <tr><td colspan="5" class="empty-state">Belum ada data pengeluaran pada rentang tanggal ini.</td></tr>
               <?php endif; ?>
            </tbody>
         </table>
      </div>

   </div>
</main>

</body>
</html>
