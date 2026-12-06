
<?php
require 'fungsi.php';
require 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_cek();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    // Identitas penghitung berdasarkan email akun
    $kunci_email = hash('sha256', $email);

    // Ambil penghitung percobaan akun
    $percobaan = $_SESSION['login_attempts'][$kunci_email] ?? [
        'gagal' => 0,
        'kunci' => 0
    ];

    // Periksa apakah akun sedang dikunci
    if ($percobaan['kunci'] > time()) {

        $sisa = $percobaan['kunci'] - time();

        $pesan = 'Terlalu banyak percobaan gagal. Coba lagi dalam '
            . $sisa . ' detik.';

    } else {

        // Reset penghitung jika masa kunci sudah berakhir
        if ($percobaan['kunci'] > 0) {
            $percobaan = [
                'gagal' => 0,
                'kunci' => 0
            ];
        }

        // Cari akun berdasarkan email
        $st = $db->prepare("
            SELECT id, nama, password, role
            FROM users
            WHERE email=?
        ");

        $st->bind_param('s', $email);
        $st->execute();

        $u = $st->get_result()->fetch_assoc();

        // Periksa password
        if ($u && password_verify($password, $u['password'])) {

            // Login berhasil
            session_regenerate_id(true);

            $_SESSION['user_id'] = $u['id'];
            $_SESSION['nama'] = $u['nama'];
            $_SESSION['role'] = $u['role'];

            // Hapus penghitung akun yang berhasil login
            unset($_SESSION['login_attempts'][$kunci_email]);

            header('Location: dashboard.php');
            exit;

        } else {

            // Tambah jumlah kegagalan akun ini
            $percobaan['gagal']++;

            if ($percobaan['gagal'] >= 5) {

                // Kunci akun selama 60 detik
                $percobaan['kunci'] = time() + 60;
                $percobaan['gagal'] = 0;

                $pesan = 'Terlalu banyak percobaan gagal. Coba lagi dalam 60 detik.';

            } else {

                $sisa_percobaan = 5 - $percobaan['gagal'];

                $pesan = 'Email atau kata sandi salah. Sisa percobaan: '
                    . $sisa_percobaan . ' kali.';
            }

            $_SESSION['login_attempts'][$kunci_email] = $percobaan;
        }
    }
}

include 'header.php';
?>

<div class="kotak">

    <h2>Masuk</h2>

    <?php if (isset($_GET['daftar'])): ?>
        <p class="benar">
            Akun dibuat. Silakan masuk.
        </p>
    <?php endif; ?>

    <?php if ($pesan): ?>
        <p class="salah">
            <?= e($pesan) ?>
        </p>
    <?php endif; ?>

    <form method="post">

        <?= csrf_field() ?>

        <label>Email</label>
        <input
            name="email"
            type="email"
            required
            autocomplete="username"
        >

        <label>Kata sandi</label>
        <input
            name="password"
            type="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">
            Masuk
        </button>

    </form>

    <p>
        Belum punya akun?
        <a href="register.php">Daftar</a>
    </p>

</div>

<?php include 'footer.php'; ?>
