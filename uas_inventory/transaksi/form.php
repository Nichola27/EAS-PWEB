<?php
// Tambah (tanpa ?id) dan edit (?id=). Edit: barang dan jenis dikunci (diambil dari DB, bukan dari POST).
require __DIR__ . '/../inc/init.php';
wajib_login();

$id = (int)($_GET['id'] ?? 0);
$data = ['barang_id' => 0, 'jenis' => 'masuk', 'jumlah' => '', 'tanggal' => date('Y-m-d'), 'keterangan' => ''];
$barang = [];   // dropdown (tambah)
$terkunci = null; // barang + jenis yang dikunci (edit)
if ($id > 0) {
    $st = $db->prepare(
        'SELECT t.barang_id, t.jenis, t.jumlah, t.tanggal, t.keterangan, b.kode, b.nama, b.satuan
         FROM transaksi_stok t JOIN barang b ON b.id = t.barang_id WHERE t.id = ?'
    );
    $st->bind_param('i', $id);
    $st->execute();
    $terkunci = $st->get_result()->fetch_assoc();
    if (!$terkunci) {
        flash('Transaksi tidak ditemukan.', 'danger');
        redirect('transaksi/');
    }
    $data = array_intersect_key($terkunci, $data);
    $data['barang_id'] = (int)$data['barang_id'];
    $stok_tanpa = hitung_stok($db, $data['barang_id'], $id); // untuk peringatan JS
} else {
    $barang = $db->query(
        "SELECT b.id, b.kode, b.nama, b.satuan, COALESCE(SUM(CASE t.jenis WHEN 'masuk' THEN t.jumlah ELSE -t.jumlah END), 0) AS stok
         FROM barang b LEFT JOIN transaksi_stok t ON t.barang_id = b.id GROUP BY b.id ORDER BY b.kode"
    )->fetch_all(MYSQLI_ASSOC);
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($id === 0) {
        $data['barang_id'] = (int)($_POST['barang_id'] ?? 0);
        $data['jenis'] = (string)($_POST['jenis'] ?? '');
    }
    $data['jumlah'] = trim($_POST['jumlah'] ?? '');
    $data['tanggal'] = trim($_POST['tanggal'] ?? '');
    $data['keterangan'] = trim($_POST['keterangan'] ?? '');

    if ($id === 0) {
        if (!in_array($data['barang_id'], array_column($barang, 'id'))) {
            $err[] = 'Pilih barang yang valid.';
        }
        if (!in_array($data['jenis'], ['masuk', 'keluar'], true)) {
            $err[] = 'Jenis harus masuk atau keluar.';
        }
    }
    $jumlah = filter_var($data['jumlah'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($jumlah === false) {
        $err[] = 'Jumlah harus berupa bilangan bulat lebih dari 0.';
    }
    $t = explode('-', $data['tanggal']);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['tanggal']) || !checkdate((int)$t[1], (int)$t[2], (int)$t[0])) {
        $err[] = 'Tanggal tidak valid (format YYYY-MM-DD).';
    }
    if (mb_strlen($data['keterangan']) > 255) {
        $err[] = 'Keterangan maksimal 255 karakter.';
    }

    if (!$err) {
        $ket = $data['keterangan'] === '' ? null : $data['keterangan'];
        $efek = $data['jenis'] === 'masuk' ? $jumlah : -$jumlah;
        try {
            if (!kunci_barang($db, $data['barang_id'])) {
                $db->rollback();
                $err[] = 'Barang tidak ditemukan.';
            } elseif (!stok_valid($db, $data['barang_id'], $efek, $id)) {
                $stok = hitung_stok($db, $data['barang_id'], $id);
                $db->rollback();
                $err[] = $data['jenis'] === 'keluar'
                    ? 'Stok tidak cukup: stok tersedia ' . $stok . ', permintaan keluar ' . $jumlah . '.'
                    : 'Perubahan ditolak: stok barang akan menjadi negatif.';
            } else {
                if ($id > 0) {
                    $st = $db->prepare('UPDATE transaksi_stok SET jumlah = ?, tanggal = ?, keterangan = ? WHERE id = ?');
                    $st->bind_param('issi', $jumlah, $data['tanggal'], $ket, $id);
                } else {
                    $st = $db->prepare('INSERT INTO transaksi_stok (barang_id, jenis, jumlah, tanggal, keterangan) VALUES (?, ?, ?, ?, ?)');
                    $st->bind_param('isiss', $data['barang_id'], $data['jenis'], $jumlah, $data['tanggal'], $ket);
                }
                $st->execute();
                $db->commit();
                flash($id > 0 ? 'Transaksi diperbarui.' : 'Transaksi dicatat.');
                redirect('transaksi/');
            }
        } catch (mysqli_sql_exception $ex) {
            $db->rollback();
            error_log('transaksi simpan gagal: ' . $ex->getMessage());
            $err[] = 'Terjadi kesalahan saat menyimpan. Coba lagi.';
        }
    }
}

