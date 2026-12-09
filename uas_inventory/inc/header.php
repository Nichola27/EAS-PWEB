<?php defined('BASE_URL') or exit;
// Set $judul sebelum include. Navbar hanya tampil kalau sudah login.
$judul = $judul ?? 'Inventory';
$menu = ['dashboard.php' => 'Dashboard', 'kategori/' => 'Kategori', 'supplier/' => 'Supplier', 'barang/' => 'Barang', 'transaksi/' => 'Transaksi Stok'];
$aktif = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - Inventory</title>
    <!-- CDN dulu; kalau gagal dimuat, onerror pindah ke salinan lokal -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          onerror="this.onerror=null;this.href='<?= BASE_URL ?>/assets/vendor/bootstrap.min.css'">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<?php if (!empty($_SESSION['user_id'])): ?>
<nav class="navbar navbar-expand-md navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/dashboard.php">Inventory</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as $href => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= strpos($aktif, BASE_URL . '/' . $href) === 0 ? ' active' : '' ?>"
                           href="<?= BASE_URL . '/' . $href ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <span class="navbar-text me-md-3"><?= e($_SESSION['user_nama'] ?? '') ?></span>
            <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
        </div>
    </div>
</nav>
<?php endif; ?>
<main class="container py-4">
<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?= e($_SESSION['flash']['tipe']) ?> alert-dismissible fade show" role="alert">
        <?= e($_SESSION['flash']['pesan']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
