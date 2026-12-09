# PLAN UAS Pemrograman Web — Inventory Management

Pemilik tugas: Nichola Matthew Hutabarat (NIM 5025251231). Pengerja: Bagas.
Stack: HTML, CSS, JavaScript, Bootstrap 5, PHP native, MySQL (XAMPP).
Project: **Alt 3 — Inventory Management** (pilihan lain: Complaint, Job Portal; cadangan: Complaint dengan satu role admin).

## Keputusan yang sudah dikonfirmasi
- Ujian di laptop sendiri (bukan PC lab). Kode boleh disiapkan sebelum ujian.
- Ada internet: Bootstrap boleh lewat CDN, simpan salinan lokal sebagai cadangan.
- Dosen tidak memberi fitur tambahan di hari-H.
- PDF dan video dikumpulkan sesudah ujian 180 menit.
- Nama tim tidak dipakai di aplikasi.

## Temuan lingkungan
- Folder project kosong.
- `C:\xampp` tinggal sisa file (tanpa `htdocs`, `php`, `mysql`, `apache`). Log XAMPP 8.0.30 menunjukkan "MySQL shutdown unexpectedly".
- **XAMPP wajib dipasang ulang dan diuji dulu (T0).**

## Scope
**Masuk:** login/logout (1 akun admin), dashboard, CRUD Kategori, Supplier, Barang, Transaksi Stok (masuk/keluar), stok terhitung (tidak boleh negatif), pencarian barang, validasi JS + server, responsif, prepared statement, password_hash/verify, session guard, escape output, README, .sql, ZIP, PDF, video.

**Tidak masuk:** multi-role, registrasi, CRUD user, harga/nilai persediaan, laporan/export, chart, pagination, AJAX, upload gambar, token CSRF (diganti hapus via POST), stok minimum per barang (pakai satu konstanta).

## Skema database `uas_inventory` (InnoDB, utf8mb4)
| Tabel | Kolom |
|---|---|
| users | id PK AI; username VARCHAR(50) UNIQUE; password VARCHAR(255); nama VARCHAR(100); created_at |
| kategori | id PK AI; nama VARCHAR(50) UNIQUE; keterangan VARCHAR(255) NULL |
| supplier | id PK AI; nama VARCHAR(100); telepon VARCHAR(20); email VARCHAR(100) NULL; alamat VARCHAR(255) NULL |
| barang | id PK AI; kode VARCHAR(20) UNIQUE; nama VARCHAR(100); satuan VARCHAR(20); kategori_id FK; supplier_id FK; created_at. **Tidak ada kolom stok.** |
| transaksi_stok | id PK AI; barang_id FK; jenis ENUM('masuk','keluar'); jumlah INT CHECK (jumlah > 0); tanggal DATE; keterangan VARCHAR(255) NULL; created_at |

Semua FK: `ON DELETE RESTRICT ON UPDATE CASCADE`. Relasi: kategori 1-N barang, supplier 1-N barang, barang 1-N transaksi_stok.

**Stok** = SUM(masuk) − SUM(keluar) per barang (LEFT JOIN subquery, COALESCE 0).

**Aturan tunggal (satu fungsi di `inc/init.php`, dipakai di tambah/edit/hapus):** stok barang tanpa transaksi ini + efek baru harus >= 0.
- Edit: barang dan jenis dikunci; hanya jumlah, tanggal, keterangan yang berubah.
- Hapus: efek baru = 0.

`STOK_MIN = 5` di config. Komentar: `shortcut: batas global, ganti ke kolom per barang kalau diminta`.

**Seed:** 3 kategori, 3 supplier, 8 barang, sekitar 15 transaksi (bulan ini dan bulan lalu), minimal 2 barang berstok <= 5. Admin dibuat lewat `seed_admin.php`, bukan SQL.

## Struktur folder (`htdocs/uas_inventory/`)
```
index.php login.php logout.php dashboard.php seed_admin.php
config/koneksi.php   (mysqli, utf8mb4, mode exception, STOK_MIN)
inc/init.php         (session_start, koneksi, e(), wajib_login(), hitung stok)
inc/header.php inc/footer.php
kategori/ supplier/ barang/ transaksi/   (index.php, form.php [tambah+edit], hapus.php [POST])
assets/style.css assets/app.js assets/vendor/
database/uas_inventory.sql
README.md
```

