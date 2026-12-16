# LOVRA Dashboard

Dashboard LOVRA sudah disusun dengan HTML, CSS, dan JavaScript terpisah.

- `Index.php`: halaman utama dashboard (dilindungi sesi login).
- `login.html`: halaman login akun LOVRA.
- `assets/css/style.css`: seluruh stylesheet utama.
- `assets/js/config.js`: konfigurasi API dan state aplikasi.
- `assets/js/api.js`: fungsi GET/POST API.
- `assets/js/auth.js`: autentikasi login, logout, dan penjaga sesi.
- `assets/js/chart-utils.js`: fungsi umum untuk menggambar grafik.
- `assets/js/dashboard.js`: kartu sensor dan grafik dashboard.
- `assets/js/monitoring.js`: detail seluruh sensor (`sensors`) dan aktuator (`actuators`).
- `assets/js/history.js`: grafik, tabel, filter periode & sensor, dan ekspor CSV.
- `assets/js/alerts.js`: alert, penyelesaian alert, dan modal notifikasi.
- `assets/js/settings.js`: pengaturan batas parameter global dan per sensor.
- `assets/js/account.js`: profil pengguna login, daftar perangkat, dan log notifikasi.
- `assets/js/navigation.js`: navigasi menu.
- `assets/js/app.js`: inisialisasi dan pembaruan otomatis.

API PHP berada di folder `api/`. Database MySQL menggunakan nama `lovra` sesuai `lovra.sql`.

Jalankan melalui XAMPP: aktifkan Apache dan MySQL, impor `lovra.sql` ke database `lovra`, lalu buka `http://localhost/TA_GPT/Index.php`. Jangan mengimpor ulang `lovra.sql` jika database sudah berisi data penting.
