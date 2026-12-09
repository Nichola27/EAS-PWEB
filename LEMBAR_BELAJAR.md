# Lembar Belajar — Penjelasan Kode untuk Demo (Nichola)

Semua `file:baris` di bawah sudah dicocokkan dengan isi file saat lembar ini ditulis. Kalau kode berubah, cek ulang nomor barisnya sebelum demo. Semua path relatif terhadap folder `uas_inventory/`.

---

## a) Alur login langkah demi langkah

1. Semua halaman memanggil `require inc/init.php`. Di sana sesi dimulai dengan cookie `httponly` dan `samesite=Lax`: `inc/init.php:18-19`. Lalu koneksi DB dimuat: `init.php:20`.
2. Halaman terlindungi memanggil `wajib_login()` di baris awal (mis. `dashboard.php:3`, `barang/index.php:3`, `transaksi/form.php:4`). Fungsinya: `inc/init.php:37-42`. Kalau `$_SESSION['user_id']` kosong, `redirect('login.php')`. `login.php` dan `seed_admin.php` sengaja tidak memanggilnya.
3. `login.php:4-6`: kalau sudah login, langsung ke dashboard.
4. `login.php:10-12`: hanya jika metode POST, ambil `username` (di-`trim`) dan `password` dari `$_POST`.
5. **Prepared statement**: `login.php:15-18`. SQL berisi placeholder `?` (`WHERE username = ?`), nilai dikirim lewat `bind_param('s', $username)`. Input tidak pernah disambung ke string SQL, jadi `' OR 1=1 --` hanya dianggap teks username.
6. **password_verify**: `login.php:22`, `$user && password_verify($password, $user['password'])`. Hash di DB dibandingkan dengan password yang diketik. Password asli tidak pernah dibandingkan langsung.
7. **session_regenerate_id(true)**: `login.php:23`. ID sesi diganti setelah login berhasil supaya serangan session fixation (penyerang menanam ID sesi lebih dulu) tidak berguna. Terbukti saat gladi: respons login mengirim dua `Set-Cookie PHPSESSID` berbeda.
8. `login.php:24-26`: simpan `user_id` dan `user_nama` di `$_SESSION`, redirect ke dashboard.
9. Gagal apa pun (username tidak ada, password salah, error DB) berujung ke pesan yang sama: `login.php:28-29` "Username atau password salah." Tujuannya agar penyerang tidak bisa menebak username mana yang ada. Error DB hanya dicatat ke `error_log` (`login.php:19-21`), tidak ditampilkan.
10. Logout: `logout.php:3-5`, `session_unset()`, `session_destroy()`, redirect ke login. Setelah itu halaman terlindungi memantul ke login lagi (sudah dites).

## b) Di mana password di-hash

- **`seed_admin.php:24`**: `$hash = password_hash($password, PASSWORD_DEFAULT);` (saat ini bcrypt, hasil di DB berawalan `$2y$10$`, panjang 60 karakter; terverifikasi saat gladi).
- Yang disimpan ke DB adalah `$hash`, bukan password: `seed_admin.php:26-28` (INSERT prepared). Kolomnya `VARCHAR(255)`: `database/uas_inventory.sql:18`.
- Password asli tidak ada di kode maupun file SQL. Karena itu README bilang "hanya hash-nya yang ada di database".
- Verifikasi saat login memakai `password_verify` (`login.php:22`). Hash itu satu arah dan sudah memuat salt, jadi dua user dengan password sama punya hash berbeda.
- Validasi password di seed: minimal 6 karakter, `seed_admin.php:21`.
- Seed hanya boleh sekali: cek `COUNT(*) FROM users` di `seed_admin.php:5`, dan INSERT-nya `... WHERE NOT EXISTS (SELECT 1 FROM users)` (`seed_admin.php:26`) agar dua request bersamaan tetap hanya membuat satu user.

## c) Bagaimana stok dihitung, dan kenapa stok bukan kolom

- Fungsi `hitung_stok($db, $barang_id, $kecuali_id = 0)`: `inc/init.php:51-63`. Query inti di baris 54-55:
  `SELECT COALESCE(SUM(CASE jenis WHEN 'masuk' THEN jumlah ELSE -jumlah END), 0) FROM transaksi_stok WHERE barang_id = ? AND id <> ?`
  Masuk dijumlahkan positif, keluar negatif. `COALESCE(..., 0)` supaya barang tanpa transaksi bernilai 0, bukan NULL. `id <> ?` dipakai untuk mengabaikan satu transaksi saat edit/hapus.
