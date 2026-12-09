<?php
require __DIR__ . '/inc/init.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$err = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $user = null;
    try {
        $st = $db->prepare('SELECT id, password, nama FROM users WHERE username = ?');
        $st->bind_param('s', $username);
        $st->execute();
        $user = $st->get_result()->fetch_assoc();
    } catch (mysqli_sql_exception $ex) {
        error_log('Login query gagal: ' . $ex->getMessage());
    }
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_nama'] = $user['nama'];
        redirect('dashboard.php');
    }
    // Pesan sama untuk username salah, password salah, atau error server.
    $err = 'Username atau password salah.';
}

$judul = 'Login';
require __DIR__ . '/inc/header.php';
?>
<div class="row justify-content-center mt-md-5">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">Login Inventory</h1>
                <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" maxlength="50" required autofocus value="<?= e($username) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <input class="form-control" type="password" id="password" name="password" required>
                            <button class="btn btn-outline-secondary" type="button" data-toggle-pw="password">Lihat</button>
                        </div>
                    </div>
                    <button class="btn btn-primary w-100">Masuk</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