## Halaman
1. **Login:** pesan error generik, tombol lihat password.
2. **Dashboard:** kartu jumlah barang/kategori/supplier; total masuk dan keluar bulan ini; tabel stok <= STOK_MIN; 5 transaksi terakhir.
3. **Kategori / Supplier:** CRUD; hapus yang masih dipakai ditolak dengan pesan.
4. **Barang:** daftar JOIN + kolom stok terhitung (badge merah kalau menipis); pencarian kode/nama; CRUD; hapus barang bertransaksi ditolak.
5. **Transaksi Stok:** daftar dengan badge masuk/keluar; form dengan dropdown barang + stok saat ini; JS peringatan jumlah keluar > stok (server tetap menolak).
6. **Logout.**

## Langkah

### Fase A — Persiapan sebelum ujian (sekitar 12 jam, disebar)
| # | Langkah | Menit | Selesai kalau |
|---|---|---|---|
| T0 | Pasang ulang XAMPP 8.x, start Apache+MySQL (cek port 80/3306), buka phpMyAdmin, unduh Bootstrap 5 ke `assets/vendor` | 30 | phpMyAdmin terbuka; MySQL tetap running > 5 menit |
| T1 | Tulis `database/uas_inventory.sql` (DB, 5 tabel, FK, UNIQUE, CHECK, seed), import | 45 | Relation view tampil 3 FK; INSERT jumlah 0 ditolak; query stok masuk akal |
| T2 | `config/koneksi.php`, `inc/init.php`, header/footer (navbar collapse, flash message; CDN + cadangan lokal) | 45 | Halaman uji tampil tanpa error; navbar jadi hamburger < 768px |
| T3 | `seed_admin.php` (menolak jalan kalau user ada), `login.php`, `logout.php`, `index.php` | 45 | Seed 2x hanya buat 1 user; login salah → pesan generik; tanpa session → dialihkan ke login |
| T4 | CRUD Kategori = pola baku semua modul | 60 | Tambah/edit/hapus OK; duplikat ditolak; hapus kategori terpakai → pesan, bukan fatal error |
| T5 | CRUD Supplier (salin pola T4; telepon angka, email filter_var) | 30 | Format salah ditolak server |
| T6 | CRUD Barang + pencarian `?q=` (LIKE prepared, `%` di PHP) | 90 | Barang baru stok 0; pencarian benar; `' OR 1=1 --` aman; hapus barang bertransaksi ditolak |
| T7 | CRUD Transaksi Stok dengan aturan stok >= 0 | 120 | Self-check a–f lulus (lihat bawah) |
| T8 | Dashboard | 60 | Angka sama dengan query manual; barang menipis muncul di tabel |
| T9 | `app.js` + `style.css`: needs-validation, pattern, confirm() hapus, lihat password, peringatan stok; cek 375px dan desktop | 60 | Form kosong ditolak browser; tidak ada scroll horizontal di 375px |
| T10 | Audit keamanan (checklist di bawah; grep `$_GET`/`$_POST` dan `echo`); hindari fitur khusus PHP 8 bila ingin portabel | 45 | Semua butir tercentang; `<script>` tampil sebagai teks |
| T11 | Draf README + tabel uji (>= 15 kasus; kolom input, harapan, hasil) | 45 | Dua berkas ada |
| T12 | Gladi bersih: ekstrak ZIP ke folder baru, import ke DB baru, ikuti README. **Nichola** menjelaskan login, prepared statement, hitung stok, aturan stok >= 0 tanpa catatan | 60 | Instalasi dari nol < 10 menit; Nichola bisa jawab "kenapa stok bukan kolom" dan "di mana password di-hash" |
| T13 | Backup paket final ke flashdisk + cloud/repo privat | 10 | Bisa diunduh dari perangkat lain |

**Self-check T7 (wajib, masuk tabel uji):**
- a) stok 3, keluar 5 → ditolak
- b) stok 3, keluar 3 → diterima, stok 0
- c) hapus transaksi masuk 10 saat stok 8 → ditolak
- d) edit keluar 2 → 4 saat stok 1 → ditolak
- e) hapus transaksi keluar → selalu diterima
- f) stok di daftar barang = hitung manual

