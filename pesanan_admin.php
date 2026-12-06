
<?php
require 'fungsi.php';
require 'koneksi.php';
wajib_login();

if (!in_array($_SESSION['role'], ['admin', 'karyawan'], true)) {
    http_response_code(403);
    die('Akses ditolak.');
}

$admin = $_SESSION['role'] === 'admin';

$status_ok = [
    'menunggu',
    'diterima',
    'dicuci',
    'disetrika',
    'siap diambil',
    'selesai'
];

$perlu_berat = [
    'dicuci',
    'disetrika',
    'siap diambil',
    'selesai'
];

/* =====================================
   PROSES AKSI PESANAN
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();

    $id = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'tunai_lunas') {

        $st = $db->prepare("
            UPDATE pesanan
            SET status_pembayaran='lunas',
                payment_updated_at=NOW()
            WHERE id=?
            AND metode_pembayaran='offline'
        ");

        $st->bind_param('i', $id);
        $st->execute();

        flash_set(
            $st->affected_rows > 0
                ? 'Pembayaran tunai ditandai lunas.'
                : 'Pesanan bukan pembayaran tunai atau sudah lunas.',
            $st->affected_rows > 0 ? 'benar' : 'salah'
        );

    } elseif ($aksi === 'hapus' && $admin) {

        $st = $db->prepare("DELETE FROM pesanan WHERE id=?");
        $st->bind_param('i', $id);
        $st->execute();

        flash_set('Pesanan dihapus.');

    } elseif ($aksi === 'simpan') {

        $status = $_POST['status'] ?? '';
        $berat = round((float)($_POST['berat_final'] ?? 0), 1);

        if (!in_array($status, $status_ok, true)) {

            flash_set('Status tidak valid.', 'salah');

        } elseif ($berat < 0 || $berat > 999) {

            flash_set('Berat final harus antara 0 dan 999 kg.', 'salah');

        } else {

            $st = $db->prepare("
                SELECT berat_final
                FROM pesanan
                WHERE id=?
            ");

            $st->bind_param('i', $id);
            $st->execute();

            $lama = $st->get_result()->fetch_assoc();

            if (!$lama) {

                flash_set('Pesanan tidak ditemukan.', 'salah');

            } elseif (
                $berat <= 0 &&
                $lama['berat_final'] === null &&
                in_array($status, $perlu_berat, true)
            ) {

                flash_set(
                    'Isi berat final terlebih dahulu sebelum status diubah ke "' . $status . '".',
                    'salah'
                );

            } else {

                if ($berat > 0) {

                    $st = $db->prepare("
                        UPDATE pesanan p
                        JOIN layanan l ON l.id=p.layanan_id
                        SET
                            p.status=?,
                            p.berat_final=?,
                            p.total_biaya=ROUND(? * l.tarif_per_kg),
                            p.payment_order_id=NULL,
                            p.payment_token=NULL,
                            p.payment_url=NULL,
                            p.status_pembayaran=IF(
                                p.metode_pembayaran='online',
                                'belum_bayar',
                                p.status_pembayaran
                            ),
                            p.payment_updated_at=NULL
                        WHERE p.id=?
                    ");

                    $st->bind_param(
                        'sddi',
                        $status,
                        $berat,
                        $berat,
                        $id
                    );

                } else {

                    $st = $db->prepare("
                        UPDATE pesanan
                        SET status=?
                        WHERE id=?
                    ");

                    $st->bind_param('si', $status, $id);
                }

                $st->execute();

                flash_set('Pesanan diperbarui.');
            }
        }
    }

    header(
        'Location: pesanan_admin.php?' .
        http_build_query([
            'status' => $_POST['f_status'] ?? '',
            'q' => $_POST['f_q'] ?? '',
            'halaman' => (int)($_POST['f_page'] ?? 1)
        ])
    );

    exit;
}

/* =====================================
   FILTER PESANAN
===================================== */

$fs = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');

$w = [];
$t = '';
$par = [];

if ($fs !== '' && in_array($fs, $status_ok, true)) {
    $w[] = 'p.status=?';
    $t .= 's';
    $par[] = $fs;
} else {
    $fs = '';
}

if ($q !== '') {
    $w[] = 'u.nama LIKE ?';
    $t .= 's';
    $par[] = '%' . $q . '%';
}

$sql = "
    SELECT
        p.*,
        u.nama,
        l.nama_layanan
    FROM pesanan p
    JOIN users u ON u.id=p.user_id
    JOIN layanan l ON l.id=p.layanan_id
