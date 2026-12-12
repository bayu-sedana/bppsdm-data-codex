# PRADATA-MQ

PRADATA-MQ adalah aplikasi Laravel untuk pengelolaan data bulanan dan triwulanan BPPSDM KP, termasuk validasi template Excel, enrichment NIK melalui API KUSUKA, ekspor data, dan Outbound API bagi sistem eksternal.

## Kebutuhan sistem

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- MySQL
- Ekstensi PHP yang dibutuhkan Laravel, MySQL, ZIP, dan spreadsheet
- Laragon direkomendasikan untuk Windows 11

## Instalasi

```bat
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

Atur koneksi database serta kredensial `KUSUKA_API_USERNAME` dan `KUSUKA_API_PASSWORD` di `.env`. Outbound API menggunakan `APP_KEY` sebagai kunci JWT secara default. Untuk memisahkan kunci integrasi, isi `OUTBOUND_API_JWT_SECRET` dengan nilai acak minimal 32 byte.

## Worker antrean di Laragon

Pastikan `QUEUE_CONNECTION=database`, kemudian jalankan dari Terminal Laragon:

```bat
run-workers.bat
```

Skrip membuka tiga jendela terminal terpisah:

- `excel-imports` untuk pemrosesan unggahan Excel. Worker ini dijalankan dengan `memory_limit=2048M` karena berkas triwulanan besar membutuhkan memori lebih dari satu gigabyte saat dibaca.
- `kusuka-enrichment` untuk pencarian dan enrichment NIK KUSUKA.
- `link-checks` untuk pemeriksaan keterjangkauan tautan setelah impor selesai.

Validasi lingkungan tanpa membuka worker dapat dilakukan dengan:

```bat
run-workers.bat --check
```

Worker harus tetap berjalan selama aplikasi menerima unggahan. Setelah deployment atau perubahan kode, tutup ketiga jendela worker lalu jalankan kembali skrip.

Set `KUSUKA_CHECK_ENABLED=false` di `.env` untuk mematikan pencarian NIK ke API KUSUKA. Submission yang diimpor tetap ditandai selesai, tetapi tidak ada panggilan API maupun cache NIK yang dibuat, dan tombol enrichment ulang di halaman admin tidak memproses apa pun.

### Batas waktu job dan `retry_after`

`DB_QUEUE_RETRY_AFTER` harus lebih besar daripada timeout job terpanjang. Bila tidak, job yang masih berjalan dianggap kedaluwarsa dan worker lain dapat mengambil pekerjaan yang sama sehingga satu berkas diproses dua kali.

| Job | Timeout | Sumber |
|---|---|---|
| `ImportQuarterlyExcelJob` | 1800 detik | `IMPORT_TIMEOUT` |
| `ImportMonthlyExcelJob` | 1800 detik | `IMPORT_TIMEOUT` |
| `CheckQuarterlyLinksJob` | 120 detik | anggaran kerja `LINK_CHECK_TIME_BUDGET` |
| `EnrichKusukaNikJob` | 75 detik | bawaan job |

Nilai bawaan `.env.example` adalah `DB_QUEUE_RETRY_AFTER=3600`, jadi `IMPORT_TIMEOUT` tidak boleh dinaikkan melewati nilai itu.

## Batas ukuran unggahan

PHP menolak permintaan yang lebih besar dari `post_max_size` sebelum aplikasi sempat memvalidasi berkas. Karena itu batas PHP harus selalu lebih tinggi daripada batas aplikasi yang tersimpan di `config/upload.php`.

| Berkas | Batas aplikasi | Variabel `.env` |
|---|---|---|
| Data triwulanan | 50 MB | `UPLOAD_QUARTERLY_MAX_MB` |
| Data bulanan | 50 MB | `UPLOAD_MONTHLY_MAX_MB` |
| Template triwulanan | 50 MB | `UPLOAD_QUARTERLY_TEMPLATE_MAX_MB` |
| Template bulanan | 30 MB | `UPLOAD_MONTHLY_TEMPLATE_MAX_MB` |
| Master wilayah (CSV) | 20 MB | `UPLOAD_WILAYAH_MAX_MB` |

Nilai PHP yang harus tersedia:

```ini
upload_max_filesize = 64M
post_max_size = 80M
memory_limit = 256M
max_input_time = 300
max_execution_time = 300
```

Nilai tersebut sudah disertakan di `public/.user.ini` untuk PHP-FPM/CGI dan di `public/.htaccess` untuk Apache dengan mod_php, termasuk Laragon. Pada Laragon, pastikan `AllowOverride` mengizinkan `Options` agar blok `php_value` dibaca; bila hosting menolak `php_value`, hapus blok tersebut dan atur langsung di `php.ini`.

Untuk WSL/Ubuntu, perintah `php artisan serve` proyek ini menjalankan proses server dengan `upload_max_filesize=64M` dan `post_max_size=80M`. `composer run dev` memakai perintah yang sama. Pengaturan ini diterapkan pada proses web anak karena opsi `php -d ... artisan serve` saja tidak diteruskan oleh Laravel. Konfigurasi PHP global dan worker tidak berubah.

Setelah memperbarui kode, hentikan server lama dengan Ctrl+C, kemudian jalankan kembali:

```bash
php artisan serve
```

Jika ingin mengatur batas PHP CLI secara global, cari berkas aktif dengan:

```bash
php --ini
```

Pada lingkungan WSL saat ini, berkasnya adalah `/etc/php/8.5/cli/php.ini`; versi PHP lain memiliki direktori berbeda. Edit menggunakan `sudoedit`, atur `upload_max_filesize = 64M` dan `post_max_size = 80M`, lalu restart proses server. Verifikasi konfigurasi global dengan:

```bash
php -r 'echo "upload_max_filesize=", ini_get("upload_max_filesize"), PHP_EOL, "post_max_size=", ini_get("post_max_size"), PHP_EOL;'
```

Pemeriksaan CLI biasa menampilkan konfigurasi global; override 64M/80M proyek hanya berlaku pada proses web yang dijalankan Artisan.

Request yang melebihi `post_max_size` dikembalikan ke formulir asal dengan penanda `upload_error=post_too_large`. Pesan menyebut batas request PHP yang aktif dan batas berkas aplikasi secara terpisah. Jika batas PHP belum mendukung batas aplikasi, pengguna diarahkan menghubungi administrator. Permintaan JSON menerima status `413` dengan pesan yang sama.

### Membaca berkas Excel besar

PhpSpreadsheet membatasi ukuran satu anggota zip di dalam berkas menjadi seperempat `memory_limit`, sehingga berkas 13 MB dengan `sheet1.xml` 37 MB gagal dibaca walaupun batas unggah sudah dinaikkan. `App\Services\SpreadsheetWorkbookLoader` menetapkan batas itu secara eksplisit dari `IMPORT_MAX_MEMBER_BYTES` (bawaan 512 MB).

Batas dekompresi bukan satu-satunya kebutuhan. Berkas 28 ribu baris memerlukan sekitar 537 MB memori hanya untuk `load()`, jadi worker impor harus berjalan dengan `memory_limit` minimal 2048M. Pada Laragon nilai itu sudah diset di `run-workers.bat`; untuk `php.ini` CLI naikkan `memory_limit` ke `2048M`.

Bila batas terlampaui, submission ditandai gagal dengan pesan yang menyebut ukuran bagian berkas dan batasnya, bukan pesan zip mentah.

## Baris gagal validasi dan berkas kerja Excel

Impor triwulanan memakai prinsip all-or-nothing: bila ada satu baris yang tidak lolos validasi, tidak ada data yang disimpan. Sebelumnya proses berhenti pada kesalahan pertama sehingga pengguna harus mengunggah berulang kali. Sekarang seluruh baris diperiksa dan setiap kesalahan dikumpulkan per baris.

Rambu yang diperiksa untuk setiap baris:

- NIK wajib tepat 16 digit angka setelah karakter kutip dan spasi tak terlihat di awal nilai dibuang.
- Hierarki wilayah harus sesuai `master_wilayahs`.
- Nilai kolom yang punya referensi pada template aktif harus terdaftar, misalnya `kelamin_ketua_kelompok`. Perbandingan tidak peka huruf besar/kecil, dan kolom wilayah dikecualikan karena hierarki master wilayah sudah menjadi acuannya.
- Kolom tautan wajib berisi URL `http://` atau `https://` yang valid, tidak boleh sama dalam satu baris, dan tidak boleh dipakai lebih dari sekali dalam satu dataset.