- Pola SUM yang sama dipakai di daftar barang (`barang/index.php:14-15`, `LEFT JOIN` subquery lalu `COALESCE(t.stok, 0)` di baris 10), dashboard (`dashboard.php:22-23`), dan dropdown transaksi (`transaksi/form.php:27`).
- Tabel `barang` memang tidak punya kolom stok: komentar `database/uas_inventory.sql:37`.
- **Kenapa bukan kolom**: kalau stok disimpan sebagai angka, ia bisa tidak sama dengan riwayat transaksi (lupa update, edit/hapus transaksi, dua request bersamaan, error di tengah). Dengan SUM, riwayat transaksi adalah satu-satunya sumber kebenaran, jadi stok pasti konsisten dengan transaksi. Harga yang dibayar: query sedikit lebih berat; untuk skala tugas ini tidak masalah. Kalau data besar, baru ditambah kolom cache dengan trigger.

## d) Aturan stok >= 0

- Satu aturan: `stok_valid($db, $barang_id, $efek, $kecuali_id = 0)` di `inc/init.php:81-84`. Isinya: `hitung_stok(tanpa transaksi ini) + efek >= 0`. `$efek` = `+jumlah` (masuk), `-jumlah` (keluar), `0` (hapus).
- **Kunci**: `kunci_barang($db, $barang_id)` di `inc/init.php:68-77`. Memulai transaksi DB (`begin_transaction`, baris 70) lalu `SELECT id FROM barang WHERE id = ? FOR UPDATE` (baris 71). `FOR UPDATE` mengunci baris barang itu sampai `commit`/`rollback`, sehingga dua request bersamaan untuk barang yang sama berjalan bergantian. Tanpa itu, keduanya bisa membaca stok 3, sama-sama keluar 3, dan stok jadi -3.
- **Tiga tempat pemakaian** (semuanya: kunci dulu, baru cek, baru tulis, lalu commit atau rollback):
  1. **Tambah transaksi**: `transaksi/form.php:66` (`kunci_barang`), `:69` (`stok_valid` dengan `$id = 0`, efek `+jumlah` atau `-jumlah`), insert di `:80-84`.
  2. **Edit transaksi**: kode yang sama di `transaksi/form.php:66-69`, tapi `$id > 0` sehingga `hitung_stok` mengabaikan transaksi yang sedang diedit, lalu efek barunya ditambahkan; UPDATE di `:77-78`.
  3. **Hapus transaksi**: `transaksi/hapus.php:22` (`kunci_barang`), `:24` (`stok_valid(..., 0, $id)`, efek 0 karena transaksi dibuang). Kalau gagal: `rollback` + pesan "tidak bisa dihapus karena stok barang akan menjadi negatif" (`:25-26`).
- Pesan error: keluar melebihi stok "Stok tidak cukup: stok tersedia X, permintaan keluar Y." (`transaksi/form.php:72-73`); selain itu "Perubahan ditolak: stok barang akan menjadi negatif." (`:74`).
- Jumlah dibatasi 1..2147483647 oleh `filter_var` (`transaksi/form.php:50`), dan DB punya `CHECK (jumlah > 0)` (`database/uas_inventory.sql:58`) sebagai lapis terakhir.
- Peringatan di JS (`transaksi/form.php:148-163`) hanya bantuan tampilan. Yang menentukan tetap server.

## e) Kenapa edit transaksi mengunci barang dan jenis

- Di mode edit, barang dan jenis diambil dari DB, bukan dari POST: `transaksi/form.php:10-24` (`$terkunci`, `array_intersect_key`), dan POST hanya boleh menimpa barang/jenis kalau `$id === 0` (`:34-37`). Di HTML tampil sebagai input `readonly` (`:102-110`) tanpa `name`, jadi tidak ikut terkirim. Kalau penguji mengubahnya lewat DevTools, server tetap memakai nilai dari DB.
- Alasan: kalau barang atau jenis boleh diganti, satu edit bisa mengubah stok dua barang sekaligus (barang lama berkurang, barang baru bertambah) atau membalik efek (masuk menjadi keluar). Itu butuh validasi dan penguncian dua barang. Dengan mengunci keduanya, edit hanya mengubah jumlah pada barang yang sama, sehingga satu `stok_valid` dan satu kunci cukup. Kalau salah input barang/jenis: hapus lalu catat ulang. Itu juga lebih jujur sebagai jejak audit.
- UPDATE hanya menyentuh `jumlah, tanggal, keterangan`: `transaksi/form.php:77`.

## f) Pencarian aman dari SQL injection

