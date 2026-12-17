# Panduan Pengguna Viewer PRADATA-MQ

Gunakan akun Viewer untuk menelusuri dan mengekspor laporan bulanan suatu **Satker** (satuan kerja pelapor). Dashboard mengelompokkan laporan berdasarkan Satker, sedangkan menu **Data Bulanan** memungkinkan Anda memilih periode dan tabel. Tangkapan layar yang menampilkan data dalam panduan ini menggunakan contoh data.

- [Masuk](#masuk)
- [Menelusuri laporan melalui dashboard](#menelusuri-laporan-melalui-dashboard)
- [Mencari laporan menggunakan filter](#mencari-laporan-menggunakan-filter)
- [Memilih dan membaca tabel](#memilih-dan-membaca-tabel)
- [Mengunduh tabel dalam format Excel](#mengunduh-tabel-dalam-format-excel)
- [Menggunakan menu pada ponsel](#menggunakan-menu-pada-ponsel)
- [Memverifikasi akses Viewer](#memverifikasi-akses-viewer)
- [Keluar](#keluar)

## Masuk

1. Buka alamat PRADATA-MQ yang disediakan oleh organisasi Anda. Instalasi lokal yang digunakan dalam panduan ini adalah [http://127.0.0.1:8002](http://127.0.0.1:8002).
2. Masukkan alamat email pada kolom **Alamat email** dan kata sandi pada kolom **Kata sandi**.
3. Jika ingin mempertahankan sesi masuk pada perangkat pribadi, pilih **Ingat saya di perangkat ini**.
4. Klik **Masuk ke PRADATA-MQ**. Setelah berhasil masuk, Anda akan melihat **Dashboard** serta keterangan **Viewer** di bawah nama Anda pada menu samping.

![Formulir masuk dengan kolom email, kata sandi, dan tombol Masuk ke PRADATA-MQ](../images/viewer/01-login.png)

Jika muncul pesan **Email, kata sandi, atau status akun tidak valid**, periksa kembali email dan kata sandi. Apabila pesan tersebut masih muncul, mintalah administrator untuk memastikan akun Anda aktif.

## Menelusuri laporan melalui dashboard

1. Buka **Dashboard** pada menu samping. Temukan bagian untuk **PUSLUH**, **PUSLAT**, **PUSDIK**, atau **PUSSS**.
2. Baca **Periode** dalam format bulan dan tahun. Sebagai contoh, **11/2026** berarti November 2026. **Waktu upload** menunjukkan waktu file dikirim. Periode pelaporan terbaru ditampilkan terlebih dahulu.
3. Jika suatu bagian menampilkan **Belum ada data bulanan yang berhasil masuk ke database**, berarti Satker tersebut belum memiliki laporan bulanan yang berhasil diimpor.

![Dashboard Viewer dengan empat bagian Satker yang belum memiliki laporan hasil impor](../images/viewer/02-dashboard-empty.png)

4. Jika terdapat nomor halaman atau tombol panah di bawah bagian Satker, gunakan navigasi tersebut untuk menemukan laporan periode sebelumnya. Setiap Satker menampilkan hingga 10 entri per halaman dan memiliki navigasi halaman masing-masing.

![Dashboard Viewer dengan laporan bulanan dan tautan Lihat untuk PUSLUH dan PUSLAT](../images/viewer/05-dashboard-with-reports.png)

![Halaman kedua bagian PUSLAT pada dashboard yang menampilkan laporan periode sebelumnya](../images/viewer/06-dashboard-older-reports.png)

5. Klik **Lihat** di samping periode yang diinginkan. Jika kolom **Aksi** tidak terlihat, geser tabel Satker ke kanan untuk menemukannya. Halaman **Data Bulanan** akan terbuka dengan Satker dan periode tersebut telah dipilih serta menampilkan tabel pertama. Gulir halaman ke bagian **Pilih tabel data** untuk memeriksa kode Satker, periode pelaporan, dan versi template.

![Laporan PUSLAT November 2026 yang dibuka melalui dashboard, dengan tabel pertama dan rincian data duplikat](../images/viewer/07-dashboard-report-and-duplicates.png)

## Mencari laporan menggunakan filter

1. Klik **Data Bulanan** pada bagian **Pelaporan** di menu samping.
2. Pada **Penelusuran data bulanan**, pilih satuan kerja pelapor melalui kolom **Satker**. Tunggu hingga pilihan **Tahun** dimuat. Pilih tahun, tunggu hingga pilihan **Bulan** dimuat, kemudian pilih bulan.

![Halaman Data Bulanan sebelum Satker, tahun, atau bulan dipilih](../images/viewer/03-monthly-data-filters.png)

3. Klik **Tampilkan data**. Aplikasi menampilkan laporan beserta tabel pertamanya. Jika data untuk Satker dan periode yang sama diimpor lebih dari satu kali, aplikasi menampilkan hasil impor terbaru yang berhasil.

![PUSLAT, tahun 2026, dan bulan November telah dipilih sebelum filter diterapkan](../images/viewer/08-monthly-period-selected.png)

4. Untuk beralih ke Satker lain, pilih Satker tersebut, kemudian pilih kembali tahun dan bulan. Untuk memulai dari awal, klik **Reset filter**. Tindakan ini mengosongkan pilihan Satker, tahun, bulan, serta laporan yang ditampilkan.

Daftar tahun dan bulan didasarkan pada hasil impor yang berhasil. Jika daftar tahun hanya menampilkan **Pilih tahun**, Satker yang dipilih belum memiliki data bulanan yang berhasil diimpor. Jika bulan tertentu tidak tersedia, pastikan Anda telah memilih Satker dan tahun yang sesuai. Apabila laporan masih belum ditemukan, tanyakan kepada operator pelaporan apakah laporan tersebut telah diimpor. Jika aplikasi menyatakan bahwa pilihan periode tidak dapat dimuat, pilih kembali Satker atau tahun sesuai petunjuk yang ditampilkan.

![PUSDIK dipilih, tetapi kolom Tahun hanya menampilkan pilihan awal karena belum ada periode yang berhasil diimpor](../images/viewer/04-no-periods-for-satker.png)

## Memilih dan membaca tabel

1. Pada **Pilih tabel data**, pilih **Nama tabel**. Klik **Tampilkan tabel** untuk menerapkan pilihan tersebut. Pastikan judul di bawah kolom pemilihan sesuai dengan tabel yang Anda pilih.

![Tabel lain dipilih pada Nama tabel sebelum tombol Tampilkan tabel diklik](../images/viewer/09-table-selected.png)

2. Baca **Nilai** untuk mengetahui apa yang diukur oleh setiap sel dan **Kategori**, apabila ditampilkan, untuk memahami pengelompokan kolom. Untuk menemukan suatu nilai, perhatikan label baris di sebelah kiri dan judul kolom di atas sel tersebut. Jika tabel memiliki judul kolom bertingkat, baca setiap judul dari atas ke bawah.

![Contoh tabel yang dipilih menampilkan jumlah peserta berdasarkan kelas dan gelombang pelatihan](../images/viewer/10-selected-table-results.png)

3. Jika tabel lebih lebar daripada layar, geser secara horizontal di dalam tabel. Pada perangkat layar sentuh, usap ke kiri atau ke kanan di dalam tabel. Jika tabel memiliki lebih dari 50 baris, gunakan nomor halaman atau tombol panah di bawahnya untuk melihat baris lainnya pada tabel yang sama.

![Tabel digeser ke kanan dengan nomor halaman dan tombol panah ke halaman berikutnya di bagian bawah](../images/viewer/11-table-pagination-and-scroll.png)

4. Jika suatu sel menampilkan **Duplikat**, berarti lebih dari satu baris dalam workbook yang diunggah dipetakan ke sel tersebut. Lihat **Data duplikat** di bawah tabel dan catat label baris, kategori, serta nomor baris pada Excel sumber. Sampaikan rincian tersebut kepada operator pelaporan apabila data sumber perlu diperbaiki. Tabel pertama PUSLAT pada [contoh dashboard](#menelusuri-laporan-melalui-dashboard) menampilkan pesan ini.
5. Jika muncul **Tabel ini tidak memiliki baris data**, berarti laporan tersedia, tetapi tabel yang dipilih tidak memiliki baris data. Coba pilih tabel lain pada **Nama tabel** atau pilih periode pelaporan yang berbeda.

![Periode pelaporan yang telah diimpor dengan tabel terpilih yang tidak memiliki baris data](../images/viewer/13-table-with-no-rows.png)

## Mengunduh tabel dalam format Excel

1. Periksa Satker dan periode pada **Pilih tabel data**, kemudian pastikan judul tabel yang ditampilkan sudah sesuai. Jika baru saja mengubah **Nama tabel**, klik **Tampilkan tabel** terlebih dahulu.
2. Klik **Export ke Excel**. File unduhan mencakup seluruh baris dari tabel yang ditampilkan, meskipun Anda sedang berada pada halaman kedua atau halaman berikutnya. Untuk mengunduh tabel lain pada periode yang sama, pilih dan tampilkan tabel tersebut, kemudian ekspor secara terpisah.

![Halaman kedua tabel bulanan dengan tombol Export ke Excel di atas hasil data](../images/viewer/12-table-page-two-and-export.png)

3. Buka daftar unduhan pada browser dan pilih file **.xlsx**. Nama file mencakup kode Satker, tahun, bulan, dan kode worksheet. Sebagai contoh, `PRADATA-MQ-Bulanan-PUSLAT-2026-11-DATA_02.xlsx` merupakan tabel contoh kedua untuk PUSLAT pada November 2026.
4. Pada Excel, periksa judul tabel dan **Periode** di bagian atas worksheet. Jika tabel mengandung data duplikat, buka tab **Keterangan** pada workbook (atau **Keterangan Duplikat** apabila worksheet utama sudah menggunakan nama **Keterangan**) untuk mengetahui nomor baris pada data sumber.

## Menggunakan menu pada ponsel

1. Ketuk tombol ☰ **Buka navigasi** di samping judul halaman.
2. Ketuk **Dashboard** atau **Data Bulanan**. Untuk menutup menu dan tetap berada pada halaman yang sama, ketuk area gelap di luar menu.

![Menu navigasi pada ponsel yang menampilkan Dashboard dan Data Bulanan](../images/viewer/14-mobile-navigation.png)

## Memverifikasi akses Viewer

1. Saat masih dalam keadaan masuk, tambahkan `/viewer-area` pada alamat PRADATA-MQ organisasi Anda. Untuk instalasi lokal, buka [http://127.0.0.1:8002/viewer-area](http://127.0.0.1:8002/viewer-area).
2. Pastikan **Area Viewer** dan pesan **Akses terverifikasi** ditampilkan. Kembali ke **Dashboard** atau **Data Bulanan** melalui menu samping.

![Area Viewer yang menampilkan pesan Akses terverifikasi](../images/viewer/15-viewer-area.png)

Hak akses Viewer mencakup penelusuran dan ekspor laporan bulanan. PRADATA-MQ membatasi pelaporan triwulanan, pengunduhan template, pengunggahan data, serta administrasi sistem hanya untuk role lain yang berwenang. Jika Anda membuka tautan ke salah satu area tersebut dan muncul pesan **403 Forbidden**, kembali ke **Data Bulanan**.

## Keluar

1. Klik **Keluar** di pojok kanan atas.
2. Halaman masuk akan ditampilkan kembali. Jika menggunakan perangkat bersama, pastikan Anda keluar dari aplikasi sebelum menutup browser.

![Halaman masuk PRADATA-MQ setelah pengguna keluar](../images/viewer/16-signed-out.png)
