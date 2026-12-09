# Tabel Pengujian — Inventory Management

Diisi saat sesi ujian (langkah S3). Kolom **Hasil** diisi apa yang benar-benar terjadi, **Status** diisi Sesuai / Tidak sesuai. Uji lewat browser (klik tombol, bukan curl), kecuali disebut lain.
Kondisi awal: database baru hasil import `uas_inventory.sql` + admin dibuat lewat `seed_admin.php` (admin / admin123).

| No | Fitur | Input / langkah | Hasil yang diharapkan | Hasil | Status |
|---|---|---|---|---|---|
| 1 | Buat admin | Buka `seed_admin.php`, isi form valid. Buka lagi sesudahnya | Admin dibuat lalu ke login. Percobaan kedua: halaman menolak ("admin sudah ada") | | |
| 2 | Login salah | Password salah; username tidak ada; `' OR 1=1 -- ` di username | Pesan sama untuk semuanya: "Username atau password salah." Tidak masuk | | |
| 3 | Login benar | admin / admin123 | Masuk ke dashboard, nama tampil | | |
| 4 | Akses tanpa login | Logout, lalu buka `dashboard.php`, `barang/`, `transaksi/form.php` | Semua dialihkan ke login | | |
| 5 | Logout | Klik Logout, lalu tombol Back browser | Kembali ke login; Back tidak membuka halaman terlindungi | | |
| 6 | Dashboard | Bandingkan kartu dan tabel dengan data di phpMyAdmin | Jumlah barang/kategori/supplier, total masuk/keluar bulan ini, dan barang stok ≤ 5 sama dengan database | | |
| 7 | CRUD Kategori | Tambah "Uji", edit nama, hapus | Muncul di daftar, berubah, hilang; pesan sukses tampil | | |
| 8 | Kategori duplikat | Tambah nama yang sudah ada | Ditolak dengan pesan "sudah ada" | | |
| 9 | Hapus kategori terpakai | Hapus kategori yang punya barang | Ditolak dengan pesan, bukan error PHP; data tetap ada | | |
| 10 | CRUD Supplier + validasi | Tambah dengan telepon `abc12`, lalu email `bukan-email`, lalu data valid; edit; hapus | Dua input salah ditolak; data valid tersimpan, bisa diedit dan dihapus | | |
| 11 | CRUD Barang | Tambah barang baru; edit; hapus | Barang baru stok 0; perubahan tersimpan; hapus berhasil (barang tanpa transaksi) | | |
| 12 | Kode barang duplikat / format salah | Kode `BRG001` (sudah ada); kode `A B;--` | Ditolak dengan pesan | | |
| 13 | Hapus barang bertransaksi | Hapus BRG001 | Ditolak dengan pesan; barang tetap ada | | |
| 14 | Pencarian | Cari `pul`; cari `zzzz`; cari `' OR 1=1 -- `; cari `%` | Hanya yang cocok; "Tidak ada barang yang cocok"; tidak menampilkan semua data dan tidak error | | |
| 15 | Transaksi masuk | Tambah masuk 10 untuk barang baru (stok 0) | Stok barang jadi 10 di daftar barang | | |
| 16 | Transaksi keluar melebihi stok | Barang stok 3, keluar 5 | Ditolak: "Stok tidak cukup…"; stok tetap 3 | | |
| 17 | Transaksi keluar pas stok | Barang stok 3, keluar 3 | Diterima; stok 0; barang muncul di "stok menipis" dashboard | | |
| 18 | Hapus transaksi masuk (stok jadi negatif) | Barang stok 8 dari masuk 10 dan keluar 2; hapus transaksi masuk 10 | Ditolak dengan pesan; stok tetap 8 | | |
| 19 | Edit transaksi keluar melebihi stok | Barang stok 1 (masuk 3, keluar 2); ubah keluar jadi 4 | Ditolak; data tetap | | |
| 20 | Hapus transaksi keluar | Hapus sembarang transaksi keluar | Selalu diterima; stok bertambah sesuai | | |
| 21 | Edit transaksi: barang dan jenis terkunci | Buka edit transaksi | Barang dan jenis tampil terkunci; hanya jumlah, tanggal, keterangan yang bisa diubah | | |
| 22 | Validasi jumlah/tanggal | Jumlah `0`, `-1`, `abc`; tanggal `2026-02-31` | Semua ditolak (di browser, dan di server bila JS dimatikan) | | |
| 23 | Validasi form di browser | Kirim form kosong di tiap halaman | Pesan merah di bawah field; form tidak terkirim | | |
| 24 | Konfirmasi hapus | Klik Hapus lalu Batal; lalu Hapus lalu OK | Batal: data aman. OK: data terhapus + pesan | | |
| 25 | XSS | Nama barang / keterangan transaksi berisi `<script>alert(1)</script>` | Tampil sebagai teks di semua halaman; tidak ada popup | | |
| 26 | Responsif | DevTools lebar 375px di login, dashboard, tiap daftar dan form | Tidak ada scroll horizontal halaman; navbar jadi hamburger; tombol Edit/Hapus terlihat | | |
| 27 | Stok konsisten | Bandingkan stok di daftar barang dengan query SUM di phpMyAdmin | Sama untuk semua barang; tidak ada stok negatif | | |

Catatan hasil keseluruhan: _(isi saat ujian)_
