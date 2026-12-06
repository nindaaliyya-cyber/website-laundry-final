<?php
require 'fungsi.php';require 'koneksi.php';require 'midtrans_helper.php';wajib_role('pelanggan');
$id=(int)($_GET['id']??0);$uid=(int)$_SESSION['user_id'];
$st=$db->prepare("SELECT id,total_biaya,status_pembayaran,payment_order_id FROM pesanan WHERE id=? AND user_id=? AND metode_pembayaran='online' LIMIT 1");
$st->bind_param('ii',$id,$uid);$st->execute();$p=$st->get_result()->fetch_assoc();
if(!$p){flash_set('Pesanan tidak ditemukan.','salah');header('Location: pesanan_saya.php');exit;}
if($p['status_pembayaran']==='lunas'){flash_set('Pembayaran sudah terverifikasi.');header('Location: pesanan_saya.php');exit;}
if(empty($p['payment_order_id'])){flash_set('Belum ada transaksi online untuk pesanan ini.','salah');header('Location: pesanan_saya.php');exit;}
if(!midtrans_ready()){flash_set('Konfigurasi Midtrans belum lengkap.','salah');header('Location: pesanan_saya.php');exit;}
$r=midtrans_get_status((string)$p['payment_order_id']);
if(!$r['ok']){flash_set('Belum dapat memeriksa pembayaran: '.$r['error'],'salah');header('Location: pesanan_saya.php');exit;}
$d=$r['data'];$trx=(string)($d['transaction_status']??'');$fraud=(string)($d['fraud_status']??'');
$amount=(int)round((float)($d['gross_amount']??0));$new='menunggu';
if($amount!==(int)$p['total_biaya']){flash_set('Nominal transaksi tidak cocok. Hubungi admin.','salah');}
else{
 if($trx==='settlement'||($trx==='capture'&&($fraud===''||$fraud==='accept'))) $new='lunas';
 elseif($trx==='deny'||$trx==='expire')$new='gagal';
 elseif($trx==='cancel')$new='dibatalkan';
 $up=$db->prepare("UPDATE pesanan SET status_pembayaran=?,payment_updated_at=NOW() WHERE id=? AND user_id=? AND status_pembayaran<>'lunas'");
 $up->bind_param('sii',$new,$id,$uid);$up->execute();
 if($new==='lunas')flash_set('Pembayaran berhasil diverifikasi. Terima kasih!');
 elseif($new==='menunggu')flash_set('Pembayaran masih menunggu konfirmasi Midtrans.');
 else flash_set('Status pembayaran: '.$new.'. Hubungi admin jika perlu.','salah');
}
header('Location: pesanan_saya.php');exit;
