<?php
require __DIR__ . '/../inc/init.php';
wajib_login();

$q = trim($_GET['q'] ?? '');
// % dan _ milik user di-escape supaya dicari sebagai teks biasa; wildcard % ditambahkan di sini.
$like = '%' . addcslashes($q, '\\%_') . '%';
// Stok diturunkan dari transaksi (bukan kolom): SUM(masuk) - SUM(keluar), COALESCE 0 untuk barang baru.
$st = $db->prepare(
    "SELECT b.id, b.kode, b.nama, b.satuan, k.nama AS kategori, s.nama AS supplier, COALESCE(t.stok, 0) AS stok
     FROM barang b
     JOIN kategori k ON k.id = b.kategori_id
     JOIN supplier s ON s.id = b.supplier_id
     LEFT JOIN (SELECT barang_id, SUM(CASE jenis WHEN 'masuk' THEN jumlah ELSE -jumlah END) AS stok
                FROM transaksi_stok GROUP BY barang_id) t ON t.barang_id = b.id
     WHERE b.kode LIKE ? OR b.nama LIKE ?
     ORDER BY b.kode"
);
$st->bind_param('ss', $like, $like);
$st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Barang';
require __DIR__ . '/../inc/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Barang</h1>
    <a class="btn btn-primary" href="form.php">Tambah Barang</a>
</div>
<form method="get" class="row g-2 mb-3">
    <div class="col">
        <input class="form-control" type="search" name="q" placeholder="Cari kode atau nama barang" aria-label="Cari barang" maxlength="100" value="<?= e($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Cari</button>
        <?php if ($q !== ''): ?><a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/barang/">Reset</a><?php endif; ?>
    </div>
</form>
<div class="table-responsive">
    <table class="table table-striped table-hover align-middle table-aksi">
        <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Supplier</th><th>Satuan</th><th class="text-end">Stok</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['kode']) ?></td>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['kategori']) ?></td>
                <td><?= e($r['supplier']) ?></td>
                <td><?= e($r['satuan']) ?></td>
                <td class="text-end">
                    <span class="badge <?= (int)$r['stok'] <= STOK_MIN ? 'bg-danger' : 'bg-success' ?>"><?= (int)$r['stok'] ?></span>
                </td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" action="hapus.php" class="d-inline" data-confirm="Hapus barang ini?">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted"><?= $q !== '' ? 'Tidak ada barang yang cocok.' : 'Belum ada barang.' ?></td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
