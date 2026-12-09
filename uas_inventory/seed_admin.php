<?php
// Membuat satu akun admin lewat form. Menolak jalan kalau sudah ada user (tanpa wajib_login: belum ada user untuk login).
require __DIR__ . '/inc/init.php';

$ada = (int)$db->query('SELECT COUNT(*) FROM users')->fetch_row()[0] > 0;
$err = '';
$username = 'admin';
$nama = 'Administrator';

if (!$ada && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $nama === '' || $password === '') {
        $err = 'Semua kolom wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $err = 'Username 3-50 karakter: huruf, angka, atau underscore.';
    } elseif (mb_strlen($nama) > 100) {
        $err = 'Nama maksimal 100 karakter.';
    } elseif (strlen($password) < 6) {
        $err = 'Password minimal 6 karakter.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // INSERT ... WHERE NOT EXISTS: dua permintaan bersamaan tetap hanya membuat satu user.
        $st = $db->prepare('INSERT INTO users (username, password, nama) SELECT ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users)');
        $st->bind_param('sss', $username, $hash, $nama);
        $st->execute();
        if ($st->affected_rows === 1) {
            flash('Admin dibuat. Silakan login.');
            redirect('login.php');
        }
        $ada = true;
    }
}

$judul = 'Buat Admin';
require __DIR__ . '/inc/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">Buat Akun Admin</h1>
                <?php if ($ada): ?>
                    <div class="alert alert-warning mb-0">Admin sudah ada. Halaman ini dinonaktifkan. <a href="<?= BASE_URL ?>/login.php">Ke halaman login</a></div>
                <?php else: ?>
                    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
                    <form method="post" autocomplete="off">
                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" id="username" name="username" maxlength="50" required value="<?= e($username) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="nama">Nama</label>
                            <input class="form-control" id="nama" name="nama" maxlength="100" required value="<?= e($nama) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Password (min. 6 karakter)</label>
                            <input class="form-control" type="password" id="password" name="password" minlength="6" required>
                        </div>
                        <button class="btn btn-primary w-100">Buat Admin</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
