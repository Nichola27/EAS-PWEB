<?php
require __DIR__ . '/../inc/init.php';
wajib_login();

$rows = $db->query(
    'SELECT t.id, t.tanggal, t.jenis, t.jumlah, t.keterangan, b.kode, b.nama, b.satuan
     FROM transaksi_stok t JOIN barang b ON b.id = t.barang_id
     ORDER BY t.tanggal DESC, t.id DESC'
)->fetch_all(MYSQLI_ASSOC);

$judul = 'Transaksi Stok';
require __DIR__ . '/../inc/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Transaksi Stok</h1>
    <a class="btn btn-primary" href="form.php">Tambah Transaksi</a>
</div>
<div class="table-responsive">
    <table class="table table-striped table-hover align-middle table-aksi">
        <thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th class="text-end">Jumlah</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="text-nowrap"><?= e($r['tanggal']) ?></td>
                <td><?= e($r['kode']) ?> - <?= e($r['nama']) ?></td>
                <td><span class="badge <?= $r['jenis'] === 'masuk' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= e($r['jenis']) ?></span></td>
                <td class="text-end"><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?></td>
                <td><?= e($r['keterangan']) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" action="hapus.php" class="d-inline" data-confirm="Hapus transaksi ini?">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">Belum ada transaksi.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