";

if ($w) {
    $sql .= ' WHERE ' . implode(' AND ', $w);
}

// Hitung data sesuai filter agar pagination tetap mengikuti hasil pencarian.
$sql_count = "
    SELECT COUNT(*) AS jumlah
    FROM pesanan p
    JOIN users u ON u.id=p.user_id
    JOIN layanan l ON l.id=p.layanan_id
";

if ($w) {
    $sql_count .= ' WHERE ' . implode(' AND ', $w);
}

$st_count = $db->prepare($sql_count);
if ($par) {
    $st_count->bind_param($t, ...$par);
}
$st_count->execute();
$total_pesanan = (int)$st_count->get_result()->fetch_assoc()['jumlah'];

$per_halaman = 5;
$halaman_aktif = max(1, (int)($_GET['halaman'] ?? 1));
$total_halaman = max(1, (int)ceil($total_pesanan / $per_halaman));
$halaman_aktif = min($halaman_aktif, $total_halaman);
$offset = ($halaman_aktif - 1) * $per_halaman;

$sql .= ' ORDER BY p.id DESC LIMIT ? OFFSET ?';

$st = $db->prepare($sql);
$tipe_limit = $t . 'ii';
$parameter_limit = array_merge($par, [$per_halaman, $offset]);
$st->bind_param($tipe_limit, ...$parameter_limit);
$st->execute();
$hasil = $st->get_result();

include 'header.php';
?>

<style>
/* =====================================
   TAMPILAN HALAMAN PESANAN ADMIN
===================================== */

.filter-pesanan {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    background: #fff;
    padding: 18px;
    border: 1px solid #d8e7ea;
    border-radius: 12px;
    margin-bottom: 20px;
}

.filter-pesanan input,
.filter-pesanan select {
    width: auto;
    min-width: 150px;
    margin: 0;
}

.filter-pesanan input {
    flex: 1;
    min-width: 180px;
}

/* Pembungkus tabel */
.tabel-pesanan-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: visible;
    margin: 15px 0 25px;
    border-radius: 12px;
    -webkit-overflow-scrolling: touch;
}

/* Tabel utama */
table.tabel-pesanan {
    display: table !important;
    width: 100%;
    min-width: 1180px;
    border-collapse: collapse;
    table-layout: auto;
    background: #fff;
    white-space: normal;
    margin: 0;
}

.tabel-pesanan th {
    background: #e3f2f4;
    color: #125a6b;
    padding: 15px 12px;
    text-align: left;
    font-weight: 800;
    white-space: nowrap !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
    vertical-align: middle;
}

.tabel-pesanan td {
    padding: 13px 12px;
    border-bottom: 1px solid #d8e7ea;
    vertical-align: middle;
    white-space: normal;
    overflow-wrap: break-word;
}

.tabel-pesanan tr:last-child td {
    border-bottom: none;
}

.tabel-pesanan tr:hover td {
    background: #f8fcfc;
}

/* Lebar setiap kolom */
.tabel-pesanan th:nth-child(1),
.tabel-pesanan td:nth-child(1) {
    min-width: 120px;
}

.tabel-pesanan th:nth-child(2),
.tabel-pesanan td:nth-child(2) {
    min-width: 190px;
}

.tabel-pesanan th:nth-child(3),
.tabel-pesanan td:nth-child(3) {
    min-width: 120px;
}

.tabel-pesanan th:nth-child(4),
.tabel-pesanan td:nth-child(4) {
    min-width: 110px;
}

.tabel-pesanan th:nth-child(5),
.tabel-pesanan td:nth-child(5) {
    min-width: 85px;
}

.tabel-pesanan th:nth-child(6),
.tabel-pesanan td:nth-child(6) {
    min-width: 135px;
}

.tabel-pesanan th:nth-child(7),
.tabel-pesanan td:nth-child(7) {
    min-width: 170px;
}

.tabel-pesanan th:nth-child(8),
.tabel-pesanan td:nth-child(8) {
    min-width: 170px;
}

/* Form tersembunyi untuk menghubungkan tombol dengan pesanan */
.tabel-pesanan form {
    display: none !important;
}

/* Input berat dan status */
.tabel-pesanan input,
.tabel-pesanan select {
    width: auto;
    min-width: 75px;
    max-width: 100%;
    margin: 3px 0;
    padding: 9px;
}

