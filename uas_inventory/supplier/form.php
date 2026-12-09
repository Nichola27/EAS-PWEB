<?php
// Tambah (tanpa ?id) dan edit (?id=). Pola sama dengan kategori/form.php.
require __DIR__ . '/../inc/init.php';
wajib_login();

$id = (int)($_GET['id'] ?? 0);
$data = ['nama' => '', 'telepon' => '', 'email' => '', 'alamat' => ''];
if ($id > 0) {
    $st = $db->prepare('SELECT nama, telepon, email, alamat FROM supplier WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    $data = $st->get_result()->fetch_assoc();
    if (!$data) {
        flash('Supplier tidak ditemukan.', 'danger');
        redirect('supplier/');
    }
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['nama', 'telepon', 'email', 'alamat'] as $k) {
        $data[$k] = trim($_POST[$k] ?? '');
    }
    if ($data['nama'] === '') {
        $err[] = 'Nama wajib diisi.';
    } elseif (mb_strlen($data['nama']) > 100) {
        $err[] = 'Nama maksimal 100 karakter.';
    }
    if ($data['telepon'] === '') {
        $err[] = 'Telepon wajib diisi.';
    } elseif (!preg_match('/^\+?[0-9]{6,19}$/', $data['telepon'])) {
        $err[] = 'Telepon hanya angka (boleh diawali +), 6-19 digit.';
    }
    if ($data['email'] !== '' && (mb_strlen($data['email']) > 100 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL))) {
        $err[] = 'Format email tidak valid.';
    }
    if (mb_strlen($data['alamat']) > 255) {
        $err[] = 'Alamat maksimal 255 karakter.';
    }
    if (!$err) {
        $email = $data['email'] === '' ? null : $data['email'];
        $alamat = $data['alamat'] === '' ? null : $data['alamat'];
        try {
            if ($id > 0) {
                $st = $db->prepare('UPDATE supplier SET nama = ?, telepon = ?, email = ?, alamat = ? WHERE id = ?');
                $st->bind_param('ssssi', $data['nama'], $data['telepon'], $email, $alamat, $id);
            } else {
                $st = $db->prepare('INSERT INTO supplier (nama, telepon, email, alamat) VALUES (?, ?, ?, ?)');
                $st->bind_param('ssss', $data['nama'], $data['telepon'], $email, $alamat);
            }
            $st->execute();
            flash($id > 0 ? 'Supplier diperbarui.' : 'Supplier ditambahkan.');
            redirect('supplier/');
        } catch (mysqli_sql_exception $ex) {
            error_log('supplier simpan gagal: ' . $ex->getMessage());
            $err[] = 'Terjadi kesalahan saat menyimpan. Coba lagi.';
        }
    }
}

$judul = $id > 0 ? 'Edit Supplier' : 'Tambah Supplier';
require __DIR__ . '/../inc/header.php';
?>
<h1 class="h3 mb-3"><?= e($judul) ?></h1>
<?php foreach ($err as $m): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endforeach; ?>
<form method="post" class="col-md-8 col-lg-6 needs-validation" novalidate>
    <div class="mb-3">
        <label class="form-label" for="nama">Nama</label>
        <input class="form-control" id="nama" name="nama" maxlength="100" required value="<?= e($data['nama']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="telepon">Telepon</label>
        <input class="form-control" id="telepon" name="telepon" maxlength="20" required pattern="\+?[0-9]{6,19}"
               inputmode="tel" title="Angka saja, boleh diawali +" value="<?= e($data['telepon']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="email">Email (opsional)</label>
        <input class="form-control" type="email" id="email" name="email" maxlength="100" value="<?= e($data['email']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="alamat">Alamat (opsional)</label>
        <input class="form-control" id="alamat" name="alamat" maxlength="255" value="<?= e($data['alamat']) ?>">
    </div>
    <button class="btn btn-primary">Simpan</button>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/supplier/">Batal</a>
</form>
<?php require __DIR__ . '/../inc/footer.php'; ?>
