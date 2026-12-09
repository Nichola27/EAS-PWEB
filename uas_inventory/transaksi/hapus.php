<?php
require __DIR__ . '/../inc/init.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

$id = (int)($_POST['id'] ?? 0);
$st = $db->prepare('SELECT barang_id FROM transaksi_stok WHERE id = ?');
$st->bind_param('i', $id);
$st->execute();
$trx = $st->get_result()->fetch_assoc();
if (!$trx) {
    flash('Transaksi tidak ditemukan.', 'danger');
    redirect('transaksi/');
}

try {
    kunci_barang($db, (int)$trx['barang_id']);
    // Hapus = efek 0: stok tanpa transaksi ini harus tetap >= 0 (menolak hapus transaksi masuk yang sudah terpakai).
    if (!stok_valid($db, (int)$trx['barang_id'], 0, $id)) {
        $db->rollback();
        flash('Transaksi tidak bisa dihapus karena stok barang akan menjadi negatif.', 'danger');
    } else {
        $st = $db->prepare('DELETE FROM transaksi_stok WHERE id = ?');
        $st->bind_param('i', $id);
        $st->execute();
        $db->commit();
        flash('Transaksi dihapus.');
    }
} catch (mysqli_sql_exception $ex) {
    $db->rollback();
    error_log('transaksi hapus gagal: ' . $ex->getMessage());
    flash('Terjadi kesalahan saat menghapus.', 'danger');
}
redirect('transaksi/');