- `barang/index.php:5` ambil `?q=` lalu `trim`.
- Baris 7: `$like = '%' . addcslashes($q, '\\%_') . '%';`. `%` dan `_` dari user di-escape supaya dicari sebagai karakter biasa, dan wildcard `%` ditambahkan oleh PHP di kiri dan kanan.
- Baris 9-19: query prepared dengan `WHERE b.kode LIKE ? OR b.nama LIKE ?`, `bind_param('ss', $like, $like)`. Teks user hanya jadi nilai, bukan bagian dari perintah SQL, jadi `' OR 1=1 --` dicari sebagai teks dan hasilnya kosong.
- Hasil uji gladi: `pul` menemukan 1 barang; `zzzz`, `' OR 1=1 -- `, `%`, `_` semuanya "Tidak ada barang yang cocok." tanpa error.
- Nilai `q` yang ditampilkan lagi di kotak cari dilewatkan `e()` (`barang/index.php:32`).

## g) Output aman dari XSS: e()

- `inc/init.php:26-29`: `htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8')`. Mengubah `< > & " '` menjadi entitas, sehingga `<script>` tampil sebagai teks. `ENT_QUOTES` penting supaya aman juga di dalam atribut `value="..."`.
- Aturan: setiap data dari DB atau user yang di-`echo` dibungkus `e()`; angka dicast `(int)`. Contoh: `barang/index.php:45-52`, `transaksi/index.php:24-28`, flash di `inc/header.php:44-45`, nama user di `header.php:36`.
- Satu pengecualian yang disengaja: data ke dalam blok `<script>` memakai `json_encode` (`transaksi/form.php:153`).
- Hasil uji gladi: nama barang `<script>alert(1)</script>` dan keterangan transaksi `<script>alert(2)</script>` keluar sebagai `&lt;script&gt;...` di daftar barang, daftar transaksi, dan dropdown form transaksi. Tidak ada tag script mentah.

## h) Kenapa hapus lewat POST

- Setiap `hapus.php` menolak selain POST dengan status 405: `barang/hapus.php:5-9` (sama di kategori, supplier, transaksi). Dites: `GET kategori/hapus.php` hasilnya 405.
- Tombol Hapus adalah `<form method="post" action="hapus.php">` dengan `<input type="hidden" name="id">` (`barang/index.php:55-58`), plus konfirmasi JS `confirm()` (`assets/app.js:12-16`).
- Alasan: GET harus aman dan tidak mengubah data. Link hapus via GET bisa terpicu oleh crawler, prefetch browser, atau tag `<img src=".../hapus.php?id=1">` di halaman lain. POST dengan konfirmasi menghindari itu.
- `hapus.php` tetap memanggil `wajib_login()` (baris 3), jadi tanpa login tidak bisa menghapus.

## i) Skema DB dan relasi (5 kalimat)

1. Ada lima tabel: `users`, `kategori`, `supplier`, `barang`, `transaksi_stok` (`database/uas_inventory.sql:15-60`).
2. `barang` punya dua foreign key: `kategori_id` ke `kategori` dan `supplier_id` ke `supplier` (baris 46-47), jadi kategori 1-N barang dan supplier 1-N barang.
3. `transaksi_stok` punya `barang_id` ke `barang` (baris 59), jadi barang 1-N transaksi; kolom `jenis` bertipe `ENUM('masuk','keluar')` dan `jumlah` dijaga `CHECK (jumlah > 0)`.
4. Semua FK memakai `ON DELETE RESTRICT`, sehingga kategori/supplier yang dipakai barang dan barang yang punya transaksi tidak bisa terhapus; aplikasi menangkap error 1451 dan menampilkan pesan (`kategori/hapus.php:22-23`, `barang/hapus.php:22-23`).
5. Tidak ada kolom stok (dihitung dari transaksi), dan `users` terpisah tanpa relasi, dengan `username` UNIQUE serta `password` untuk hash.

---

## j) 12 pertanyaan penguji dan jawabannya

1. **Kenapa pakai prepared statement?**
   SQL dan data dikirim terpisah, jadi input user tidak bisa mengubah struktur query (SQL injection). Contoh di `login.php:15-17` dan pencarian `barang/index.php:9-19`.

2. **Apa itu `password_hash`, dan kenapa tidak MD5?**
   `password_hash` membuat hash satu arah dengan salt acak dan algoritma lambat (bcrypt), dicek dengan `password_verify`. MD5 cepat dan tanpa salt, mudah ditebak dengan tabel/brute force. Lihat `seed_admin.php:24` dan `login.php:22`.

