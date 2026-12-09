<?php
require __DIR__ . '/inc/init.php';
wajib_login();

// Semua query statis (tanpa input user), jadi tidak perlu prepared statement.
$jumlah = $db->query(
    'SELECT (SELECT COUNT(*) FROM barang) AS barang, (SELECT COUNT(*) FROM kategori) AS kategori, (SELECT COUNT(*) FROM supplier) AS supplier'
)->fetch_assoc();

// Total unit bulan berjalan menurut kolom tanggal (bukan created_at).
$bulan = $db->query(
    "SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN jumlah END), 0) AS masuk,
            COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN jumlah END), 0) AS keluar
     FROM transaksi_stok
     WHERE tanggal >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND tanggal < DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 1 MONTH"
)->fetch_assoc();

// Subquery stok sama dengan barang/index.php: SUM(masuk) - SUM(keluar), COALESCE 0 untuk barang tanpa transaksi.
$menipis = $db->query(
    "SELECT b.kode, b.nama, b.satuan, COALESCE(t.stok, 0) AS stok
     FROM barang b
     LEFT JOIN (SELECT barang_id, SUM(CASE jenis WHEN 'masuk' THEN jumlah ELSE -jumlah END) AS stok
                FROM transaksi_stok GROUP BY barang_id) t ON t.barang_id = b.id
     WHERE COALESCE(t.stok, 0) <= " . (int)STOK_MIN . "
     ORDER BY stok, b.kode"
)->fetch_all(MYSQLI_ASSOC);

$terakhir = $db->query(
    'SELECT t.tanggal, t.jenis, t.jumlah, t.keterangan, b.kode, b.nama, b.satuan
     FROM transaksi_stok t JOIN barang b ON b.id = t.barang_id
     ORDER BY t.tanggal DESC, t.id DESC LIMIT 5'
)->fetch_all(MYSQLI_ASSOC);

$kartu = [
    ['Barang', $jumlah['barang'], 'primary'],
    ['Kategori', $jumlah['kategori'], 'info'],
    ['Supplier', $jumlah['supplier'], 'secondary'],
];

$judul = 'Dashboard';
require __DIR__ . '/inc/header.php';
?>
<h1 class="h3">Dashboard</h1>
<p class="text-muted">Selamat datang, <?= e($_SESSION['user_nama']) ?>.</p>

<div class="row g-3 mb-3">
    <?php foreach ($kartu as $k): ?>
        <div class="col-12 col-md-4">
            <div class="card text-bg-<?= e($k[2]) ?> h-100">
                <div class="card-body">
                    <div class="small text-uppercase">Jumlah <?= e($k[0]) ?></div>
                    <div class="display-6"><?= (int)$k[1] ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="card text-bg-success h-100">
            <div class="card-body">
                <div class="small text-uppercase">Barang masuk bulan ini (unit)</div>
                <div class="display-6 fw-bold"><?= (int)$bulan['masuk'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card text-bg-warning h-100">
            <div class="card-body">
                <div class="small text-uppercase">Barang keluar bulan ini (unit)</div>
                <div class="display-6 fw-bold"><?= (int)$bulan['keluar'] ?></div>
            </div>
        </div>
    </div>
</div>

<h2 class="h5">Stok menipis (&le; <?= (int)STOK_MIN ?>)</h2>
<div class="table-responsive mb-4">
    <table class="table table-striped align-middle">
        <thead><tr><th>Kode</th><th>Nama</th><th class="text-end">Stok</th><th>Satuan</th></tr></thead>
        <tbody>
        <?php foreach ($menipis as $r): ?>
            <tr>
                <td><?= e($r['kode']) ?></td>
                <td><?= e($r['nama']) ?></td>
                <td class="text-end"><span class="badge bg-danger"><?= (int)$r['stok'] ?></span></td>
                <td><?= e($r['satuan']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$menipis): ?><tr><td colspan="4" class="text-center text-muted">Semua stok aman.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<h2 class="h5">5 transaksi terakhir</h2>
<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th class="text-end">Jumlah</th><th class="d-none d-md-table-cell">Keterangan</th></tr></thead>
        <tbody>
        <?php foreach ($terakhir as $r): ?>
            <tr>
                <td class="text-nowrap"><?= e($r['tanggal']) ?></td>
                <td><?= e($r['kode']) ?> - <?= e($r['nama']) ?></td>
                <td><span class="badge <?= $r['jenis'] === 'masuk' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= e($r['jenis']) ?></span></td>
                <td class="text-end"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td>
                <td class="d-none d-md-table-cell"><?= e($r['keterangan']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$terakhir): ?><tr><td colspan="5" class="text-center text-muted">Belum ada transaksi.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