/* Kolom aksi: gaya tombol memakai .btn-aksi dan .grup-aksi dari style.css */
.tabel-pesanan .sel-aksi {
    min-width: 170px;
}

.tabel-pesanan .khusus {
    display: inline-block;
    margin: 2px 0;
}

/* Laptop dan desktop */
@media (min-width: 769px) {
    .tabel-pesanan-wrap {
        overflow-x: auto;
    }
}

/* Tablet dan HP */
@media (max-width: 768px) {

    .filter-pesanan {
        align-items: stretch;
        flex-direction: column;
    }

    .filter-pesanan input,
    .filter-pesanan select,
    .filter-pesanan button {
        width: 100%;
    }

    table.tabel-pesanan {
        width: 1180px;
        min-width: 1180px;
    }

    .tabel-pesanan th {
        white-space: nowrap !important;
    }
}

.info-halaman {
    color: #607b84;
    font-size: 14px;
    margin: 12px 2px;
}

.paginasi-slide {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 9px;
    margin: 22px 0 28px;
    padding: 15px;
    border: 1px solid #e0ecef;
    border-radius: 18px;
    background: linear-gradient(135deg, #f7fcfd, #edf7f8);
}

.paginasi-slide a,
.paginasi-slide span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 42px;
    min-height: 42px;
    padding: 0 14px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
    box-sizing: border-box;
}

.paginasi-slide a {
    color: #176d7d;
    background: #fff;
    border: 1px solid #d7e8eb;
    transition: transform .2s ease, background .2s ease, box-shadow .2s ease;
}

.paginasi-slide a:hover {
    transform: translateY(-2px);
    background: #e1f2f4;
    box-shadow: 0 5px 12px rgba(18,52,63,.09);
}

.paginasi-slide .aktif {
    color: #fff;
    background: #167f91;
    border: 1px solid #167f91;
    box-shadow: 0 5px 13px rgba(22,127,145,.22);
}

.paginasi-slide .nonaktif {
    color: #9aadb2;
    background: #f2f5f6;
    border: 1px solid #e2e9eb;
}

.tabel-pesanan-wrap {
    animation: masukHalaman .35s ease both;
}

@keyframes masukHalaman {
    from { opacity: 0; transform: translateX(18px); }
    to { opacity: 1; transform: translateX(0); }
}

</style>

<h2><?= $admin ? 'Semua Pesanan' : 'Kelola Pesanan' ?></h2>

<?= flash_tampil() ?>

<form method="get" class="filter-pesanan">

    <select name="status" aria-label="Filter status">
        <option value="">Semua status</option>

        <?php foreach ($status_ok as $s): ?>
            <option value="<?= e($s) ?>" <?= $s === $fs ? 'selected' : '' ?>>
                <?= e($s) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <input
        name="q"
        value="<?= e($q) ?>"
        placeholder="Cari nama pelanggan"
        aria-label="Cari nama pelanggan"
    >

    <button type="submit">Cari</button>

    <a href="pesanan_admin.php">Atur ulang</a>

</form>

<div class="tabel-pesanan-wrap">

