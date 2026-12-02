# Generator Bebas Pustaka Digital (QR Verification)

**Author:** Agus Setyawan  
**Repository:** https://github.com/skakmat02/bebas-pustaka-digital-slims

Plugin untuk SLiMS 9.5.1 ke atas yang memeriksa tanggungan anggota, menerbitkan surat PDF, dan menyediakan validasi publik melalui QR Code unik.

Versi saat ini: **1.0.0**.

## Fitur

- Mahasiswa mengajukan surat melalui tombol **Bebas Pustaka** pada Member Area OPAC.
- Pengajuan masuk ke antrean **Membership → Bebas Pustaka Digital** untuk diverifikasi petugas.
- Saat verifikasi, sistem memeriksa ulang pinjaman aktif (`loan.is_lent = 1 AND loan.is_return = 0`) dan saldo denda (`SUM(fines.debet - fines.credit)`).
- Pengajuan bersih disetujui dan PDF dapat diunduh mahasiswa; pengajuan dengan tanggungan ditolak dan dapat diajukan ulang setelah diselesaikan.
- Nomor surat tahunan, PDF A4, tanda tangan elektronik/gambar opsional, dan QR Code.
- Halaman validasi publik dengan status valid, dicabut, kedaluwarsa, atau tidak ditemukan.
- Identitas utama surat otomatis mengikuti **Library Name** dan **Library Subname** dari pengaturan SLiMS.
- Admin menyediakan pencarian pengajuan, pagination 15 data per halaman, dan verifikasi dua tahap melalui modal.
- Modal **Setup Surat** menyimpan alamat, kota, nama kepala perpustakaan, NIP/NIK, serta gambar tanda tangan ke database/plugin storage.
- Migrasi bersifat non-destruktif: tabel, kolom, dan riwayat pengajuan tidak dihapus ketika plugin dinonaktifkan atau di-rollback.

## Instalasi

1. Salin folder `bebas-pustaka-digital` ke folder `plugins/` instalasi SLiMS.
2. Jalankan `composer install --no-dev --optimize-autoloader` di folder plugin jika folder `vendor/` tidak disertakan.
3. Masuk ke **System → Plugins**, lalu aktifkan plugin. Migrasi tabel dijalankan oleh pengelola plugin SLiMS.
4. Sesuaikan identitas surat pada `config.php`.
5. Pastikan URL OPAC memakai HTTPS agar QR mengarah ke alamat publik yang benar.

## Konfigurasi

Ubah `config.php` untuk nama lembaga, alamat, kota, pejabat penandatangan, logo, gambar tanda tangan, awalan nomor surat, serta masa berlaku. Logo dan tanda tangan disarankan PNG/JPG dengan path absolut berbasis `__DIR__`. Bila SLiMS berada di balik proxy atau `SWB` berupa path relatif, isi `public_base_url` dengan URL OPAC lengkap, misalnya `https://digilib.upnjatim.ac.id`.

## Catatan keamanan

- Token QR dibuat dengan `random_bytes()` (192 bit).
- Semua perubahan status menggunakan POST dan token CSRF sesi.
- Query menerima input melalui prepared statement.
- Halaman validasi hanya menampilkan identitas minimum yang diperlukan.

Lisensi: GPL-3.0-or-later.
