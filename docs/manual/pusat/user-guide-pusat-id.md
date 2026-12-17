# Panduan Pengguna Pusat PRADATA-MQ

Gunakan panduan ini untuk mengirimkan laporan bulanan dan triwulanan, memperbaiki kesalahan impor Excel, serta mengekspor data satuan kerja pelapor Anda. PRADATA-MQ menyebut satuan kerja pelapor sebagai **Satker**. Akun Anda menentukan Satker yang dapat Anda kelola. Sebagian besar tangkapan layar menampilkan PUSLAT dan menggunakan contoh data. Satker Anda mungkin memiliki dataset, template, dan nama tabel yang berbeda.

- [Masuk dan memeriksa dashboard](#masuk-dan-memeriksa-dashboard)
- [Mengirim laporan bulanan](#mengirim-laporan-bulanan)
- [Melihat dan mengekspor data bulanan](#melihat-dan-mengekspor-data-bulanan)
- [Mengirim laporan triwulanan](#mengirim-laporan-triwulanan)
- [Memeriksa tautan setelah impor triwulanan](#memeriksa-tautan-setelah-impor-triwulanan)
- [Melihat dan mengekspor data triwulanan](#melihat-dan-mengekspor-data-triwulanan)
- [Memverifikasi akses Pusat dan keluar](#memverifikasi-akses-pusat-dan-keluar)

## Masuk dan memeriksa dashboard

1. Buka alamat PRADATA-MQ yang disediakan oleh organisasi Anda.
2. Masukkan email pada kolom **Alamat email** dan kata sandi pada kolom **Kata sandi**. Jika menggunakan perangkat pribadi, Anda dapat memilih **Ingat saya di perangkat ini** agar sesi masuk tetap aktif.
3. Klik **Masuk ke PRADATA-MQ**. Jika muncul pesan kesalahan, periksa kembali email dan kata sandi. Apabila masih tidak dapat masuk, mintalah administrator untuk memastikan akun Anda aktif.

![Formulir masuk PRADATA-MQ](../images/pusat/01-login.png)

4. Pada **Dashboard**, periksa Satker Anda dan sepuluh unggahan terbaru untuk masing-masing jenis laporan. Pada **Status impor**, **Menunggu** berarti masuk dalam antrean, **Diproses** berarti sedang diproses, **Berhasil** berarti data telah berhasil diimpor, dan **Gagal** berarti proses impor tidak berhasil. Periksa **Baris / progres** dan **Keterangan** untuk mengetahui jumlah data, perkembangan proses, dan kesalahan yang terjadi.
5. Riwayat triwulanan juga menampilkan **Enrichment** untuk pemrosesan pencarian data KUSUKA serta **Tautan** untuk pemeriksaan tautan. Geser tabel secara horizontal untuk melihat kolom yang belum terlihat.
6. Klik **Manajemen Data Bulanan** atau **Manajemen Data Triwulan** untuk membuka halaman laporan. Anda juga dapat menggunakan **Data Bulanan** dan **Data Triwulanan** pada menu samping. Pada layar berukuran kecil, gunakan tombol menu **Buka navigasi** untuk menampilkan menu samping.

![Dashboard Pusat sebelum terdapat laporan yang diunggah](../images/pusat/02-dashboard.png)

![Menu navigasi Pusat yang dibuka pada layar berukuran kecil](../images/pusat/32-mobile-navigation.png)

![Riwayat impor bulanan dan triwulanan PUSLAT](../images/pusat/27-dashboard-with-import-history.png)

## Mengirim laporan bulanan

### Memeriksa jadwal dan mengunduh workbook

1. Buka **Data Bulanan** dan klik **Template dan unggah data**. Tautan tersebut tetap tersedia meskipun belum ada laporan.
2. Periksa **Periode tersedia**, **Batas unduh dan unggah**, serta indikator status jadwal. Satker Anda dan bulan berjalan ditetapkan secara otomatis. Periode unggah dibuka pada tanggal 1 pukul 00.00 WIB dan biasanya ditutup pada tanggal 15 pukul 23.59 WIB. Administrator dapat memperpanjangnya hingga tanggal 18 pukul 23.59 WIB. Ikuti batas waktu yang ditampilkan pada halaman tersebut.
3. Jika muncul **Jadwal tertutup**, pengunduhan template baru dan pengiriman laporan telah ditutup. Anda tetap dapat melihat riwayat pemrosesan dan laporan yang sebelumnya berhasil diimpor. Jika muncul **Template aktif belum tersedia**, mintalah administrator untuk mengaktifkan template bagi Satker Anda.

![Halaman template bulanan yang menunjukkan periode pelaporan telah ditutup](../images/pusat/04-monthly-window-closed.png)

4. Ketika periode pelaporan dibuka dan template telah aktif, klik **Unduh template kosong**. Jika tombol **Unduh data bulan lalu** tersedia, Anda dapat mengunduh workbook untuk bulan berjalan yang telah diisi dengan data yang kompatibel dari bulan sebelumnya. Tinjau dan perbarui nilai data yang disalin tersebut.

![Periode pelaporan bulanan yang terbuka dengan dua pilihan unduhan workbook](../images/pusat/07-monthly-template-open.png)

### Mengisi workbook dan mengirimkannya untuk diimpor

1. Buka file yang telah diunduh menggunakan Excel. Pada setiap sheet yang perlu dilaporkan, masukkan data pada **Tabel Data** di sebelah kiri, mulai baris ke-5. Pertahankan nama sheet, header pada baris ke-4, serta tabel referensi.
2. Gunakan pilihan dropdown pada kolom referensi dan simpan workbook dalam format **.xlsx**.
3. Kembali ke bagian **Unggah data bulanan**, periksa periode pelaporan, versi template, dan batas ukuran file yang ditampilkan di bawah **Workbook yang sudah diisi**. Pilih workbook dan pastikan nama file sudah benar.

![Workbook bulanan yang telah diisi dan dipilih untuk periode pelaporan berjalan](../images/pusat/08-monthly-file-selected.png)

4. Klik **Kirim ke antrean impor**. Temukan entri baru berdasarkan periode dan waktu pengiriman pada **Riwayat pemrosesan**.
5. Klik **Cek status** untuk memperbarui status hingga entri menunjukkan **Berhasil** atau **Gagal**. Impor yang berhasil akan menggantikan data sebelumnya untuk periode tersebut. Kirimkan laporan secara lengkap meskipun Anda hanya memperbaiki beberapa baris.

![Workbook bulanan diterima dan sedang menunggu dalam antrean impor](../images/pusat/09-monthly-upload-queued.png)

### Memperbaiki impor bulanan yang gagal

1. Baca pesan kesalahan pada entri berstatus **Gagal**. Jika tersedia **Unduh berkas kerja (Excel)**, unduh berkas kerja tersebut. Buka menggunakan Excel dan gunakan pesan pada kolom **gagal_import** untuk memperbaiki baris yang ditunjukkan. Pertahankan baris lainnya agar Anda dapat mengirim kembali laporan secara lengkap.
2. Jika tautan tidak tersedia, gunakan pesan kesalahan yang ditampilkan untuk memperbaiki workbook asli atau mulai kembali menggunakan template aktif.

![Impor bulanan yang gagal dengan pesan kesalahan validasi baris dan tautan unduhan berkas kerja](../images/pusat/10-monthly-working-file.png)

3. Simpan workbook yang telah diperbaiki. Pilih file tersebut pada **Workbook yang sudah diisi** selama periode yang sama masih terbuka, kemudian klik **Kirim ke antrean impor**.

![Workbook bulanan yang telah diperbaiki dan dipilih untuk dikirim ulang](../images/pusat/11-monthly-corrected-workbook.png)

4. Klik **Cek status** dan periksa entri baru. Setelah status menunjukkan **Berhasil**, buka **Data Bulanan** untuk meninjau laporan.

![Pengiriman ulang laporan bulanan yang berhasil ditampilkan di atas unggahan sebelumnya yang gagal](../images/pusat/12-monthly-import-success.png)

## Melihat dan mengekspor data bulanan

1. Buka **Data Bulanan**. **Satker** telah ditetapkan sesuai satuan kerja Anda. Jika terdapat hasil impor yang berhasil, halaman secara otomatis menampilkan periode terbaru yang tersedia. Untuk mengubah periode, pilih **Tahun**, tunggu hingga pilihan **Bulan** dimuat, pilih bulan, kemudian klik **Tampilkan data**.
2. Filter menampilkan periode dengan impor yang berhasil. Jika periode yang Anda cari tidak tersedia, periksa statusnya pada **Dashboard** atau gunakan **Cek status** pada halaman unggah.

![Pencarian data bulanan sebelum Satker memiliki hasil impor yang berhasil](../images/pusat/03-monthly-data-empty.png)

![Filter laporan bulanan dengan tahun dan bulan yang telah dipilih](../images/pusat/13-monthly-data-filters.png)

3. Pada **Pilih tabel data**, pilih **Nama tabel** dan klik **Tampilkan tabel**. Periksa pengelompokan hasil berdasarkan judul baris dan kolom. Geser tabel secara horizontal untuk melihat kolom lainnya dan gunakan navigasi halaman apabila tersedia.
4. Jika suatu sel menampilkan **Duplikat**, lihat bagian **Data duplikat** untuk mengetahui nomor baris pada Excel sumber. Jika entri tersebut merupakan duplikasi yang tidak diinginkan, perbaiki workbook sumber secara lengkap dan kirimkan kembali untuk periode yang sama selama periode unggah masih terbuka.
5. Klik **Export ke Excel** untuk mengunduh tabel yang dipilih. Untuk mengekspor tabel lain, pilih tabel tersebut dan klik **Tampilkan tabel** terlebih dahulu. Tombol **Reset filter** mengembalikan tampilan awal sesuai Satker Anda.

![Tabel bulanan yang dipilih beserta hasil dan tombol ekspor Excel](../images/pusat/14-monthly-table-export.png)

![Hasil data bulanan yang menandai sel duplikat dan mencantumkan nomor baris pada Excel sumber](../images/pusat/33-monthly-duplicate-details.png)

## Mengirim laporan triwulanan

### Memilih periode pelaporan dan mengunduh workbook

1. Buka **Data Triwulanan** dan klik **Template dan unggah data**. Periksa **Dataset aktif** dan versi template. Jika muncul **Template aktif belum tersedia**, mintalah administrator untuk mengaktifkan template. Jika aplikasi menyatakan bahwa dataset tidak memiliki tabel impor standar, tanyakan kepada administrator mengenai dataset yang harus digunakan.

![Halaman template triwulanan ketika belum ada template yang diaktifkan](../images/pusat/06-quarterly-template-unavailable.png)

2. Pada panel unduhan di bagian atas, masukkan **Tahun** dan pilih **Triwulan**. Triwulan 1 mencakup Januari hingga Maret, Triwulan 2 mencakup April hingga Juni, Triwulan 3 mencakup Juli hingga September, dan Triwulan 4 mencakup Oktober hingga Desember.
3. Klik **Unduh template kosong**. Periode yang dipilih tercantum pada baris ke-2 workbook. File tersebut memuat daftar referensi terkini dan pilihan dropdown Excel.

![Dataset triwulanan PUSLAT dan periode yang dipilih untuk template kosong](../images/pusat/15-quarterly-template-period.png)

4. Untuk menggunakan kembali data dari triwulan sebelumnya, pilih periode tujuan dan tunggu hingga tombol **Unduh data triwulan lalu** muncul. Tombol tersebut ditampilkan apabila tersedia data yang kompatibel. Tinjau dan perbarui nilai data yang disalin sebelum mengirimkan laporan. Untuk Triwulan 1, triwulan sebelumnya adalah Triwulan 4 pada tahun sebelumnya.

![Template triwulanan dengan pilihan mengunduh data triwulan sebelumnya](../images/pusat/21-quarterly-previous-data.png)

### Mengisi workbook dan mengirimkannya untuk diimpor

1. Buka workbook menggunakan Excel. Masukkan data pada baris di bawah header dan nomor kolom template. Pertahankan nama sheet, header, dan urutan kolom. Gunakan pilihan dropdown pada kolom referensi dan isi kolom wilayah yang diwajibkan. Masukkan **NIK** yang diwajibkan dalam format teks dengan tepat 16 digit agar Excel mempertahankan angka nol di bagian awal apabila ada.
2. Untuk **KELOMPOK_DISULUH**, isi tautan dokumen profil, pengukuhan, dan sertifikat klasifikasi. Gunakan alamat HTTP atau HTTPS yang lengkap dan URL yang berbeda untuk setiap tautan wajib dalam seluruh laporan.
3. Simpan workbook. Pada bagian **Unggah data triwulanan**, tetapkan kembali **Tahun** dan **Triwulan**. Pengaturan ini terpisah dari pilihan periode unduhan. Sesuaikan periode unggah dengan periode workbook, pilih file pada **Workbook yang sudah diisi**, dan periksa batas ukuran yang ditampilkan.

![Formulir unggah triwulanan dengan tahun, triwulan tujuan, dan workbook yang telah dipilih](../images/pusat/16-quarterly-file-selected.png)

4. Klik **Kirim ke antrean impor**. Temukan dataset dan periode pada **Riwayat pemrosesan**, kemudian klik **Cek status** hingga proses impor selesai. Impor yang berhasil akan menggantikan laporan sebelumnya untuk dataset dan periode yang sama setelah seluruh baris lolos validasi.

![Workbook triwulanan diterima dan sedang menunggu dalam antrean impor](../images/pusat/17-quarterly-upload-queued.png)

### Memperbaiki impor triwulanan yang gagal

1. Baca pesan kesalahan pada entri berstatus **Gagal**. Jika tersedia **Unduh berkas kerja (Excel)**, unduh workbook tersebut. Temukan sel **gagal_import** yang berisi pesan kesalahan dan perbaiki data sesuai penjelasan pada setiap pesan. Jika tautan tidak tersedia, gunakan pesan kesalahan yang ditampilkan untuk memperbaiki workbook asli atau mulai kembali menggunakan template baru.

![Impor triwulanan yang gagal karena NIK tidak valid disertai tautan unduhan berkas kerja](../images/pusat/18-quarterly-working-file.png)

2. Simpan workbook lengkap yang telah diperbaiki. Formulir unggah dapat kembali ke triwulan berjalan ketika halaman dimuat ulang. Atur kembali **Tahun** dan **Triwulan** sesuai periode laporan yang gagal, pilih file yang telah diperbaiki, kemudian klik **Kirim ke antrean impor**.

![Workbook triwulanan yang telah diperbaiki dan dipilih untuk periode pelaporan semula](../images/pusat/19-quarterly-corrected-workbook.png)

3. Klik **Cek status**. Setelah entri baru menunjukkan **Berhasil**, buka **Data Triwulanan** untuk memverifikasi baris data yang telah dipublikasikan.

![Pengiriman ulang laporan triwulanan yang berhasil diimpor](../images/pusat/20-quarterly-import-success.png)

## Memeriksa tautan setelah impor triwulanan

1. Pada **Template dan unggah data**, temukan entri berstatus **Berhasil** pada **Riwayat pemrosesan**, kemudian lihat bagian **Pemeriksaan tautan**. Pemeriksaan aksesibilitas tautan secara otomatis berlaku untuk **KELOMPOK_DISULUH** dan memeriksa apakah URL dokumen yang dikirim dapat dibuka.
2. Jika muncul **Ada tautan bermasalah**, buka **Lihat rincian tautan bermasalah**. Gunakan label baris, nama kolom, URL, dan alasan kesalahan untuk menemukan masalah. Jika URL itu sendiri perlu diperbaiki, ubah workbook Excel secara lengkap dan unggah kembali untuk periode tersebut. Jika URL yang sama sudah dapat diakses kembali, Anda dapat memeriksa ulang unggahan yang ada.

![Rincian pemeriksaan tautan PUSLUH yang menunjukkan URL dokumen tidak dapat diakses](../images/pusat/28-quarterly-broken-link-details.png)

![Hasil pemeriksaan tautan PUSLUH setelah workbook yang telah diperbaiki berhasil diimpor](../images/pusat/29-quarterly-corrected-links.png)

3. Klik **Periksa ulang tautan** untuk memasukkan pemeriksaan baru ke dalam antrean. Klik **Cek status** untuk memperbarui status. Status pemeriksaan dapat berubah dari **Menunggu** menjadi **Diperiksa**, kemudian menjadi **Tautan valid** atau **Ada tautan bermasalah**. Untuk dataset yang tidak memiliki pemeriksaan aksesibilitas otomatis, pemeriksaan ulang secara manual dapat selesai dengan status **Tautan valid** tanpa memeriksa URL apa pun.

![Konfirmasi PUSLAT bahwa pemeriksaan ulang tautan secara manual telah masuk dalam antrean](../images/pusat/22-quarterly-link-recheck-queued.png)

![Status PUSLAT setelah memperbarui tampilan pemeriksaan ulang yang telah selesai](../images/pusat/23-quarterly-link-recheck-complete.png)

## Melihat dan mengekspor data triwulanan

1. Buka **Data Triwulanan**. **Satker** telah ditetapkan sesuai satuan kerja Anda. Halaman secara otomatis menampilkan periode terbaru yang tersedia apabila terdapat impor yang berhasil. Untuk mengubah periode, pilih **Tahun**, tunggu hingga pilihan **Triwulan** dimuat, pilih triwulan, kemudian klik **Tampilkan data**.
2. Jika periode yang Anda cari tidak tersedia, gunakan **Dashboard** atau **Cek status** pada halaman unggah untuk memastikan proses impor telah berhasil.

![Pencarian data triwulanan sebelum terdapat hasil impor yang berhasil](../images/pusat/05-quarterly-data-empty.png)

![Filter laporan triwulanan dengan Satker dan periode yang telah dipilih](../images/pusat/24-quarterly-data-filters.png)

3. Periksa nama dataset, periode, dan jumlah baris di atas hasil pencarian. Geser tabel secara horizontal untuk melihat kolom lainnya, termasuk hasil pencarian data KUSUKA. Gunakan navigasi halaman apabila tersedia di bawah tabel. Jika sertifikat ditampilkan dalam bentuk tautan, klik tautan tersebut untuk membukanya pada tab lain.

![Hasil laporan triwulanan beserta dataset dan tombol ekspor Excel](../images/pusat/25-quarterly-results-export.png)

![Tabel triwulanan digeser secara horizontal untuk menampilkan kolom KUSUKA](../images/pusat/26-quarterly-report-extra-columns.png)

![Halaman kedua hasil laporan triwulanan dengan navigasi halaman di bawah tabel](../images/pusat/34-quarterly-report-pagination.png)

4. Klik **Export ke Excel** untuk mengunduh dataset yang dipilih beserta kolom KUSUKA. Klik **Reset filter** untuk kembali ke tampilan awal sesuai Satker Anda.

## Memverifikasi akses Pusat dan keluar

- Untuk memeriksa role akun Anda, buka **/pusat-area** pada situs PRADATA-MQ yang sama ketika masih dalam keadaan masuk. Pesan **Akses terverifikasi** pada **Area Pusat** mengonfirmasi hak akses Anda.

![Area Pusat yang menunjukkan akses telah terverifikasi](../images/pusat/30-pusat-area.png)

- Setelah selesai menggunakan aplikasi, klik **Keluar** di pojok kanan atas. Halaman masuk akan ditampilkan kembali.

![Halaman masuk setelah pengguna keluar](../images/pusat/31-logout.png)
