<?php
/* di-include setelah koneksi.php */
if (!function_exists('lencana')) {
  function lencana($s) {
    $k = ['menunggu'=>'s-menunggu','diterima'=>'s-diterima','dicuci'=>'s-dicuci','disetrika'=>'s-disetrika','siap diambil'=>'s-siap','selesai'=>'s-selesai'];
    return '<span class="lencana '.($k[$s] ?? '').'">'.e(label_status_pesanan($s)).'</span>';
  }
}
$halaman = basename($_SERVER['SCRIPT_NAME']);
$masuk = isset($_SESSION['user_id']);
function menu($file, $teks) {
  global $halaman;
  return '<a href="'.$file.'"'.($halaman === $file ? ' class="aktif"' : '').'>'.$teks.'</a>';
}
$logo = '<img src="assets/logo-laundry.png" alt="Logo Laundry Ni-Ki" class="logo-gambar">';
?>
<!DOCTYPE html>
<html lang="id" translate="no"><head>
<meta name="google" content="notranslate">
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#fff8cf">
<title><?= e(NAMA_USAHA) ?></title>
<link rel="icon" type="image/png" href="assets/logo-laundry.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head><body class="<?= $masuk ? 'peran-'.e($_SESSION['role']) : 'tamu' ?>">
<?php if ($masuk): ?>
<nav>
  <span class="merek"><?= $logo ?> <span><?= e(NAMA_USAHA) ?></span></span>
  <button type="button" class="tombol-menu" id="tombol-menu" aria-expanded="false" aria-controls="menu-navigasi" aria-label="Buka menu navigasi">☰ <span>Menu</span></button>
  <div class="menu-navigasi" id="menu-navigasi">
  <?= menu('dashboard.php', 'Dashboard') ?>
  <?php if ($_SESSION['role'] === 'admin'): ?>
    <?= menu('layanan.php', 'Layanan') ?>
    <?= menu('pengguna.php', 'Pengguna') ?>
    <?= menu('pesanan_admin.php', 'Semua Pesanan') ?>
  <?php elseif ($_SESSION['role'] === 'karyawan'): ?>
    <?= menu('pesanan_admin.php', 'Kelola Pesanan') ?>
  <?php else: ?>
    <?= menu('pesanan_buat.php', 'Buat Pesanan') ?>
    <?= menu('pesanan_saya.php', 'Pesanan Saya') ?>
  <?php endif; ?>
  <?= menu('profil.php', 'Profil') ?>
  </div>
  <span class="kanan"><?= e($_SESSION['nama']) ?> <em class="peran"><?= e(ucfirst($_SESSION['role'])) ?></em>
    <form method="post" action="logout.php" class="kecil"><?= csrf_field() ?><button class="tautan">Keluar</button></form></span>
</nav>
<script>
(function () {
  var tombol = document.getElementById('tombol-menu');
  var menu = document.getElementById('menu-navigasi');
  if (!tombol || !menu) return;
  tombol.addEventListener('click', function () {
    var terbuka = menu.classList.toggle('menu-terbuka');
    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
    tombol.setAttribute('aria-label', terbuka ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    tombol.querySelector('span').textContent = terbuka ? 'Tutup' : 'Menu';
    tombol.firstChild.textContent = terbuka ? '✕ ' : '☰ ';
  });
})();
</script>
<?php endif; ?>
<main>
<?php if (!$masuk): ?>
<div class="sambutan"><div class="merek"><?= $logo ?> <span><?= e(NAMA_USAHA) ?></span></div><p>Pesan cucian, pantau statusnya.</p></div>
<?php endif; ?>
