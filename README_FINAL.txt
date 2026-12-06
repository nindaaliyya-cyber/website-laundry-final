# Laundry Ni-Ki - Responsive Final

## Fitur
- Layout responsif untuk laptop, tablet, dan HP.
- Navigasi hamburger pada layar kecil.
- Logo karakter dari project disertakan di `assets/logo-laundry.png`.
- Draft formulir pesanan pelanggan tersimpan otomatis di localStorage perangkat/browser yang sama.
- `koneksi.php` otomatis memakai database Laragon saat dibuka melalui localhost dan konfigurasi hosting saat dibuka melalui domain.

## Instalasi di Laragon
1. Ekstrak folder `laundry_mobile_autosave` ke `C:\laragon\www\laundry_ni-ki` (atau gunakan folder project hasil ekstrak ini).
2. Jalankan Laragon dengan **Start All**.
3. Buka `http://localhost/phpmyadmin/`.
4. Buat database bernama `laundry_db` jika belum ada.
5. Pilih database `laundry_db`, lalu impor file `database.sql` dari folder project. Jika database sudah berisi data penting, jangan impor ulang tanpa backup karena dapat menimbulkan konflik tabel/data.
6. Buka `http://localhost/laundry_ni-ki/`.

## Instalasi online
Gunakan file hosting di `htdocs` dan jangan menimpa database online. Periksa konfigurasi InfinityFree pada bagian online di `koneksi.php`.

## Catatan penting
- `localStorage` hanya menyimpan draft pada browser dan perangkat yang sama. Data tidak otomatis berpindah dari localhost ke domain atau ke perangkat lain.
- Pesanan baru masuk ke MySQL setelah pelanggan mengirim formulir dan server berhasil menyimpannya.
- Jika akun hosting pernah membagikan file konfigurasi berisi password database, ganti password database melalui panel hosting dan perbarui konfigurasi online di `koneksi.php`.
- Project ini menggunakan `mysqli_stmt::get_result()` pada beberapa halaman; pastikan PHP memiliki ekstensi `mysqlnd` aktif (umumnya tersedia di Laragon).
