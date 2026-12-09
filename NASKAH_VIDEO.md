# Kerangka Naskah Video Demo (3–5 menit)

Target durasi: sekitar 4:30. Syarat poster: 3–5 menit. Narator: Nichola. Bahasa santai tapi jelas; kalimat di kolom "Ucapkan" adalah contoh, boleh diganti dengan kata-katamu sendiri asal poinnya sama.
Kecepatan bicara sekitar 130 kata per menit, jadi jangan menulis naskah lebih dari 550 kata.

## Sebelum merekam (10 menit)
- [ ] Reset data: drop database `uas_inventory`, import ulang `uas_inventory.sql`, buat admin lewat `seed_admin.php` (admin / admin123). Dengan begitu data awalnya sama dengan naskah (BRG006 stok 2, BRG002 stok 4, BRG008 stok 5).
- [ ] Browser: satu jendela, zoom 100–110%, tutup tab lain, matikan notifikasi. Login belum dilakukan.
- [ ] Siapkan di VS Code (tab sudah terbuka, font diperbesar): `login.php`, `seed_admin.php`, `inc/init.php`.
- [ ] Alat rekam: Xbox Game Bar (Win+G) atau Snipping Tool mode rekam. Tes 10 detik: suara terdengar, layar terbaca.
- [ ] Buka DevTools sekali untuk memastikan mode 375px bisa dipakai (Ctrl+Shift+M).
- [ ] Baca naskah sekali dengan stopwatch. Kalau lebih dari 5 menit, pakai bagian "Kalau kepanjangan" di bawah.

## Alur dan naskah

| Waktu | Layar | Ucapkan (contoh) |
|---|---|---|
| 0:00–0:20 | Halaman login | "Halo, saya Nichola Matthew Hutabarat, NIM 5025251231. Ini aplikasi Inventory Management untuk UAS Pemrograman Web, dibuat dengan PHP native, MySQL, dan Bootstrap 5. Aplikasi ini mencatat barang beserta barang masuk dan keluarnya." |
| 0:20–0:45 | Login: isi password salah, lalu benar | "Login memakai satu akun admin. Kalau password salah, pesannya sengaja generik: 'Username atau password salah'. Sekarang saya login dengan password yang benar." |
| 0:45–1:10 | Dashboard | "Di dashboard ada jumlah barang, kategori, supplier, total barang masuk dan keluar bulan ini, tabel barang yang stoknya menipis, dan lima transaksi terakhir. Semua angka dari database." Tunjuk tabel stok menipis (BRG006, BRG002, BRG008). |
| 1:10–2:00 | Menu Barang: tambah "Kertas A4 Demo" (kategori dan supplier dari dropdown), edit namanya. Lalu tambah barang kedua "Contoh Hapus" dan hapus (klik Hapus, dialog konfirmasi, OK) | "Di menu Barang saya tambah barang baru. Kategori dan supplier diambil dari database lewat dropdown. Stok barang baru 0, karena stok tidak diketik manual tetapi dihitung dari transaksi. Saya ubah namanya, dan perubahan langsung tampil. Untuk hapus, saya tambah satu barang contoh lalu hapus: muncul konfirmasi, dan barangnya hilang dari daftar." |
| 2:00–2:50 | Menu Transaksi: masuk 10, keluar 3, keluar 15 (ditolak), hapus transaksi masuk (ditolak) | "Saya catat barang masuk 10, stoknya jadi 10. Keluar 3, stok jadi 7. Sekarang saya coba keluar 15, padahal stok 7: ditolak dengan pesan stok tidak cukup. Aturannya stok tidak boleh negatif. Aturan yang sama berlaku saat menghapus: kalau saya hapus transaksi masuk 10, stok jadi negatif, jadi ditolak juga." |
| 2:50–3:15 | Barang: cari "kertas", lalu cari `' OR 1=1 --`. Lalu form kosong atau kode salah. Lalu coba hapus kategori yang dipakai barang | "Pencarian mencari di kode dan nama. Input yang mencoba SQL injection tidak menampilkan semua data. Form divalidasi di browser dan di server: form kosong ditolak. Kategori yang masih dipakai barang tidak bisa dihapus, muncul pesan, bukan error." |
| 3:15–3:35 | DevTools lebar 375px: dashboard, daftar barang | "Tampilannya responsif. Di layar ponsel menu menjadi tombol hamburger, dan tombol Edit dan Hapus tetap terlihat di tabel." |
| 3:35–4:15 | Pindah ke VS Code: `login.php` baris 15 dan 22–23, `seed_admin.php` baris 24, `inc/init.php` baris 26 (fungsi `e()`) | "Dari sisi keamanan: semua query yang memakai input memakai prepared statement, contohnya di login baris 15, jadi input tidak pernah menjadi bagian SQL. Password di-hash dengan `password_hash` di `seed_admin.php`, dan dicek dengan `password_verify` saat login, lalu `session_regenerate_id` dipanggil supaya sesi baru. Semua output ke halaman dibungkus fungsi `e()` yang memanggil `htmlspecialchars`, jadi `<script>` tampil sebagai teks, bukan dijalankan." |
| 4:15–4:30 | Kembali ke browser: klik Logout, tampil halaman login | "Terakhir, logout. Halaman terlindungi tidak bisa dibuka lagi tanpa login. Terima kasih." |

## Kalau kepanjangan (lebih dari 5:00)
Potong dalam urutan ini sampai di bawah 5 menit:
1. Hapus bagian login salah (0:20–0:45), langsung login benar.
2. Singkatkan edit barang (tidak perlu menunjukkan edit).
3. Singkatkan demo SQL injection, cukup validasi form kosong dan hapus kategori terpakai.

Kalau kurang dari 3:00: tambahkan demo edit transaksi (barang dan jenis terkunci) dan demo CRUD supplier.

## Setelah merekam
- [ ] Putar ulang sekali: suara jelas, tulisan terbaca, tidak ada data pribadi di tab atau notifikasi.
- [ ] Cek durasi di properti file: antara 3:00 dan 5:00.
- [ ] Beri nama sesuai aturan kelompokmu atau dosen. Poster hanya mengatur nama untuk ZIP, SQL, dan PDF; untuk video tanyakan, atau pakai `UAS_PemrogramanWeb_5025251231_Nichola_Matthew_Hutabarat.mp4`.
- [ ] Simpan cadangan di dua tempat, sama seperti paket final.

## Checklist poster yang harus terlihat di video
- [ ] Login dan logout berfungsi
- [ ] Dashboard menampilkan data dari database
- [ ] CRUD berfungsi (tambah, tampil, ubah, hapus)
- [ ] Pencarian berfungsi
- [ ] Validasi form berjalan
- [ ] Tampilan responsif
- [ ] `password_hash`/`password_verify` dan prepared statement ditunjukkan di kode
