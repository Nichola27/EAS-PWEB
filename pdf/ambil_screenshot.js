// Ambil 10 screenshot untuk PDF (langkah S4) memakai Microsoft Edge + playwright-core.
// Pakai (dari folder pdf/):  node ambil_screenshot.js [--headless] [--no-pause] [--user admin] [--pass admin123] [--base http://localhost/uas_inventory]
// Hasil: screenshots/01_login.png ... 10_mobile.png (nama sesuai screenshots/DAFTAR.md). Lalu: node build_pdf.js
// Skrip membuat data sendiri (kode SS-001, SS-002), dan menghapusnya lagi di akhir. Data lain tidak disentuh.
// 05_hapus_konfirmasi (dialog bawaan browser) tidak bisa ditangkap otomatis: skrip berhenti dan meminta kamu menekan
// Win+Shift+S lalu menyimpan manual (kecuali --headless atau --no-pause; kalau dilewati, file itu akan kosong di PDF).
const path = require('path');
const readline = require('readline');
const { chromium } = require('playwright-core');

const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > -1 && process.argv[i + 1] ? process.argv[i + 1] : d; };
const flag = (n) => process.argv.includes('--' + n);
const BASE = arg('base', 'http://localhost/uas_inventory').replace(/\/$/, '');
const USER = arg('user', 'admin');
const PASS = arg('pass', 'admin123');
const HEADLESS = flag('headless');
const MANUAL = !HEADLESS && !flag('no-pause');
const OUT = path.join(__dirname, 'screenshots');
const EDGE = ['C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', 'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe']
  .find((p) => require('fs').existsSync(p));
const KODE1 = 'SS-001', NAMA1 = 'Barang Contoh SS-001';
const KODE2 = 'SS-002', NAMA2 = 'Barang Uji SS-002';
const hariIni = new Date().toISOString().slice(0, 10);
const hasil = [];
let manualDialog = false;

const tunggu = () => new Promise((r) => { const rl = readline.createInterface({ input: process.stdin, output: process.stdout }); rl.question('', () => { rl.close(); r(); }); });
const catat = (nama, ok, ket = '') => { hasil.push([nama, ok, ket]); console.log((ok ? 'OK    ' : 'GAGAL ') + nama + (ket ? '  ' + ket : '')); };
const foto = async (p, nama, opt = {}) => { await p.screenshot({ path: path.join(OUT, nama + '.png'), ...opt }); if (!hasil.some((h) => h[0] === nama)) catat(nama, true); };

async function login(p) {
  await p.goto(BASE + '/login.php');
  await p.fill('#username', USER);
  await p.fill('#password', PASS);
  await p.click('button.btn-primary');
  await p.waitForURL('**/dashboard.php', { timeout: 5000 });
}

async function tambahBarang(p, kode, nama) {
  await p.goto(BASE + '/barang/form.php');
  await p.fill('#kode', kode); await p.fill('#nama', nama); await p.fill('#satuan', 'pcs');
  await p.selectOption('#kategori_id', { index: 1 }); await p.selectOption('#supplier_id', { index: 1 });
  await p.click('button.btn-primary');
  await p.waitForURL('**/barang/', { timeout: 5000 });
}

async function transaksi(p, kode, jenis, jumlah) {
  await p.goto(BASE + '/transaksi/form.php');
  const val = await p.$$eval('#barang_id option', (o, k) => (o.find((x) => x.textContent.trim().startsWith(k + ' ')) || {}).value, kode);
  if (!val) throw new Error('barang ' + kode + ' tidak ada di dropdown transaksi');
  await p.selectOption('#barang_id', val); await p.selectOption('#jenis', jenis);
  await p.fill('#jumlah', String(jumlah)); await p.fill('#tanggal', hariIni); await p.fill('#keterangan', 'Contoh untuk screenshot');
  await p.click('button.btn-primary');
}

// Hapus semua baris yang mengandung teks pada halaman daftar (tombol Hapus, dialog diterima otomatis).
async function hapusBaris(p, url, teks) {
  for (let i = 0; i < 10; i++) {
    await p.goto(BASE + url);
    const baris = p.locator('tbody tr', { hasText: teks }).first();
    if (!(await baris.count())) return;
    await Promise.all([p.waitForNavigation(), baris.locator('button', { hasText: 'Hapus' }).click()]);
  }
}
async function bersihkan(p) {
  await hapusBaris(p, '/transaksi/', 'SS-00'); // transaksi dulu, baru barang (FK RESTRICT)
  await hapusBaris(p, '/barang/', 'SS-00');
}