### Fase B — Sesi ujian 180 menit (laptop sendiri)
| # | Langkah | Menit |
|---|---|---|
| S1 | Start XAMPP, pastikan app jalan, smoke test login + dashboard | 10 |
| S2 | Poles UI: teks, label, data seed realistis | 20 |
| S3 | Jalankan seluruh tabel uji, perbaiki yang gagal, isi kolom hasil | 40 |
| S4 | Screenshot mentah: login, dashboard, tambah/edit/hapus (dialog + pesan sukses), validasi gagal, stok ditolak, pencarian, mobile, tabel uji | 20 |
| S5 | Export `.sql` (struktur + data), finalkan README, ZIP; uji ekstrak + import ke DB baru; kumpulkan | 25 |
| S6 | Cadangan | 65 |

Kalau terlambat: potong S2 dulu, jangan S3 atau S5.

### Fase C — Sesudah ujian
| # | Langkah | Menit |
|---|---|---|
| C1 | Susun PDF: cover (nama, NIM), screenshot login/dashboard/CRUD, tabel hasil uji | 45 |
| C2 | Video 3–5 menit, narasi Nichola: login, dashboard, CRUD barang, transaksi masuk/keluar (termasuk yang ditolak), pencarian, validasi, mobile, logout; tutup 30 detik tunjukkan prepared statement, password_hash/verify, `e()` di kode | 45 |

## Pemetaan rubrik
| Rubrik | Langkah |
|---|---|
| UI/UX & Bootstrap 15% | T2, T8, T9, S2 |
| HTML/CSS/JS 10% | T9 |
| Back End PHP 20% | T2–T8, T10 |
| Desain DB 15% | T1, T6 |
| CRUD 20% | T4–T7, S3 |
| Validasi & Keamanan 10% | T3, T7, T9, T10 |
| Demo & Penguasaan 10% | T11, T12, C2 |

## Checklist keamanan
- [ ] Semua query dengan input user/session pakai prepared statement + bind_param.
- [ ] password_hash(PASSWORD_DEFAULT) + password_verify; tidak ada password plain di DB, .sql, README.
- [ ] session_regenerate_id(true) setelah login; logout = session_unset + session_destroy.
- [ ] wajib_login() di semua halaman kecuali login.php dan seed_admin.php (termasuk form.php, hapus.php).
- [ ] Semua output lewat e() (htmlspecialchars, ENT_QUOTES, UTF-8), termasuk value input dan kotak pencarian.
- [ ] Hapus hanya POST; id di-cast ke int.
- [ ] Validasi server jalan walau JS mati: wajib isi, format, whitelist ENUM, angka > 0, aturan stok.
- [ ] Error mysqli tidak tampil mentah; 1062 dan 1451 jadi pesan ramah; pesan login generik.
- [ ] seed_admin.php menolak jalan kalau user sudah ada.

## Checklist pengumpulan
Nama file: `UAS_PemrogramanWeb_5025251231_Nichola_Matthew_Hutabarat` + `.zip` / `.sql` / `.pdf`
- [ ] ZIP (source + README.md + database/) — saat ujian
- [ ] .sql — saat ujian
- [ ] PDF (screenshot login, dashboard, CRUD, hasil uji) — sesudah ujian
- [ ] Video 3–5 menit — sesudah ujian
- [ ] README (instalasi + penggunaan + akun demo)

## Kriteria selesai
- [ ] Tanpa login, semua halaman dialihkan ke login; login/logout berfungsi.
- [ ] Dashboard menampilkan angka dari DB, termasuk stok menipis.
- [ ] CRUD berhasil untuk Kategori, Supplier, Barang, Transaksi.
- [ ] Barang keluar > stok ditolak; stok tidak pernah negatif.
- [ ] Pencarian benar dan tahan SQLi.
- [ ] Form salah ditolak di browser dan server; `<script>` tampil sebagai teks.
- [ ] Rapi di 375px dan desktop.
- [ ] Semua berkas pengumpulan lengkap dan bernama sesuai format.

## Risiko
- XAMPP belum terpasang, MySQL pernah crash → T0 paling awal.
- Logika stok T7 paling rawan bug → satu fungsi hitung dipakai di tiga tempat + self-check a–f.
- Stok dihitung SUM setiap baca → cukup untuk data UAS (`shortcut: tabel ringkasan kalau data besar`).
- Penguji mungkin mengira stok harus kolom → jawab: diturunkan dari transaksi supaya selalu konsisten.
- Demo 10% atas nama Nichola → T12 dan C2 dikerjakan Nichola sendiri.