3. **Kenapa stok bukan kolom?**
   Supaya stok selalu sama dengan riwayat transaksi: tidak ada angka kedua yang bisa tidak sinkron. Stok dihitung `SUM(masuk) - SUM(keluar)` di `inc/init.php:51-63`.

4. **Bagaimana mencegah stok negatif, termasuk kalau dua orang input bersamaan?**
   Fungsi `stok_valid` (`init.php:81`) dipanggil pada tambah, edit, dan hapus transaksi. Barang dikunci dengan `SELECT ... FOR UPDATE` di dalam transaksi DB (`init.php:68-77`) agar dua request tidak saling menyalip.

5. **Kenapa `ON DELETE RESTRICT`?**
   Agar data induk yang masih dipakai tidak terhapus diam-diam (kategori yang punya barang, barang yang punya transaksi). `CASCADE` akan ikut menghapus riwayat stok, itu berbahaya. Lihat `uas_inventory.sql:46-47,59`.

6. **Bagaimana validasi dilakukan di browser dan di server?**
   Browser: atribut HTML (`required`, `pattern`, `min`) dan `assets/app.js:18-57` (Bootstrap `needs-validation`) untuk pesan cepat. Server: PHP memeriksa ulang semua input (mis. `transaksi/form.php:50-60`). Validasi browser hanya kenyamanan, mudah dilewati, jadi server yang menentukan.

7. **Kenapa tidak ada CSRF token?**
   Jujur: itu di luar scope tugas ini. Mitigasi yang ada: cookie sesi `SameSite=Lax` (`init.php:18`) yang tidak ikut terkirim pada POST lintas situs, dan semua aksi hapus lewat POST. Kalau dikembangkan, saya tambah token acak per sesi di setiap form dan memeriksanya di server.

8. **Apa bedanya `htmlspecialchars` dan prepared statement?**
   Prepared statement melindungi saat data masuk ke database (SQL injection). `htmlspecialchars` (lewat `e()`) melindungi saat data ditampilkan di HTML (XSS). Keduanya dibutuhkan karena ancamannya berbeda.

9. **Kenapa pesan login salah selalu sama?**
   Supaya penyerang tidak tahu apakah username-nya ada (user enumeration). Satu pesan untuk username salah, password salah, maupun error server: `login.php:28-29`.

10. **Apa fungsi `session_regenerate_id(true)`?**
    Mengganti ID sesi saat login berhasil dan menghapus yang lama. Mencegah session fixation: ID sesi yang sudah diketahui penyerang sebelum login jadi tidak berlaku (`login.php:23`).

11. **Kenapa edit transaksi tidak boleh mengganti barang dan jenis?**
    Karena itu akan mengubah stok dua barang atau membalik efek transaksi, sehingga validasi dan penguncian jadi rumit dan rawan. Edit dibatasi ke jumlah, tanggal, keterangan; kalau salah barang, hapus dan catat ulang (`transaksi/form.php:34-37,77`).

12. **Kenapa seed_admin.php tidak ada login, apa tidak berbahaya?**
    Karena belum ada user untuk login. Halaman menolak jalan jika sudah ada satu user (`seed_admin.php:5,10`), dan INSERT-nya `WHERE NOT EXISTS` (`:26`). Aman dibiarkan, atau dihapus setelah admin dibuat (seperti saran di README). Sebelum admin dibuat, siapa pun yang membuka halaman itu bisa membuat admin, jadi buat segera setelah import.

### Cadangan jika ditanya lebih jauh
- **Kenapa `utf8mb4`?** Mendukung semua karakter Unicode (termasuk emoji). Diset di `config/koneksi.php:14` dan di tabel.
- **Kenapa mode strict di koneksi?** XAMPP default tidak strict, nilai salah diam-diam diubah. `config/koneksi.php:15-16` memaksa strict per koneksi.
- **Error DB ditampilkan ke user?** Tidak. Dicatat dengan `error_log`, user melihat pesan umum (mis. `koneksi.php:17-20`).
- **Kenapa stok menipis `<= 5`?** Konstanta `STOK_MIN` di `config/koneksi.php:9`, dipakai dashboard (`dashboard.php:24`) dan warna badge di daftar barang (`barang/index.php:51`).
- **Pengerasan di `inc/init.php:3-16`** (ZIP final): `display_errors` dimatikan (error ke log, bukan ke browser), header `X-Frame-Options: DENY` dan `X-Content-Type-Options: nosniff`, `X-Powered-By` dihapus, dan input array (`q[]=x`, `username[]=x`) ditolak 400 "Permintaan tidak valid." Folder `config/`, `inc/`, `database/` diblokir lewat `.htaccess` (`Require all denied`), jadi tidak bisa dibuka dari browser.
