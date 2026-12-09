<?php
// Dipakai semua halaman: session, koneksi, helper.
ini_set('display_errors', '0'); // error ke error_log, tidak ke browser
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header_remove('X-Powered-By');

// Semua input form/query adalah string; nilai array (mis. q[]=x) ditolak sebelum dipakai halaman mana pun.
foreach ([$_GET, $_POST] as $masukan) {
    foreach ($masukan as $nilai) {
        if (is_array($nilai)) {
            http_response_code(400);
            exit('Permintaan tidak valid.');
        }
    }
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require __DIR__ . '/../config/koneksi.php';

// URL dasar aplikasi (mis. "/uas_inventory"), dihitung dari lokasi skrip yang berjalan.
$rel = str_replace('\\', '/', substr(realpath($_SERVER['SCRIPT_FILENAME']), strlen(realpath(__DIR__ . '/..'))));
define('BASE_URL', substr($_SERVER['SCRIPT_NAME'], 0, -strlen($rel)));

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

function wajib_login()
{
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

// Pesan sekali tampil; dirender header.php. $tipe: success|danger|warning|info
function flash($pesan, $tipe = 'success')
{
    $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
}

// Stok = SUM(masuk) - SUM(keluar). $kecuali_id: abaikan satu transaksi (untuk edit/hapus).
function hitung_stok($db, $barang_id, $kecuali_id = 0)
{
    $st = $db->prepare(
        "SELECT COALESCE(SUM(CASE jenis WHEN 'masuk' THEN jumlah ELSE -jumlah END), 0)
         FROM transaksi_stok WHERE barang_id = ? AND id <> ?"
    );
    $st->bind_param('ii', $barang_id, $kecuali_id);
    $st->execute();
    $st->bind_result($stok);
    $st->fetch();
    $st->close();
    return (int)$stok;
}

// Mulai transaksi DB dan kunci baris barang (SELECT ... FOR UPDATE): dua permintaan bersamaan pada
// barang yang sama dijalankan bergantian, jadi cek stok_valid + tulis tidak bisa saling menyalip.
// Pemanggil wajib commit() atau rollback(). Return false kalau barang tidak ada.
function kunci_barang($db, $barang_id)
{
    $db->begin_transaction();
    $st = $db->prepare('SELECT id FROM barang WHERE id = ? FOR UPDATE');
    $st->bind_param('i', $barang_id);
    $st->execute();
    $ada = $st->get_result()->num_rows > 0;
    $st->close();
    return $ada;
}

// Aturan tunggal: stok tanpa transaksi ini + efek baru harus >= 0.
// $efek: +jumlah (masuk), -jumlah (keluar), 0 (hapus). Dipakai tambah/edit/hapus transaksi.
function stok_valid($db, $barang_id, $efek, $kecuali_id = 0)
{
    return hitung_stok($db, $barang_id, $kecuali_id) + $efek >= 0;
}
