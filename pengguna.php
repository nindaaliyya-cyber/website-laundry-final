<?php
require 'fungsi.php';
require 'koneksi.php';
wajib_role('admin');

$pesan = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = $_POST['password'] ?? '';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            $pesan = 'Isi nama, email yang valid, dan kata sandi minimal 8 karakter.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $st = $db->prepare("INSERT INTO users (nama,email,password,role) VALUES (?,?,?,'karyawan')");
            $st->bind_param('sss', $nama, $email, $hash);

            if ($st->execute()) {
                $ok = 'Akun karyawan dibuat.';
            } else {
                $pesan = 'Email sudah terdaftar.';
            }
        }
    } elseif ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $db->prepare("DELETE FROM users WHERE id=? AND role='karyawan'");
        $st->bind_param('i', $id);

        if ($st->execute() && $st->affected_rows > 0) {
            $ok = 'Akun karyawan berhasil dihapus.';
        } else {
            $pesan = 'Akun tidak ditemukan atau tidak dapat dihapus.';
        }
    }
}

$daftar = $db->query("
    SELECT id, nama, email, role
    FROM users
    ORDER BY FIELD(role,'admin','karyawan','pelanggan'), nama
");

include 'header.php';
?>

<style>
/* Khusus halaman pengguna, tidak mengubah tabel halaman lain */
.pengguna-form {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}

.pengguna-form form {
    width: 100%;
    box-sizing: border-box;
}

.pengguna-table-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    margin: 22px 0 28px;
    border: 1px solid var(--garis);
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 5px 18px rgba(20, 60, 70, .05);
    -webkit-overflow-scrolling: touch;
}

table.pengguna-table {
    display: table !important;
    width: 100% !important;
    min-width: 680px;
    max-width: none !important;
    margin: 0 !important;
    border-collapse: collapse;
    table-layout: fixed;
    white-space: normal !important;
    overflow: visible !important;
}

.pengguna-table th {
    background: #e5f3f5;
    color: #155c69;
    text-align: left;
    font-weight: 800;
    padding: 15px 16px;
    white-space: nowrap !important;
}

.pengguna-table td {
    height: 68px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--garis);
    vertical-align: middle;
    overflow-wrap: anywhere;
}

.pengguna-table tbody tr:last-child td {
    border-bottom: 0;
}

.pengguna-table th:nth-child(1),
.pengguna-table td:nth-child(1) { width: 27%; }

.pengguna-table th:nth-child(2),
.pengguna-table td:nth-child(2) { width: 34%; }

.pengguna-table th:nth-child(3),
.pengguna-table td:nth-child(3) { width: 20%; }

.pengguna-table th:nth-child(4),
.pengguna-table td:nth-child(4) { width: 19%; }

.pengguna-table .kolom-aksi {
    text-align: center;
}

.pengguna-table .form-hapus-pengguna {
    display: flex !important;
    align-items: center;
    justify-content: center;
    width: 116px !important;
    min-height: 66px;
    margin: 0 auto !important;
    padding: 10px !important;
    box-sizing: border-box;
    border: 1px solid #dce8e9;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 5px 16px rgba(20, 60, 70, .07);
}

.pengguna-table .form-hapus-pengguna button {
    margin: 0;
    min-width: 78px;
}

@media (max-width: 700px) {
    .pengguna-table-wrap {
        border-radius: 10px;
    }

    table.pengguna-table {
        min-width: 680px;
    }

    .pengguna-table th,
    .pengguna-table td {
        padding: 12px;
    }
}
</style>

<section class="kotak pengguna-form">
    <h2>Tambah Karyawan</h2>

    <?php if ($pesan): ?>
        <p class="salah"><?= e($pesan) ?></p>
    <?php endif; ?>

    <?php if ($ok): ?>
        <p class="benar"><?= e($ok) ?></p>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah">

        <label for="nama-karyawan">Nama</label>
        <input id="nama-karyawan" name="nama" required>

        <label for="email-karyawan">Email</label>
        <input id="email-karyawan" name="email" type="email" required>

        <label for="password-karyawan">Password awal</label>
        <input id="password-karyawan" name="password" type="password" minlength="8" required>

        <button type="submit">Buat akun karyawan</button>
    </form>
</section>

<div class="pengguna-table-wrap">
    <table class="pengguna-table">
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Peran</th>
                <th class="kolom-aksi">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($u = $daftar->fetch_assoc()): ?>
                <tr>
                    <td><?= e($u['nama']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e(ucfirst($u['role'])) ?></td>
                    <td class="kolom-aksi">
                        <?php if ($u['role'] === 'karyawan'): ?>
                            <form
                                method="post"
                                class="form-hapus-pengguna"
                                onsubmit="return confirm('Hapus akun karyawan ini?')"
                            >
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="hapus">Hapus</button>
                            </form>
                        <?php else: ?>
                            <span>-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>
