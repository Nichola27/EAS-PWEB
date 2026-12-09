<?php
require __DIR__ . '/../inc/init.php';
wajib_login();
$rows = $db->query('SELECT id, nama, telepon, email, alamat FROM supplier ORDER BY nama')->fetch_all(MYSQLI_ASSOC);

$judul = 'Supplier';
require __DIR__ . '/../inc/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Supplier</h1>
    <a class="btn btn-primary" href="form.php">Tambah Supplier</a>
</div>
<div class="table-responsive">
    <table class="table table-striped table-hover align-middle table-aksi">
        <thead><tr><th>Nama</th><th>Telepon</th><th>Email</th><th>Alamat</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['telepon']) ?></td>
                <td><?= e($r['email']) ?></td>
                <td><?= e($r['alamat']) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" action="hapus.php" class="d-inline" data-confirm="Hapus supplier ini?">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted">Belum ada supplier.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