Kesalahan satu baris digabung dengan pemisah garis vertikal, misalnya:

```
kolom nik_ketua_kelompok: NIK wajib tepat 16 digit angka | kolom kelamin_ketua_kelompok: nilai 'Entah' tidak terdaftar pada referensi
```

Nilai mentah setiap baris diperiksa disimpan di tabel `quarterly_import_rows`. Baris yang lolos ditandai `gagal_import = null`, sehingga berkas kerja dapat memuat seluruh data asli. Setelah impor berhasil, tabel penampung dibersihkan.

Pada halaman unggah triwulanan muncul tombol **Unduh berkas kerja (Excel)** ketika ada baris yang gagal. Berkas itu memakai tata letak yang sama seperti template, ditambah kolom `gagal_import` di kolom ke-25 yang hanya terisi pada baris bermasalah.

Berkas kerja dapat langsung diperbaiki lalu diunggah kembali. Kolom `gagal_import` diabaikan importer karena berada di luar jumlah kolom baku, sehingga putaran perbaikan bisa diulang sampai semua baris berhasil. Semua sel ditulis sebagai teks, jadi NIK dan nomor telepon tidak berubah menjadi notasi ilmiah.

### Progres pemeriksaan

Selama validasi berjalan, jumlah baris yang diperiksa ditulis ke `processed_rows` setiap `IMPORT_PROGRESS_INTERVAL` baris (bawaan 250). Jumlah perkiraan baris diisi ke `total_rows` sebelum loop dimulai, sehingga halaman dapat menampilkan `x dari y baris diperiksa` selagi worker bekerja.

