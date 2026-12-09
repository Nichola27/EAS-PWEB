<?php
// Tambah (tanpa ?id) dan edit (?id=). Pola baku untuk modul lain.
require __DIR__ . '/../inc/init.php';
wajib_login();

$id = (int)($_GET['id'] ?? 0);
$data = ['nama' => '', 'keterangan' => ''];
if ($id > 0) {
    $st = $db->prepare('SELECT nama, keterangan FROM kategori WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    $data = $st->get_result()->fetch_assoc();
    if (!$data) {
        flash('Kategori tidak ditemukan.', 'danger');
        redirect('kategori/');
    }
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama'] = trim($_POST['nama'] ?? '');
    $data['keterangan'] = trim($_POST['keterangan'] ?? '');
    if ($data['nama'] === '') {
        $err[] = 'Nama wajib diisi.';
    } elseif (mb_strlen($data['nama']) > 50) {
        $err[] = 'Nama maksimal 50 karakter.';
    }
    if (mb_strlen($data['keterangan']) > 255) {
        $err[] = 'Keterangan maksimal 255 karakter.';
    }
    if (!$err) {
        $ket = $data['keterangan'] === '' ? null : $data['keterangan'];
        try {
            if ($id > 0) {
                $st = $db->prepare('UPDATE kategori SET nama = ?, keterangan = ? WHERE id = ?');
                $st->bind_param('ssi', $data['nama'], $ket, $id);
            } else {
                $st = $db->prepare('INSERT INTO kategori (nama, keterangan) VALUES (?, ?)');
                $st->bind_param('ss', $data['nama'], $ket);
            }
            $st->execute();
            flash($id > 0 ? 'Kategori diperbarui.' : 'Kategori ditambahkan.');
            redirect('kategori/');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) {
                $err[] = 'Nama kategori sudah ada.';
            } else {
                error_log('kategori simpan gagal: ' . $ex->getMessage());
                $err[] = 'Terjadi kesalahan saat menyimpan. Coba lagi.';
            }
        }
    }
}

$judul = $id > 0 ? 'Edit Kategori' : 'Tambah Kategori';
require __DIR__ . '/../inc/header.php';
?>
<h1 class="h3 mb-3"><?= e($judul) ?></h1>
<?php foreach ($err as $m): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endforeach; ?>
<form method="post" class="col-md-8 col-lg-6 needs-validation" novalidate>
    <div class="mb-3">
        <label class="form-label" for="nama">Nama</label>
        <input class="form-control" id="nama" name="nama" maxlength="50" required value="<?= e($data['nama']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="keterangan">Keterangan (opsional)</label>
        <input class="form-control" id="keterangan" name="keterangan" maxlength="255" value="<?= e($data['keterangan']) ?>">
    </div>
    <button class="btn btn-primary">Simpan</button>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/kategori/">Batal</a>
</form>
<?php require __DIR__ . '/../inc/footer.php'; ?>
