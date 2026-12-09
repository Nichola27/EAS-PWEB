<?php
// Koneksi MySQL (mysqli, utf8mb4, mode exception). Ubah kalau user/password MySQL berbeda.
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'uas_inventory';

// shortcut: batas global, ganti ke kolom per barang kalau diminta
const STOK_MIN = 5;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
    // XAMPP default tidak strict: nilai ENUM/angka salah diam-diam diubah. Paksa strict per koneksi.
    $db->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION'");
} catch (mysqli_sql_exception $ex) {
    error_log('Koneksi DB gagal (' . $ex->getCode() . '): ' . $ex->getMessage());
    http_response_code(500);
    exit('Tidak dapat terhubung ke database. Pastikan MySQL berjalan dan database sudah diimpor.');
}
