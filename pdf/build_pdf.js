// Susun PDF pengumpulan dari screenshots/ + ../TABEL_UJI.md. Tanpa dependensi, butuh Node dan Microsoft Edge.
// Pakai: node build_pdf.js   (dari folder pdf/)  ->  UAS_PemrogramanWeb_5025251231_Nichola_Matthew_Hutabarat.pdf
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const NAMA = 'Nichola Matthew Hutabarat';
const NIM = '5025251231';
const OUT = `UAS_PemrogramanWeb_${NIM}_Nichola_Matthew_Hutabarat.pdf`;
const EDGES = [
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
];

// [nama file tanpa ekstensi, keterangan]; ekstensi boleh png/jpg/jpeg
const BAGIAN = [
  ['1. Halaman Login dan Dashboard', [
    ['01_login', 'Halaman login'],
    ['02_dashboard', 'Dashboard setelah login'],
  ]],
  ['2. Proses CRUD', [
    ['03_tambah', 'Tambah data: pesan sukses dan barang baru di daftar'],
    ['04_edit', 'Ubah data: pesan sukses dan hasil perubahan di daftar'],
    ['05_hapus_konfirmasi', 'Hapus data: dialog konfirmasi'],
    ['06_hapus_hasil', 'Hapus data: pesan sukses dan data sudah hilang'],
  ]],
  ['3. Hasil Pengujian Aplikasi', [
    ['07_validasi_gagal', 'Validasi form: input salah ditolak'],
    ['08_stok_ditolak', 'Barang keluar melebihi stok ditolak'],
    ['09_pencarian', 'Pencarian barang'],
    ['10_mobile', 'Tampilan responsif (lebar 375px)'],
  ]],
];

const dir = __dirname;
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const inline = (s) => esc(s).replace(/`([^`]*)`/g, '<code>$1</code>').replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>');
const warn = [];

function gambar(stem, ket) {
  for (const ext of ['png', 'jpg', 'jpeg']) {
    const f = path.join(dir, 'screenshots', `${stem}.${ext}`);
    if (fs.existsSync(f)) {
      const mime = ext === 'png' ? 'image/png' : 'image/jpeg';
      const b64 = fs.readFileSync(f).toString('base64');
      return `<figure><img src="data:${mime};base64,${b64}"><figcaption>${esc(ket)}</figcaption></figure>`;
    }
  }
  warn.push(`screenshot belum ada: screenshots/${stem}.png`);
  return `<figure class="kosong"><div>BELUM ADA: ${esc(stem)}.png</div><figcaption>${esc(ket)}</figcaption></figure>`;
}

function tabelUji() {
  const f = path.join(dir, '..', 'TABEL_UJI.md');
  const baris = fs.readFileSync(f, 'utf8').split(/\r?\n/).filter((l) => l.startsWith('|'));
  const sel = (l) => l.replace(/^\||\|$/g, '').split(/(?<!\\)\|/).map((c) => c.trim());
  const [kepala, , ...isi] = baris;
  let kosong = 0;
  const rows = isi.map((l) => {
    const c = sel(l);
    if (!c[4] || !c[5]) kosong++;
    return '<tr>' + c.map((x) => `<td>${inline(x)}</td>`).join('') + '</tr>';
  });
  if (kosong) warn.push(`${kosong} baris TABEL_UJI.md belum punya Hasil/Status`);
  return `<table><thead><tr>${sel(kepala).map((x) => `<th>${esc(x)}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table>`;
}

const bagian = BAGIAN.map(([judul, slots], i) => {
  const isi = slots.map(([s, k]) => gambar(s, k)).join('');
  const tabel = i === BAGIAN.length - 1 ? `<h3>Tabel Hasil Pengujian</h3>${tabelUji()}` : '';
  return `<section class="bagian"><h2>${esc(judul)}</h2>${isi}${tabel}</section>`;
}).join('');

const html = `<!doctype html><html lang="id"><meta charset="utf-8"><title>${esc(OUT)}</title>
<style>
@page { size: A4; margin: 15mm; }
body { font: 11pt/1.4 Arial, sans-serif; color: #111; }
.cover { height: 250mm; display: flex; flex-direction: column; justify-content: center; text-align: center; page-break-after: always; }
.cover h1 { font-size: 26pt; margin: 0 0 8px; } .cover h2 { font-size: 16pt; font-weight: normal; margin: 0 0 40px; }
.cover p { margin: 4px 0; font-size: 13pt; }
.bagian { page-break-before: always; } .bagian:first-of-type { page-break-before: auto; }
h2 { border-bottom: 2px solid #0d6efd; padding-bottom: 4px; } h3 { margin-top: 18px; }
figure { margin: 12px 0; page-break-inside: avoid; text-align: center; }
img { max-width: 100%; max-height: 105mm; border: 1px solid #999; }
figcaption { font-size: 9pt; color: #444; margin-top: 4px; }
.kosong div { border: 2px dashed #c00; color: #c00; padding: 30px; font-weight: bold; }
table { border-collapse: collapse; width: 100%; font-size: 7.5pt; } th, td { border: 1px solid #888; padding: 3px 4px; vertical-align: top; }
th { background: #e9ecef; } tr { page-break-inside: avoid; } code { font-size: 7pt; background: #f1f1f1; }
</style>
<div class="cover"><h1>Ujian Praktik Pemrograman Web</h1><h2>Inventory Management</h2>
<p><b>${esc(NAMA)}</b></p><p>NIM ${esc(NIM)}</p><p>Mata kuliah: Pemrograman Web (Project Based)</p></div>
<section class="bagian"><h2>Ringkasan Aplikasi</h2>
<p>Aplikasi Inventory Management berbasis PHP native, MySQL, dan Bootstrap 5. Fitur: login dan logout, dashboard, CRUD kategori, supplier, barang, dan transaksi stok (masuk/keluar), pencarian barang, validasi form (JavaScript dan server), tampilan responsif, serta stok yang dihitung dari transaksi dan tidak boleh negatif. Keamanan: prepared statement, <code>password_hash</code>/<code>password_verify</code>, escape output, sesi dengan <code>session_regenerate_id</code>.</p></section>
${bagian}</html>`;

const htmlFile = path.join(dir, '_build.html');
fs.writeFileSync(htmlFile, html);
const edge = EDGES.find((p) => fs.existsSync(p));
if (!edge) { console.error('Microsoft Edge tidak ditemukan.'); process.exit(1); }
const out = path.join(dir, OUT);
execFileSync(edge, ['--headless=new', '--disable-gpu', '--no-pdf-header-footer', `--print-to-pdf=${out}`, 'file:///' + htmlFile.replace(/\\/g, '/')], { stdio: 'ignore' });
if (!process.env.KEEP_HTML) fs.unlinkSync(htmlFile);
console.log('PDF: ' + out);
if (warn.length) console.log('\nPERHATIAN:\n- ' + warn.join('\n- '));
