
<?php
require 'fungsi.php';
require 'koneksi.php';
wajib_role('pelanggan');

$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_cek();

    if (($_POST['aksi'] ?? '') === 'batal') {

        $st = $db->prepare("
            DELETE FROM pesanan
            WHERE id=?
            AND user_id=?
            AND status='menunggu'
        ");

        $st->bind_param('ii', $_POST['id'], $uid);
        $st->execute();

        if ($st->affected_rows > 0) {
            flash_set('Pesanan dibatalkan.');
        } else {
            flash_set(
                'Pesanan tidak dapat dibatalkan karena sudah diproses.',
                'salah'
            );
        }
    }

    header('Location: pesanan_saya.php');
    exit;
}

// Pagination: tampilkan maksimal 5 pesanan pada setiap halaman.
$per_halaman = 5;
$halaman_aktif = max(1, (int)($_GET['halaman'] ?? 1));

// Hitung seluruh pesanan milik pelanggan.
$st_total = $db->prepare("SELECT COUNT(*) AS jumlah FROM pesanan WHERE user_id=?");
$st_total->bind_param('i', $uid);
$st_total->execute();
$total_pesanan = (int)$st_total->get_result()->fetch_assoc()['jumlah'];

$total_halaman = max(1, (int)ceil($total_pesanan / $per_halaman));
$halaman_aktif = min($halaman_aktif, $total_halaman);
$offset = ($halaman_aktif - 1) * $per_halaman;

$st = $db->prepare("
    SELECT p.*, l.nama_layanan
    FROM pesanan p
    JOIN layanan l ON l.id=p.layanan_id
    WHERE p.user_id=?
    ORDER BY p.id DESC
    LIMIT ? OFFSET ?
");

$st->bind_param('iii', $uid, $per_halaman, $offset);
$st->execute();

$hasil = $st->get_result();

include 'header.php';
?>

<style>
.pesanan-saya-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    margin: 18px 0 14px;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 8px 24px rgba(18,52,63,.08);
    -webkit-overflow-scrolling: touch;
}

table.pesanan-saya-table {
    width: 100% !important;
    min-width: 950px;
    border-collapse: collapse;
    table-layout: fixed;
    margin: 0 !important;
    background: #fff;
    box-shadow: none !important;
}

.pesanan-saya-table th {
    background: #e3f2f4;
    color: #125a6b;
    padding: 16px 14px;
    font-size: 14px;
    line-height: 1.5;
    text-align: left;
    white-space: normal;
}

.pesanan-saya-table td {
    padding: 16px 14px;
    border-bottom: 1px solid #e4eef0;
    vertical-align: middle;
    font-size: 14px;
    line-height: 1.65;
    overflow-wrap: anywhere;
}

.pesanan-saya-table tbody tr:hover td {
    background: #f8fcfd;
}

.pesanan-saya-table tr:last-child td {
    border-bottom: none;
}

.pesanan-saya-table th:nth-child(1), .pesanan-saya-table td:nth-child(1) { width: 12%; }
.pesanan-saya-table th:nth-child(2), .pesanan-saya-table td:nth-child(2) { width: 18%; }
.pesanan-saya-table th:nth-child(3), .pesanan-saya-table td:nth-child(3) { width: 12%; }
.pesanan-saya-table th:nth-child(4), .pesanan-saya-table td:nth-child(4) { width: 11%; }
.pesanan-saya-table th:nth-child(5), .pesanan-saya-table td:nth-child(5) { width: 12%; }
.pesanan-saya-table th:nth-child(6), .pesanan-saya-table td:nth-child(6) { width: 19%; }
.pesanan-saya-table th:nth-child(7), .pesanan-saya-table td:nth-child(7) { width: 16%; }

