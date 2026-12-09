# Inventory Management — UAS Pemrograman Web

Aplikasi web pengelolaan persediaan barang: data kategori, supplier, barang, dan pencatatan barang masuk/keluar dengan stok yang dihitung otomatis.

- Nama: Nichola Matthew Hutabarat
- NIM: 5025251231
- Mata kuliah: Pemrograman Web (Ujian Praktik, Project Based)

## Teknologi
HTML, CSS, JavaScript, Bootstrap 5, PHP native (mysqli), MySQL/MariaDB. Dijalankan dengan XAMPP.

## Fitur
- Login dan logout (password disimpan dengan `password_hash`, dicek dengan `password_verify`).
- Dashboard: jumlah barang, kategori, supplier; total barang masuk dan keluar bulan ini; daftar barang yang stoknya menipis (≤ 5); 5 transaksi terakhir.
- CRUD Kategori, Supplier, Barang, dan Transaksi Stok (tambah, tampil, ubah, hapus).
- Pencarian barang berdasarkan kode atau nama.
- Stok tidak disimpan sebagai kolom, tetapi dihitung dari transaksi (total masuk dikurangi total keluar), sehingga selalu konsisten.
- Stok tidak pernah boleh negatif: barang keluar melebihi stok ditolak, begitu juga mengubah atau menghapus transaksi yang akan membuat stok negatif.
- Validasi form di browser (JavaScript + Bootstrap) dan di server (PHP).
- Tampilan responsif (desktop dan mobile).
- Keamanan: prepared statement di semua query berinput, escape output (`htmlspecialchars`), sesi dengan `session_regenerate_id`, semua halaman dilindungi login, hapus hanya lewat POST.

## Kebutuhan
- XAMPP (Apache + MySQL/MariaDB) dengan PHP 7.4 atau lebih baru. Diuji pada PHP 8.2 dan MariaDB 10.4.
- Browser modern. Bootstrap dimuat dari CDN dan otomatis memakai salinan lokal di `assets/vendor/` bila CDN tidak bisa diakses.

## Instalasi
1. Salin folder `uas_inventory` ke `C:\xampp\htdocs\` sehingga ada `C:\xampp\htdocs\uas_inventory\index.php`. Jika memakai "Extract All" pada file ZIP, pastikan `index.php` berada langsung di dalam `uas_inventory` dan bukan di folder bersarang (`uas_inventory\uas_inventory\`).
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import** (di level server, bukan di dalam database tertentu), pilih file `database/uas_inventory.sql`, lalu klik **Import**. Berkas ini membuat database `uas_inventory` beserta 5 tabel dan data contoh.
4. Pengaturan koneksi ada di `config/koneksi.php` (bawaan XAMPP: host `localhost`, user `root`, tanpa password, database `uas_inventory`). Ubah di sana bila berbeda.
5. Buka `http://localhost/uas_inventory/seed_admin.php` **satu kali** untuk membuat akun admin (isi username, nama, dan password minimal 6 karakter). Setelah ada satu user, halaman ini otomatis menolak dipakai lagi.
6. Buka `http://localhost/uas_inventory/` lalu login.

### Akun demo
- Username: `admin`
- Password: `admin123` (password yang dipakai saat membuat akun lewat `seed_admin.php`; tidak tertulis di kode, hanya hash-nya yang ada di database)

Jika database diimpor ulang, tabel `users` ikut kosong, jadi langkah 5 perlu diulang.

## Cara penggunaan
- **Login**: isi username dan password. Tombol "Lihat" menampilkan password. Setelah login, menu muncul di bagian atas (di layar kecil menjadi tombol hamburger).
- **Dashboard**: ringkasan data. Barang dengan stok ≤ 5 tampil di tabel "stok menipis".
- **Kategori / Supplier**: "Tambah" untuk data baru, "Edit" untuk mengubah, "Hapus" untuk menghapus (ada konfirmasi). Data yang masih dipakai barang tidak bisa dihapus dan muncul pesan penjelasan.
- **Barang**: daftar menampilkan kategori, supplier, dan stok saat ini. Gunakan kotak pencarian untuk mencari kode atau nama, dan "Reset" untuk menampilkan semua. Stok barang baru adalah 0; stok berubah lewat transaksi. Barang yang sudah punya transaksi tidak bisa dihapus.
- **Transaksi Stok**: pilih barang, jenis (masuk/keluar), jumlah, tanggal, dan keterangan. Barang keluar yang melebihi stok ditolak. Saat mengubah transaksi, barang dan jenis tidak bisa diganti, hanya jumlah, tanggal, dan keterangan. Menghapus transaksi masuk ditolak bila stok akan menjadi negatif.
- **Logout**: tombol di menu atas.

## Struktur folder
```
index.php login.php logout.php dashboard.php seed_admin.php
config/koneksi.php        koneksi database dan konstanta STOK_MIN
inc/init.php              session, fungsi bantu (e, wajib_login, hitung stok)
inc/header.php footer.php tata letak bersama
kategori/ supplier/ barang/ transaksi/   index.php, form.php (tambah + ubah), hapus.php
assets/                   app.js, style.css, vendor/ (Bootstrap lokal)
database/uas_inventory.sql   struktur tabel dan data contoh
```

## Database
Lima tabel: `users`, `kategori`, `supplier`, `barang`, `transaksi_stok`. Relasi: kategori 1-N barang, supplier 1-N barang, barang 1-N transaksi_stok. Semua foreign key memakai `ON DELETE RESTRICT`, sehingga data yang masih dipakai tidak bisa terhapus tanpa sengaja.

## Catatan
- Batas stok menipis (5) adalah satu konstanta global `STOK_MIN` di `config/koneksi.php`.
- `seed_admin.php` aman dibiarkan karena menolak berjalan jika sudah ada user; boleh juga dihapus setelah admin dibuat.