(async () => {
  if (!EDGE) { console.error('Microsoft Edge tidak ditemukan.'); process.exit(1); }
  const br = await chromium.launch({ executablePath: EDGE, headless: HEADLESS });
  const ctx = await br.newContext({ viewport: { width: 1280, height: 800 } });
  const p = await ctx.newPage();
  p.on('dialog', async (d) => {
    if (manualDialog) {
      manualDialog = false;
      console.log('\n>>> Dialog "' + d.message() + '" sedang tampil di Edge.\n>>> Tekan Win+Shift+S, tangkap dialognya, simpan sebagai\n>>> ' + path.join(OUT, '05_hapus_konfirmasi.png') + '\n>>> lalu kembali ke sini dan tekan Enter.');
      await tunggu();
    }
    await d.accept();
  });

  try {
    try { await p.goto(BASE + '/login.php', { timeout: 5000 }); } catch (e) { throw new Error('Aplikasi tidak bisa dibuka di ' + BASE + '. Pastikan Apache dan MySQL jalan.'); }
    await foto(p, '01_login');

    await login(p).catch(() => { throw new Error('Login gagal dengan user "' + USER + '". Pakai --user dan --pass bila berbeda.'); });
    await p.waitForLoadState('networkidle');
    await foto(p, '02_dashboard', { fullPage: true });

    await bersihkan(p); // sisa dari percobaan yang terhenti

    // 03 tambah, 04 ubah, 05/06 hapus (barang SS-001, belum punya transaksi sehingga boleh dihapus)
    await tambahBarang(p, KODE1, NAMA1);
    await p.waitForSelector('.alert-success');
    catat('03_tambah', await p.locator('tbody tr', { hasText: KODE1 }).count() > 0, 'barang baru ada di daftar');
    await foto(p, '03_tambah');

    await p.locator('tbody tr', { hasText: KODE1 }).first().locator('a', { hasText: 'Edit' }).click();
    await p.fill('#nama', NAMA1 + ' (diubah)');
    await p.click('button.btn-primary');
    await p.waitForURL('**/barang/'); await p.waitForSelector('.alert-success');
    catat('04_edit', await p.locator('tbody tr', { hasText: '(diubah)' }).count() > 0, 'nama berubah di daftar');
    await foto(p, '04_edit');

    manualDialog = MANUAL;
    await p.locator('tbody tr', { hasText: KODE1 }).first().locator('button', { hasText: 'Hapus' }).click();
    await p.waitForURL('**/barang/'); await p.waitForSelector('.alert-success');
    manualDialog = false;
    catat('06_hapus_hasil', await p.locator('tbody tr', { hasText: KODE1 }).count() === 0, 'barang sudah hilang dari daftar');
    await foto(p, '06_hapus_hasil');
    console.log(MANUAL ? 'INFO  05_hapus_konfirmasi  diambil manual oleh kamu' : 'INFO  05_hapus_konfirmasi  dilewati (dialog bawaan browser tidak bisa ditangkap otomatis); ambil manual dengan Win+Shift+S bila perlu');

    // 07 validasi form di browser (kode salah format, lainnya kosong)
    await p.goto(BASE + '/barang/form.php');
    await p.fill('#kode', 'A B;--');
    await p.click('button.btn-primary');
    await p.waitForSelector('form.was-validated');
    await foto(p, '07_validasi_gagal');

    // 08 stok ditolak: SS-002 masuk 3, lalu keluar 5
    await tambahBarang(p, KODE2, NAMA2);
    await transaksi(p, KODE2, 'masuk', 3);
    await p.waitForURL('**/transaksi/', { timeout: 5000 });
    await transaksi(p, KODE2, 'keluar', 5);
    await p.waitForSelector('.alert-danger', { timeout: 5000 });
    catat('08_stok_ditolak', /stok/i.test(await p.locator('.alert-danger').first().innerText()), await p.locator('.alert-danger').first().innerText());
    await foto(p, '08_stok_ditolak');

    // 09 pencarian: cari 3 huruf pertama nama barang pertama (bukan data skrip)
    await p.goto(BASE + '/barang/');
    const namaPertama = await p.$$eval('tbody tr', (rs) => { const r = rs.find((x) => !x.innerText.includes('SS-00')); return r ? r.children[1].innerText : ''; });
    const kata = (namaPertama.slice(0, 3) || 'a').toLowerCase();
    await p.goto(BASE + '/barang/?q=' + encodeURIComponent(kata));
    catat('09_pencarian', await p.locator('tbody tr').count() > 0, 'kata kunci "' + kata + '"');
    await foto(p, '09_pencarian');

    // 10 mobile
    await p.setViewportSize({ width: 375, height: 812 });
    await p.goto(BASE + '/barang/');
    await foto(p, '10_mobile');
    await p.setViewportSize({ width: 1280, height: 800 });
  } catch (e) {
    catat('ERROR', false, e.message);
  } finally {
    try { await bersihkan(p); console.log('Data contoh SS-00x sudah dibersihkan.'); } catch (e) { console.log('Pembersihan gagal, hapus manual barang SS-001/SS-002 dan transaksinya: ' + e.message); }
    await br.close();
  }
  const gagal = hasil.filter((h) => !h[1]);
  console.log('\nSelesai. Screenshot di ' + OUT + (gagal.length ? '  |  ' + gagal.length + ' langkah bermasalah (lihat GAGAL di atas)' : ''));
  console.log('Berikutnya: isi kolom Hasil/Status di ../TABEL_UJI.md, lalu: node build_pdf.js');
  process.exit(gagal.length ? 1 : 0);
})();
