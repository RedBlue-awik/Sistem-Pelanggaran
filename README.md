# Sistem Pelanggaran (SisPelang)

Deskripsi singkat

- SisPelang adalah aplikasi manajemen pelanggaran sekolah dengan 3 jenis akun: Admin, Guru, dan Siswa.
- Tujuan: memudahkan pelaporan pelanggaran, pengelolaan poin siswa, dan pengaturan hak akses per peran.

Fitur utama

- Autentikasi dengan 3 role: Admin, Guru, Siswa.
- Guru dapat melaporkan pelanggaran siswa melalui formulir pelaporan.
- Setiap siswa memiliki 100 poin awal; poin berkurang sesuai bobot pelanggaran.
- Admin dapat mengatur hak akses (role permissions), mengelola pengguna, dan menetapkan bobot poin untuk setiap jenis pelanggaran.
- Siswa dapat melihat profil, sisa poin, dan riwayat pelanggaran diri sendiri.

Alur poin

- Inisialisasi: setiap siswa mulai dengan 100 poin.
- Ketika Guru melaporkan pelanggaran, admin/aturan menentukan berapa poin yang dikurangi.

Peran dan hak akses (ringkas)

- Admin:
  - Kelola pengguna (buat/edit/hapus akun).
  - Atur hak akses role (tetapkan apa yang boleh dilakukan Guru vs Siswa).
  - Definisikan jenis pelanggaran dan bobot poin.
  - Lihat seluruh laporan dan statistik.
- Guru:
  - Buat laporan pelanggaran.
  - Lihat daftar siswa dan riwayat pelanggaran yang relevan.
  - Tidak boleh mengubah pengaturan role (kecuali diberi izin).
- Siswa:
  - Lihat sisa poin dan riwayat pelanggaran sendiri.
  - Tidak dapat membuat laporan pelanggaran (kecuali fitur pelapor anonim/masyarakat diaktifkan oleh admin).

Antarmuka / Halaman utama

- Login
- Dashboard 
- Daftar siswa & Lapor siswa (role Siswa tidak bisa melapor)
- Pengaturan (role & permission) — untuk Admin
- Laporan & Statistik

Petunjuk singkat menjalankan lokal (XAMPP)

1. Pastikan XAMPP dan PHP terpasang.
2. Salin kode ke folder: c:\xampp\htdocs\sisplang
3. Buat database MySQL, import struktur tabel sesuai model data.
4. Sesuaikan konfigurasi koneksi database (file config) dengan kredensial lokal.
5. Jalankan aplikasi lewat browser: http://localhost/sisplang

Kontak & Lisensi

- RedBlue-awik & MIT