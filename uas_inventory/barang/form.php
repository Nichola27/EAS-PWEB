<?php
// Tambah (tanpa ?id) dan edit (?id=). Tidak ada input stok: stok berasal dari transaksi.
require __DIR__ . '/../inc/init.php';
wajib_login();

$kategori = $db->query('SELECT id, nama FROM kategori ORDER BY nama')->fetch_all(MYSQLI_ASSOC);
$supplier = $db->query('SELECT id, nama FROM supplier ORDER BY nama')->fetch_all(MYSQLI_ASSOC);

$id = (int)($_GET['id'] ?? 0);
$data = ['kode' => '', 'nama' => '', 'satuan' => '', 'kategori_id' => 0, 'supplier_id' => 0];
if ($id > 0) {
    $st = $db->prepare('SELECT kode, nama, satuan, kategori_id, supplier_id FROM barang WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    $data = $st->get_result()->fetch_assoc();
    if (!$data) {
        flash('Barang tidak ditemukan.', 'danger');
        redirect('barang/');
    }
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['kode', 'nama', 'satuan'] as $k) {
        $data[$k] = trim($_POST[$k] ?? '');
    }
    $data['kategori_id'] = (int)($_POST['kategori_id'] ?? 0);
    $data['supplier_id'] = (int)($_POST['supplier_id'] ?? 0);

    if ($data['kode'] === '') {
        $err[] = 'Kode wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $data['kode'])) {
        $err[] = 'Kode maksimal 20 karakter: huruf, angka, - atau _.';
    }
    if ($data['nama'] === '') {
        $err[] = 'Nama wajib diisi.';
    } elseif (mb_strlen($data['nama']) > 100) {
        $err[] = 'Nama maksimal 100 karakter.';
    }
    if ($data['satuan'] === '') {
        $err[] = 'Satuan wajib diisi.';
    } elseif (mb_strlen($data['satuan']) > 20) {
        $err[] = 'Satuan maksimal 20 karakter.';
    }
    if (!in_array($data['kategori_id'], array_column($kategori, 'id'))) {
        $err[] = 'Pilih kategori yang valid.';
    }
    if (!in_array($data['supplier_id'], array_column($supplier, 'id'))) {
        $err[] = 'Pilih supplier yang valid.';
    }
    if (!$err) {
        try {
            if ($id > 0) {
                $st = $db->prepare('UPDATE barang SET kode = ?, nama = ?, satuan = ?, kategori_id = ?, supplier_id = ? WHERE id = ?');
                $st->bind_param('sssiii', $data['kode'], $data['nama'], $data['satuan'], $data['kategori_id'], $data['supplier_id'], $id);
            } else {
                $st = $db->prepare('INSERT INTO barang (kode, nama, satuan, kategori_id, supplier_id) VALUES (?, ?, ?, ?, ?)');
                $st->bind_param('sssii', $data['kode'], $data['nama'], $data['satuan'], $data['kategori_id'], $data['supplier_id']);
            }
            $st->execute();
            flash($id > 0 ? 'Barang diperbarui.' : 'Barang ditambahkan.');
            redirect('barang/');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) {
                $err[] = 'Kode barang sudah dipakai.';
            } else {
                error_log('barang simpan gagal: ' . $ex->getMessage());
                $err[] = 'Terjadi kesalahan saat menyimpan. Coba lagi.';
            }
        }
    }
}

$judul = $id > 0 ? 'Edit Barang' : 'Tambah Barang';
require __DIR__ . '/../inc/header.php';
?>
<h1 class="h3 mb-3"><?= e($judul) ?></h1>
<?php foreach ($err as $m): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endforeach; ?>
<form method="post" class="col-md-8 col-lg-6 needs-validation" novalidate>
    <div class="mb-3">
        <label class="form-label" for="kode">Kode</label>
        <input class="form-control" id="kode" name="kode" maxlength="20" required pattern="[A-Za-z0-9_\-]{1,20}"
               title="Huruf, angka, - atau _" value="<?= e($data['kode']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="nama">Nama</label>
        <input class="form-control" id="nama" name="nama" maxlength="100" required value="<?= e($data['nama']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="satuan">Satuan</label>
        <input class="form-control" id="satuan" name="satuan" maxlength="20" required placeholder="pcs, rim, dus" value="<?= e($data['satuan']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="kategori_id">Kategori</label>
        <select class="form-select" id="kategori_id" name="kategori_id" required>
            <option value="">-- Pilih kategori --</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int)$k['id'] ?>"<?= (int)$k['id'] === (int)$data['kategori_id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="supplier_id">Supplier</label>
        <select class="form-select" id="supplier_id" name="supplier_id" required>
            <option value="">-- Pilih supplier --</option>
            <?php foreach ($supplier as $s): ?>
                <option value="<?= (int)$s['id'] ?>"<?= (int)$s['id'] === (int)$data['supplier_id'] ? ' selected' : '' ?>><?= e($s['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <p class="text-muted small">Stok tidak diisi di sini; stok dihitung dari transaksi masuk/keluar.</p>
    <button class="btn btn-primary">Simpan</button>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/barang/">Batal</a>
</form>
<?php require __DIR__ . '/../inc/footer.php'; ?>
