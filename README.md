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

Skrip membuka dua jendela terminal terpisah:

- `excel-imports` untuk pemrosesan unggahan Excel.
- `kusuka-enrichment` untuk pencarian dan enrichment NIK KUSUKA.

Validasi lingkungan tanpa membuka worker dapat dilakukan dengan:

```bat
run-workers.bat --check
```

Worker harus tetap berjalan selama aplikasi menerima unggahan. Setelah deployment atau perubahan kode, tutup kedua jendela worker lalu jalankan kembali skrip.

Set `KUSUKA_CHECK_ENABLED=false` di `.env` untuk mematikan pencarian NIK ke API KUSUKA. Submission yang diimpor tetap ditandai selesai, tetapi tidak ada panggilan API maupun cache NIK yang dibuat, dan tombol enrichment ulang di halaman admin tidak memproses apa pun.

## Validasi tautan KELOMPOK_DISULUH

Impor triwulanan `KELOMPOK_DISULUH` memeriksa kolom `link_profil`, `link_pengesahan`, dan `link_piagam` sebelum data disimpan:

- Setiap kolom wajib berisi URL `http://` atau `https://` yang valid.
- Setiap URL harus dapat diakses (status HTTP 2xx/3xx). Request `HEAD` diulang dengan `GET` bila server menolak metode `HEAD`.
- Ketiga tautan pada satu baris tidak boleh sama, dan satu URL hanya boleh dipakai satu kali dalam satu dataset yang diunggah.

Bila salah satu pemeriksaan gagal, seluruh impor ditandai gagal dan pesan error menyebutkan baris serta kolom yang bermasalah. Batas waktu dan konkurensi pemeriksaan dapat diatur melalui `LINK_CHECK_CONNECT_TIMEOUT`, `LINK_CHECK_TIMEOUT`, `LINK_CHECK_CONCURRENCY`, dan `LINK_CHECK_ENABLED` di `.env`.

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
