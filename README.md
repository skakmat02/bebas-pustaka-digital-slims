# Generator Bebas Pustaka Digital (QR Verification)

Plugin SLiMS untuk mengelola pengajuan surat bebas pustaka secara digital. Mahasiswa mengajukan melalui Member Area, petugas memverifikasi pinjaman dan denda, lalu surat PDF yang telah disetujui dapat diunduh dan diperiksa keasliannya melalui QR Code.

- **Versi:** 1.0.0
- **Kompatibilitas:** SLiMS 9.5.1 atau lebih baru
- **Author:** Agus Setyawan
- **Repository:** [github.com/skakmat02/bebas-pustaka-digital-slims](https://github.com/skakmat02/bebas-pustaka-digital-slims)
- **Lisensi:** [GPL-3.0-or-later](LICENSE.md)

## Alur Penggunaan

### Mahasiswa

1. Masuk ke **Member Area OPAC**.
2. Buka tab **Bebas Pustaka**.
3. Tekan **Ajukan Surat Bebas Pustaka**.
4. Pengajuan berstatus **Menunggu Verifikasi** dan belum dapat diunduh.
5. Setelah petugas menyetujui, status berubah menjadi **Disetujui** dan tombol **Unduh Surat PDF** tersedia.
6. Jika ditolak karena masih memiliki tanggungan, mahasiswa menyelesaikannya di perpustakaan kemudian menekan **Ajukan Kembali**.

### Petugas

1. Buka **Membership → Bebas Pustaka Digital**.
2. Cari pengajuan berdasarkan nama, ID anggota, atau nomor surat bila diperlukan.
3. Tekan **Verifikasi** pada pengajuan berstatus menunggu.
4. Modal menampilkan identitas anggota, jumlah pinjaman aktif, dan saldo denda saat ini.
5. Tekan **Verifikasi Sekarang** untuk melakukan pemeriksaan ulang langsung ke database.
6. Sistem menentukan hasil secara otomatis:
   - **Disetujui** jika tidak ada pinjaman aktif dan saldo denda Rp0.
   - **Ditolak** jika masih ada pinjaman atau denda, disertai alasan dan tindak lanjut.

PDF hanya dapat diunduh setelah pengajuan disetujui.

## Fitur

- Integrasi tab **Bebas Pustaka** tanpa mengambil alih route Member Area, sehingga dapat berdampingan dengan plugin lain.
- Antrean pengajuan pada modul Membership.
- Verifikasi dua tahap melalui modal Bootstrap dengan tombol **Batal** dan **Verifikasi Sekarang**.
- Pemeriksaan ulang saat verifikasi, bukan hanya saat halaman dimuat:
  - Pinjaman aktif: `loan.is_lent = 1 AND loan.is_return = 0`.
  - Saldo denda: `SUM(fines.debet - fines.credit)`.
- Penolakan otomatis jika masih terdapat tanggungan dan pengajuan ulang setelah tanggungan diselesaikan.
- Pencarian pengajuan berbasis AJAX.
- Pagination 15 data per halaman agar daftar tidak memanjang tanpa batas.
- Nomor surat tahunan dengan format `PREFIX/0001/TAHUN`.
- Surat PDF A4 dengan identitas anggota, pejabat penandatangan, gambar tanda tangan, dan QR Code.
- Token QR acak 192-bit yang mengarah ke halaman validasi publik.
- Status validasi publik: valid, kedaluwarsa, ditolak/tidak diterbitkan, atau tidak ditemukan.
- Surat lama berstatus `valid` tetap didukung untuk kompatibilitas.
- Migrasi non-destruktif: tabel, kolom, pengaturan, dan riwayat tidak dihapus saat plugin dinonaktifkan atau rollback.

## Setup Surat

Petugas dengan hak tulis Membership dapat membuka tombol **Setup Surat** pada halaman admin untuk menyimpan:

- Alamat perpustakaan.
- Kota penerbitan surat.
- Nama kepala perpustakaan.
- NIP/NIK penandatangan.
- Gambar tanda tangan PNG atau JPG, maksimal 2 MB.

Pengaturan disimpan di tabel `bebas_pustaka_setting`. Gambar tanda tangan disimpan di folder `images/bebas_pustaka/` pada instalasi SLiMS.

Nama lembaga dan subnama lembaga otomatis mengikuti **Library Name** dan **Library Subname** pada pengaturan System SLiMS. Jika tersedia, `library_address` dan `library_city` juga dipakai sebagai nilai awal atau fallback.

## Instalasi dari Paket ZIP

1. Unduh paket rilis `bebas-pustaka-digital-slims-1.0.0.zip`.
2. Ekstrak folder `bebas-pustaka-digital` ke direktori `plugins/` SLiMS.
3. Masuk ke halaman admin SLiMS.
4. Buka **System → Plugins**.
5. Aktifkan **Generator Bebas Pustaka Digital (QR Verification)**.
6. Buka **Membership → Bebas Pustaka Digital → Setup Surat** dan lengkapi data surat.

Paket ZIP distribusi sudah menyertakan TCPDF pada folder `vendor/`, sehingga Composer tidak perlu dijalankan.

## Instalasi dari GitHub

```bash
cd /path/ke/slims/plugins
git clone https://github.com/skakmat02/bebas-pustaka-digital-slims.git bebas-pustaka-digital
cd bebas-pustaka-digital
composer install --no-dev --optimize-autoloader
```

Setelah itu aktifkan plugin melalui **System → Plugins**.

## Memperbarui Plugin

1. Cadangkan database dan folder plugin.
2. Ganti berkas plugin dengan versi terbaru atau jalankan `git pull`.
3. Jika instalasi berasal dari GitHub, jalankan `composer install --no-dev --optimize-autoloader`.
4. Nonaktifkan lalu aktifkan kembali plugin agar migrasi baru dijalankan.

Data lama tetap dipertahankan karena method rollback migrasi tidak menghapus tabel atau kolom plugin.

## Konfigurasi Lanjutan

Sebagian besar pengaturan dilakukan melalui modal **Setup Surat**. Berkas `config.php` menjadi fallback untuk:

- URL publik OPAC (`public_base_url`).
- Identitas lembaga jika pengaturan SLiMS tidak tersedia.
- Jabatan penandatangan.
- Awalan nomor surat.
- Logo dan tanda tangan berbasis path file.
- Masa berlaku surat.

Jika SLiMS berada di balik reverse proxy atau QR menghasilkan domain yang salah, isi:

```php
'public_base_url' => 'https://digilib.example.ac.id',
```

URL harus menggunakan alamat OPAC publik dan tidak perlu diakhiri garis miring.

## Tabel Database

Plugin membuat tabel berikut:

- `bebas_pustaka_certificate` — pengajuan, hasil verifikasi, nomor surat, token, dan riwayat status.
- `bebas_pustaka_setting` — pengaturan surat dari modal Setup.

Status workflow:

- `pending` — menunggu pemeriksaan petugas.
- `approved` — disetujui dan PDF tersedia.
- `rejected` — ditolak karena masih memiliki tanggungan.

## Keamanan

- Token verifikasi dibuat menggunakan `random_bytes()`.
- Aksi pengajuan, verifikasi, dan setup dilindungi token CSRF sesi.
- Query yang menerima input menggunakan prepared statement.
- Verifikasi petugas memeriksa database kembali saat keputusan diproses.
- Upload tanda tangan dibatasi pada PNG/JPG maksimal 2 MB dan diperiksa sebagai gambar.
- Halaman validasi publik hanya menampilkan identitas minimum yang diperlukan.
- Hak baca dan tulis mengikuti privilege modul Membership SLiMS.

## Pemecahan Masalah

### Menu admin menampilkan “tidak diizinkan”

Pastikan akun memiliki hak baca/tulis modul Membership. Setelah mengganti berkas plugin, logout dan login kembali untuk menyegarkan sesi.

### Tombol Bebas Pustaka tidak muncul

Pastikan plugin aktif dan template OPAC memuat variabel JavaScript standar SLiMS. Bersihkan cache browser setelah pembaruan.

### QR hanya berisi `/index.php`

Isi `public_base_url` pada `config.php` dengan URL OPAC lengkap dan unduh ulang PDF.

### Setup atau migrasi baru belum tersedia

Nonaktifkan lalu aktifkan kembali plugin melalui **System → Plugins**. Migrasi aman dijalankan ulang dan tidak menghapus data yang sudah ada.

### Gambar tanda tangan gagal diunggah

Pastikan web server memiliki izin menulis ke direktori `images/` SLiMS dan ukuran berkas tidak melebihi 2 MB.