<table class="tabel-pesanan">

    <thead>
        <tr>
            <th>Pelanggan</th>
            <th>Layanan</th>
            <th>Catatan</th>
            <th>Berat final (kg)</th>
            <th>Total</th>
            <th>Status Pesanan</th>
            <th>Pembayaran</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>

    <?php if ($hasil->num_rows === 0): ?>

        <tr>
            <td colspan="8">Tidak ada pesanan.</td>
        </tr>

    <?php endif; ?>

    <?php while ($p = $hasil->fetch_assoc()): ?>

        <?php $f = 'f' . (int)$p['id']; ?>

        <tr>

            <td>
                <form id="<?= $f ?>" method="post"></form>

                <input
                    form="<?= $f ?>"
                    type="hidden"
                    name="csrf"
                    value="<?= csrf_token() ?>"
                >

                <input
                    form="<?= $f ?>"
                    type="hidden"
                    name="id"
                    value="<?= (int)$p['id'] ?>"
                >

                <input
                    form="<?= $f ?>"
                    type="hidden"
                    name="f_status"
                    value="<?= e($fs) ?>"
                >

                <input
                    form="<?= $f ?>"
                    type="hidden"
                    name="f_q"
                    value="<?= e($q) ?>"
                >

                <input
                    form="<?= $f ?>"
                    type="hidden"
                    name="f_page"
                    value="<?= $halaman_aktif ?>"
                >

                <?= e($p['nama']) ?>
            </td>

            <td>
                <?= e($p['nama_layanan']) ?>

                <?php if ($p['pakaian_khusus']): ?>

                    <br>

                    <?php foreach (explode(', ', $p['pakaian_khusus']) as $k): ?>

                        <span class="khusus"><?= e($k) ?></span>

                    <?php endforeach; ?>

                <?php endif; ?>
            </td>

            <td>
                <?= e($p['catatan']) ?>

                <br>

                <small>
                    (perkiraan
                    <?= number_format((float)$p['berat_perkiraan'], 1, '.', '') ?>
                    kg)
                </small>
            </td>

            <td>
                <input
                    form="<?= $f ?>"
                    type="number"
                    name="berat_final"
                    step="0.1"
                    min="0"
                    max="999"
                    value="<?= $p['berat_final'] !== null
                        ? number_format((float)$p['berat_final'], 1, '.', '')
                        : '' ?>"
                >
            </td>

            <td>
                <?= $p['total_biaya'] !== null
                    ? rupiah($p['total_biaya'])
                    : '-' ?>
            </td>

            <td>
                <select form="<?= $f ?>" name="status">

                    <?php foreach ($status_ok as $s): ?>

                        <option value="<?= e($s) ?>" <?= $s === $p['status'] ? 'selected' : '' ?>>
                            <?= e(label_status_pesanan($s)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </td>

            <td>
                <?php
                $metode = $p['metode_pembayaran'] ?? 'offline';
                $st_bayar = $p['status_pembayaran'] ?? 'belum_bayar';
                ?>

                <div class="sel-bayar">
                    <span class="metode-bayar"><?= e(label_metode_pembayaran($metode)) ?></span>

                    <?= lencana_bayar($st_bayar) ?>

                    <?php if ($metode === 'offline' && $st_bayar !== 'lunas'): ?>
                        <div class="grup-aksi">
                            <button
                                type="submit"
                                class="btn-aksi sukses"
                                form="<?= $f ?>"
                                name="aksi"
                                value="tunai_lunas"
                                formnovalidate
                            >
                                Tandai lunas
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </td>

            <td class="sel-aksi">
                <div class="grup-aksi">
                    <button
                        type="submit"
                        class="btn-aksi"
                        form="<?= $f ?>"
                        name="aksi"
                        value="simpan"
                    >
                        Simpan
                    </button>

                    <a class="btn-aksi netral" href="nota.php?id=<?= (int)$p['id'] ?>">Nota</a>

                    <?php if ($admin): ?>
                        <button
                            type="submit"
                            class="btn-aksi bahaya"
                            form="<?= $f ?>"
                            name="aksi"
                            value="hapus"
                            formnovalidate
                            onclick="return confirm('Hapus pesanan ini?')"
                        >
                            Hapus
                        </button>
                    <?php endif; ?>
                </div>
            </td>

        </tr>

    <?php endwhile; ?>

    </tbody>

</table>

</div>

<?php if ($total_pesanan > 0): ?>
    <p class="info-halaman">
        Menampilkan <?= $offset + 1 ?>–<?= min($offset + $per_halaman, $total_pesanan) ?>
        dari <?= $total_pesanan ?> pesanan
    </p>

    <?php if ($total_halaman > 1): ?>
        <nav class="paginasi-slide" aria-label="Navigasi halaman pesanan">
            <?php
            $query_paginasi = ['status' => $fs, 'q' => $q];
            ?>

            <?php if ($halaman_aktif > 1): ?>
                <a href="?<?= e(http_build_query($query_paginasi + ['halaman' => $halaman_aktif - 1])) ?>">‹ Sebelumnya</a>
            <?php else: ?>
                <span class="nonaktif">‹ Sebelumnya</span>
            <?php endif; ?>

            <?php for ($nomor = 1; $nomor <= $total_halaman; $nomor++): ?>
                <?php if ($nomor === $halaman_aktif): ?>
                    <span class="aktif" aria-current="page"><?= $nomor ?></span>
                <?php else: ?>
                    <a href="?<?= e(http_build_query($query_paginasi + ['halaman' => $nomor])) ?>"><?= $nomor ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($halaman_aktif < $total_halaman): ?>
                <a href="?<?= e(http_build_query($query_paginasi + ['halaman' => $halaman_aktif + 1])) ?>">Berikutnya ›</a>
            <?php else: ?>
                <span class="nonaktif">Berikutnya ›</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>