| Keadaan | Tampilan |
|---|---|
| Sedang membaca berkas | `Membaca berkas, jumlah baris belum diketahui.` |
| Sedang diperiksa atau gagal | `x dari y baris diperiksa` |
| Berhasil | `y baris selesai` |

Karena penyegaran otomatis tidak dipakai, angka ini diperbarui setiap kali tombol **Cek status** ditekan. Untuk impor yang gagal, `processed_rows` tetap berisi jumlah baris yang diperiksa, bukan nol, sehingga pengguna tahu pemeriksaan sudah selesai dan berkas kerja sudah tersedia.

Kesalahan struktural (nama sheet salah, header bergeser, baris 3 tidak kosong) tidak menghasilkan berkas kerja karena tidak terikat pada baris data tertentu. Kesalahan itu tetap muncul pada kolom keterangan di riwayat unggahan.

## Validasi tautan KELOMPOK_DISULUH

Impor triwulanan `KELOMPOK_DISULUH` memeriksa kolom `link_profil`, `link_pengesahan`, dan `link_piagam` dalam dua tahap.

Tahap pertama berjalan di dalam job impor dan hanya memakai pemeriksaan lokal:

- Setiap kolom wajib berisi URL `http://` atau `https://` yang valid.
- Ketiga tautan pada satu baris tidak boleh sama, dan satu URL hanya boleh dipakai satu kali dalam satu dataset yang diunggah.

Bila salah satu pemeriksaan ini gagal, seluruh impor ditandai gagal dan pesan error menyebutkan baris serta kolom yang bermasalah. Satu sel yang berisi beberapa URL dipisah koma juga ditolak di tahap ini.

Tahap kedua berjalan di job `CheckQuarterlyLinksJob` pada queue `link-checks` setelah impor berhasil. Job ini membaca ulang data dari tabel, bukan dari berkas Excel, lalu memeriksa setiap URL dengan `HEAD` dan mengulangnya dengan `GET` bila server menolak `HEAD`. Hasilnya disimpan terpisah dari status impor:

- `link_check_status` pada `quarterly_submissions`: `pending`, `processing`, `completed`, atau `failed`.
- Rincian tautan bermasalah pada tabel `quarterly_link_failures`.

Posisi pemeriksaan disimpan di `link_check_cursor`, sehingga job dapat dilanjutkan setelah `release()` dan aman dijalankan ulang. Pada halaman unggah triwulanan tersedia tombol **Periksa ulang tautan** yang mengulang pemeriksaan dari awal.

Pemeriksaan dapat diatur melalui `LINK_CHECK_ENABLED`, `LINK_CHECK_CONNECT_TIMEOUT`, `LINK_CHECK_TIMEOUT`, `LINK_CHECK_CONCURRENCY`, `LINK_CHECK_CHUNK_SIZE`, dan `LINK_CHECK_TIME_BUDGET`. Dengan 85 ribu tautan dan konkurensi 10, pemeriksaan dapat berjalan puluhan menit; itulah sebabnya pekerjaan ini dipisahkan dari impor.

## Outbound API

Buat kredensial klien melalui menu admin **Klien API**. Login menggunakan:

```bash
curl -X POST http://pradata-mq.test/api/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"username":"USERNAME","password":"PASSWORD"}'
```

Gunakan token respons sebagai Bearer Token:

```bash
curl "http://pradata-mq.test/api/v1/triwulan/available?tahun=2026" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN"

curl "http://pradata-mq.test/api/v1/triwulan/data?nama_data=MASYARAKAT_DILATIH&triwulan=1&tahun=2026&page=1&limit=100" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN"
```

Nilai `nama_data` yang didukung adalah `KELOMPOK_DISULUH`, `MASYARAKAT_DILATIH`, dan `PESERTA_DIDIK`. Nilai `limit` maksimum adalah 1000.

## Pengujian

```bat
php artisan test
```

Suite pengujian mencakup manajemen template, impor background, validasi wilayah, enrichment KUSUKA, ekspor web, otorisasi, serta Outbound API.