.pesanan-saya-table .lencana {
    display: inline-block;
    line-height: 1.45;
    padding: 7px 11px;
    font-size: 13px;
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

.pesanan-saya-wrap {
    animation: masukHalaman .35s ease both;
}

@keyframes masukHalaman {
    from { opacity: 0; transform: translateX(18px); }
    to { opacity: 1; transform: translateX(0); }
}

@media (max-width: 768px) {
    .pesanan-saya-wrap { overflow-x: auto; }
    table.pesanan-saya-table { min-width: 950px; }
    .paginasi-slide { gap: 6px; padding: 12px 8px; }
    .paginasi-slide a, .paginasi-slide span {
        min-width: 38px;
        min-height: 38px;
        padding: 0 10px;
    }
}
</style>

<h2>Pesanan Saya</h2>

<?= flash_tampil() ?>

<div class="pesanan-saya-wrap">

<table class="pesanan-saya-table">

    <thead>
        <tr>
            <th>Tanggal</th>
            <th>Layanan</th>
            <th>Berat</th>
            <th>Total</th>
            <th>Status Pesanan</th>
            <th>Pembayaran</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>

    <?php if ($hasil->num_rows === 0): ?>

        <tr>
            <td colspan="7">
                Belum ada pesanan.
                <a href="pesanan_buat.php">Buat pesanan</a>
            </td>
        </tr>

    <?php endif; ?>

    <?php while ($p = $hasil->fetch_assoc()): ?>

        <tr>

            <td>
                <?= e($p['tanggal']) ?>
            </td>

            <td>
                <?= e($p['nama_layanan']) ?>

                <?php if ($p['pakaian_khusus']): ?>
                    <br>

                    <?php foreach (explode(', ', $p['pakaian_khusus']) as $k): ?>
                        <span class="khusus">
                            <?= e($k) ?>
                        </span>
                    <?php endforeach; ?>

                <?php endif; ?>
            </td>

            <td>
                <?= $p['berat_final'] !== null
                    ? number_format((float)$p['berat_final'], 1, '.', '') . ' kg'
                    : number_format((float)$p['berat_perkiraan'], 1, '.', '') . ' kg (perkiraan)' ?>
            </td>

            <td>
                <?= $p['total_biaya'] !== null
                    ? rupiah($p['total_biaya'])
                    : '-' ?>
            </td>

            <td>
                <?= lencana($p['status']) ?>
            </td>

            <td>
                <?php
                $metode = $p['metode_pembayaran'] ?? 'offline';
                $st_bayar = $p['status_pembayaran'] ?? 'belum_bayar';
                ?>

                <div class="sel-bayar">
                    <span class="metode-bayar"><?= e(label_metode_pembayaran($metode)) ?></span>

                    <?= lencana_bayar($st_bayar) ?>

                    <?php if ($metode === 'online' && !empty($p['total_biaya']) && $st_bayar !== 'lunas'): ?>
                        <div class="grup-aksi">
                            <a class="btn-aksi" href="bayar.php?id=<?= (int)$p['id'] ?>">
                                <?= $st_bayar === 'menunggu' ? 'Lanjutkan bayar' : 'Bayar sekarang' ?>
                            </a>
                            <a class="btn-aksi netral" href="cek_pembayaran.php?id=<?= (int)$p['id'] ?>">
                                Periksa status
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </td>

            <td>
                <div class="grup-aksi">
                    <a class="btn-aksi netral" href="nota.php?id=<?= (int)$p['id'] ?>">Nota</a>

                    <?php if ($p['status'] === 'menunggu'): ?>
                        <form
                            method="post"
                            class="kecil"
                            onsubmit="return confirm('Batalkan pesanan ini?')"
                        >
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="batal">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn-aksi bahaya">Batalkan</button>
                        </form>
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
            <?php if ($halaman_aktif > 1): ?>
                <a href="?halaman=<?= $halaman_aktif - 1 ?>" aria-label="Halaman sebelumnya">‹ Sebelumnya</a>
            <?php else: ?>
                <span class="nonaktif">‹ Sebelumnya</span>
            <?php endif; ?>

            <?php for ($nomor = 1; $nomor <= $total_halaman; $nomor++): ?>
                <?php if ($nomor === $halaman_aktif): ?>
                    <span class="aktif" aria-current="page"><?= $nomor ?></span>
                <?php else: ?>
                    <a href="?halaman=<?= $nomor ?>"><?= $nomor ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($halaman_aktif < $total_halaman): ?>
                <a href="?halaman=<?= $halaman_aktif + 1 ?>" aria-label="Halaman berikutnya">Berikutnya ›</a>
            <?php else: ?>
                <span class="nonaktif">Berikutnya ›</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php if (isset($_GET['terkirim'])): ?>

<script>
try {
    localStorage.removeItem(
        'laundry_niki_draft_v1_<?= (int)$_SESSION['user_id'] ?>'
    );
} catch (e) {}
</script>

<p class="benar">
    Pesanan berhasil dikirim.
    Draft pada perangkat ini sudah dibersihkan.
</p>

<?php endif; ?>

<?php include 'footer.php'; ?>
