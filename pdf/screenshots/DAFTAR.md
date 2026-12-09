# Screenshot yang dibutuhkan untuk PDF

Simpan di folder ini dengan nama persis di bawah (png atau jpg). Lalu jalankan `node build_pdf.js` dari folder `pdf/`.
Yang belum ada akan tampil sebagai kotak merah "BELUM ADA" di PDF dan muncul di daftar PERHATIAN saat build.

| File | Isi | Ketentuan poster |
|---|---|---|
| 01_login.png | Halaman login | no. 3 |
| 02_dashboard.png | Dashboard setelah login | no. 3 |
| 03_tambah.png | Pesan sukses tambah + barang baru di daftar | no. 4 |
| 04_edit.png | Pesan sukses ubah + hasil perubahan di daftar | no. 4 |
| 05_hapus_konfirmasi.png | Dialog konfirmasi hapus (diambil MANUAL, lihat di bawah) | no. 4 |
| 06_hapus_hasil.png | Pesan sukses hapus, data sudah hilang | no. 4 |
| 07_validasi_gagal.png | Form diisi salah, pesan merah tampil | no. 5 |
| 08_stok_ditolak.png | Pesan "Stok tidak cukup" | no. 5 |
| 09_pencarian.png | Hasil pencarian barang | no. 5 |
| 10_mobile.png | Tampilan lebar 375px (DevTools) | no. 5 |

Tabel hasil pengujian diambil otomatis dari `../TABEL_UJI.md` (kolom Hasil dan Status harus sudah terisi saat ujian).

## Cara cepat (otomatis)
Dari folder `pdf/` (Apache dan MySQL harus jalan, aplikasi sudah punya data):
```
node ambil_screenshot.js
```
- Edge terbuka dan mengerjakan semuanya sendiri: login, tambah/ubah/hapus barang contoh (kode SS-001), validasi gagal, stok ditolak (barang SS-002), pencarian, tampilan mobile. Data contoh dibersihkan di akhir; data lain tidak disentuh.
- **05_hapus_konfirmasi.png tidak bisa otomatis** (dialog bawaan browser). Saat skrip berhenti dan menampilkan petunjuk, tekan Win+Shift+S, tangkap dialognya, simpan di folder ini dengan nama itu, lalu tekan Enter di terminal. Kalau tidak mau berhenti: `--no-pause` (file 05 nanti kosong di PDF dan ada peringatan).
- Opsi: `--headless` (tanpa jendela, tanpa jeda), `--user x --pass y` bila akun bukan admin / admin123, `--base http://localhost/nama_folder`.
- Gambar bisa dibuat ulang kapan saja; file lama ditimpa. Tidak perlu `npm install` (playwright-core sudah ada di `node_modules/`).
- Skrip tidak mengambil tabel uji; isi `../TABEL_UJI.md` sendiri, lalu `node build_pdf.js`.
