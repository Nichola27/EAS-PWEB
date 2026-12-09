<?php
require __DIR__ . '/../inc/init.php';
wajib_login();
$rows = $db->query('SELECT id, nama, keterangan FROM kategori ORDER BY nama')->fetch_all(MYSQLI_ASSOC);

$judul = 'Kategori';
require __DIR__ . '/../inc/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Kategori</h1>
    <a class="btn btn-primary" href="form.php">Tambah Kategori</a>
</div>
<div class="table-responsive">
    <table class="table table-striped table-hover align-middle table-aksi">
        <thead><tr><th>Nama</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['keterangan']) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" action="hapus.php" class="d-inline" data-confirm="Hapus kategori ini?">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="3" class="text-center text-muted">Belum ada kategori.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
