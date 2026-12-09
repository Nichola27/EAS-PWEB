<?php
require __DIR__ . '/../inc/init.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

$id = (int)($_POST['id'] ?? 0);
try {
    $st = $db->prepare('DELETE FROM kategori WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    if ($st->affected_rows > 0) {
        flash('Kategori dihapus.');
    } else {
        flash('Kategori tidak ditemukan.', 'danger');
    }
} catch (mysqli_sql_exception $ex) {
    if ($ex->getCode() === 1451) {
        flash('Kategori tidak bisa dihapus karena masih dipakai oleh barang.', 'danger');
    } else {
        error_log('kategori hapus gagal: ' . $ex->getMessage());
        flash('Terjadi kesalahan saat menghapus.', 'danger');
    }
}
redirect('kategori/');