$judul = $id > 0 ? 'Edit Transaksi' : 'Tambah Transaksi';
require __DIR__ . '/../inc/header.php';
?>
<h1 class="h3 mb-3"><?= e($judul) ?></h1>
<?php foreach ($err as $m): ?><div class="alert alert-danger"><?= e($m) ?></div><?php endforeach; ?>
<form method="post" class="col-md-8 col-lg-6 needs-validation" novalidate>
    <?php if ($id > 0): ?>
        <div class="mb-3">
            <label class="form-label" for="barang_tetap">Barang</label>
            <input class="form-control" id="barang_tetap" readonly value="<?= e($terkunci['kode'] . ' - ' . $terkunci['nama']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="jenis_tetap">Jenis</label>
            <input class="form-control" id="jenis_tetap" readonly value="<?= e($terkunci['jenis']) ?>">
        </div>
    <?php else: ?>
        <div class="mb-3">
            <label class="form-label" for="barang_id">Barang</label>
            <select class="form-select" id="barang_id" name="barang_id" required>
                <option value="">-- Pilih barang --</option>
                <?php foreach ($barang as $b): ?>
                    <option value="<?= (int)$b['id'] ?>" data-stok="<?= (int)$b['stok'] ?>"<?= (int)$b['id'] === $data['barang_id'] ? ' selected' : '' ?>>
                        <?= e($b['kode'] . ' - ' . $b['nama'] . ' (stok: ' . (int)$b['stok'] . ' ' . $b['satuan'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="jenis">Jenis</label>
            <select class="form-select" id="jenis" name="jenis" required>
                <option value="masuk"<?= $data['jenis'] === 'masuk' ? ' selected' : '' ?>>Masuk</option>
                <option value="keluar"<?= $data['jenis'] === 'keluar' ? ' selected' : '' ?>>Keluar</option>
            </select>
        </div>
    <?php endif; ?>
    <div class="mb-3">
        <label class="form-label" for="jumlah">Jumlah</label>
        <input class="form-control" type="number" id="jumlah" name="jumlah" min="1" step="1" required
               <?= $id > 0 ? 'data-stok="' . (int)$stok_tanpa . '"' : '' ?> value="<?= e($data['jumlah']) ?>">
        <div class="form-text text-danger d-none" id="peringatan">Jumlah keluar melebihi stok tersedia; server akan menolak.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="tanggal">Tanggal</label>
        <input class="form-control" type="date" id="tanggal" name="tanggal" required value="<?= e($data['tanggal']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="keterangan">Keterangan (opsional)</label>
        <input class="form-control" id="keterangan" name="keterangan" maxlength="255" value="<?= e($data['keterangan']) ?>">
    </div>
    <button class="btn btn-primary">Simpan</button>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/transaksi/">Batal</a>
</form>
<script>
// Peringatan saja; server yang menentukan. Tambah: stok dari option barang. Edit: data-stok di #jumlah.
(function () {
    var jml = document.getElementById('jumlah'), warn = document.getElementById('peringatan');
    var brg = document.getElementById('barang_id'), jns = document.getElementById('jenis');
    var jenisTetap = <?= json_encode($id > 0 ? $terkunci['jenis'] : null) ?>;
    function cek() {
        var jenis = jns ? jns.value : jenisTetap;
        var stok = brg ? (brg.selectedOptions[0] || {}).dataset : jml.dataset;
        stok = stok && stok.stok !== undefined ? parseInt(stok.stok, 10) : NaN;
        warn.classList.toggle('d-none', !(jenis === 'keluar' && parseInt(jml.value, 10) > stok));
    }
    [jml, brg, jns].forEach(function (el) { if (el) el.addEventListener('input', cek); });
    cek();
})();
</script>
<?php require __DIR__ . '/../inc/footer.php'; ?>
