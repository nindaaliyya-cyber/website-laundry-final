-- Jalankan SATU KALI pada database laundry_db yang sudah digunakan.
ALTER TABLE pesanan
  ADD COLUMN metode_pembayaran ENUM('offline','online') NOT NULL DEFAULT 'offline' AFTER total_biaya,
  ADD COLUMN status_pembayaran ENUM('belum_bayar','menunggu','lunas','gagal','dibatalkan') NOT NULL DEFAULT 'belum_bayar' AFTER metode_pembayaran,
  ADD COLUMN payment_order_id VARCHAR(50) NULL AFTER status_pembayaran,
  ADD COLUMN payment_token VARCHAR(100) NULL AFTER payment_order_id,
  ADD COLUMN payment_url TEXT NULL AFTER payment_token,
  ADD COLUMN payment_updated_at DATETIME NULL AFTER payment_url,
  ADD UNIQUE KEY uq_pesanan_payment_order_id (payment_order_id);
