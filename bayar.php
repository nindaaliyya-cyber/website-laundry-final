<?php
require 'fungsi.php';require 'koneksi.php';require 'midtrans_helper.php';wajib_role('pelanggan');
$id=(int)($_GET['id']??0);$uid=(int)$_SESSION['user_id'];
$st=$db->prepare("SELECT p.*,u.nama,u.email,l.nama_layanan FROM pesanan p JOIN users u ON u.id=p.user_id JOIN layanan l ON l.id=p.layanan_id WHERE p.id=? AND p.user_id=? LIMIT 1");
$st->bind_param('ii',$id,$uid);$st->execute();$p=$st->get_result()->fetch_assoc();
if(!$p){http_response_code(404);exit('Pesanan tidak ditemukan.');}
if($p['metode_pembayaran']!=='online'){flash_set('Pesanan ini menggunakan pembayaran tunai.','salah');header('Location: pesanan_saya.php');exit;}
if($p['total_biaya']===null||(int)$p['total_biaya']<=0){flash_set('Pembayaran aktif setelah admin menetapkan berat final dan total.','salah');header('Location: pesanan_saya.php');exit;}
if($p['status_pembayaran']==='lunas'){flash_set('Pesanan sudah lunas.');header('Location: pesanan_saya.php');exit;}
if(!midtrans_ready()){http_response_code(500);exit('API Key Midtrans belum diatur pada midtrans_config.php.');}
$token=(string)($p['payment_token']??'');
if($token===''){
 $orderId='LNK-'.$id.'-'.date('ymdHis');
 $r=midtrans_create_snap($orderId,(int)$p['total_biaya'],(string)$p['nama'],(string)$p['email']);
 if(!$r['ok']){http_response_code(502);exit('Gagal membuat pembayaran: '.e($r['error']));}
 $token=(string)($r['data']['token']??'');$url=(string)($r['data']['redirect_url']??'');
 if($token===''){http_response_code(502);exit('Token pembayaran tidak diterima.');}
 $up=$db->prepare("UPDATE pesanan SET payment_order_id=?,payment_token=?,payment_url=?,status_pembayaran='menunggu',payment_updated_at=NOW() WHERE id=? AND user_id=? AND total_biaya=? AND status_pembayaran<>'lunas'");
 $up->bind_param('sssiii',$orderId,$token,$url,$id,$uid,$p['total_biaya']);$up->execute();
}
include 'header.php';?>
<div class="kotak"><h2>Pembayaran Online</h2><p>Pesanan #<?= (int)$p['id'] ?> · <?= e($p['nama_layanan']) ?></p><h2><?= rupiah($p['total_biaya']) ?></h2>
<p>Pilih QRIS atau transfer bank (Virtual Account) di halaman Midtrans.</p><button type="button" id="mulai-bayar">Lanjutkan pembayaran</button>
<p class="bantu">Setelah membayar, periksa status dari halaman Pesanan Saya.</p></div>
<script src="<?= e(midtrans_base_url()) ?>/snap/snap.js" data-client-key="<?= e(MIDTRANS_CLIENT_KEY) ?>"></script>
<script>
(function(){var token=<?= json_encode($token) ?>;
document.getElementById('mulai-bayar').addEventListener('click',function(){
 if(!window.snap){alert('Halaman Midtrans gagal dimuat. Periksa koneksi internet.');return;}
 window.snap.pay(token,{onSuccess:function(){location.href='cek_pembayaran.php?id=<?= (int)$id ?>';},
 onPending:function(){location.href='cek_pembayaran.php?id=<?= (int)$id ?>';},
 onError:function(){location.href='cek_pembayaran.php?id=<?= (int)$id ?>';}});
});})();
</script>
<?php include 'footer.php';?>
