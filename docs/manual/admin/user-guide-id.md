# Panduan Pengguna Admin PRADATA-MQ

Gunakan panduan ini untuk mengelola akses, memelihara template pelaporan dan data referensi, serta meninjau laporan bulanan dan triwulanan. Langkah-langkah dalam panduan ini menggunakan label berbahasa Indonesia yang tampil pada PRADATA-MQ. **Satker** adalah satuan kerja pelapor, seperti PUSLUH atau PUSLAT. Tangkapan layar menampilkan instalasi lokal dan contoh data.

- [Masuk dan menggunakan dashboard](#masuk-dan-menggunakan-dashboard)
- [Mengelola akun pengguna](#mengelola-akun-pengguna)
- [Mengelola klien API](#mengelola-klien-api)
- [Memperbarui daftar referensi wilayah](#memperbarui-daftar-referensi-wilayah)
- [Mengaktifkan template pelaporan](#mengaktifkan-template-pelaporan)
- [Memperpanjang periode unggah bulanan](#memperpanjang-periode-unggah-bulanan)
- [Mengunduh, mengirim, dan memperbaiki workbook bulanan](#mengunduh-mengirim-dan-memperbaiki-workbook-bulanan)
- [Melihat dan mengekspor data bulanan](#melihat-dan-mengekspor-data-bulanan)
- [Melihat dan mengekspor data triwulanan](#melihat-dan-mengekspor-data-triwulanan)
- [Memantau dan menjalankan ulang pengayaan data KUSUKA](#memantau-dan-menjalankan-ulang-pengayaan-data-kusuka)
- [Memeriksa akses Admin dan keluar](#memeriksa-akses-admin-dan-keluar)

## Masuk dan menggunakan dashboard

1. Buka alamat PRADATA-MQ yang disediakan oleh organisasi Anda. Untuk instalasi lokal yang ditampilkan dalam panduan ini, buka [http://127.0.0.1:8002](http://127.0.0.1:8002).
2. Masukkan email akun Admin pada kolom **Alamat email** dan kata sandi pada kolom **Kata sandi**.
3. Jika menggunakan perangkat pribadi, pilih **Ingat saya di perangkat ini** apabila Anda ingin browser mengingat sesi login Anda.
4. Klik **Masuk ke PRADATA-MQ**. Jika formulir masuk menampilkan pesan mengenai kredensial yang tidak valid atau status akun, periksa kembali email dan kata sandi serta pastikan akun masih aktif.

![Formulir masuk PRADATA-MQ](../images/admin/01-login.png)

5. Pada **Dashboard**, pilih tab Satker untuk melihat hingga sepuluh unggahan bulanan dan sepuluh unggahan triwulanan terbaru dari satuan kerja tersebut. Periksa **Status impor**, progres, dan **Keterangan** untuk mengetahui apakah proses impor sedang menunggu, diproses, berhasil, atau gagal.
6. Riwayat triwulanan juga menampilkan status pengayaan data KUSUKA dan pemeriksaan tautan sertifikat. Gunakan **Manajemen Data Bulanan** atau **Manajemen Data Triwulan** untuk membuka halaman laporan sesuai Satker yang telah dipilih. Gunakan tautan pada menu samping apabila ingin memulai pemilihan dari awal.

![Dashboard Admin dengan Satker pertama dipilih](../images/admin/02-dashboard.png)

![Dashboard setelah beralih ke tab PUSLAT](../images/admin/03-dashboard-satker.png)

## Mengelola akun pengguna

### Mencari akun

1. Pada menu samping, klik **Pengguna**.
2. Masukkan seluruh atau sebagian nama atau email pada kolom **Cari nama atau email...**, lalu klik **Cari**. Kosongkan kolom tersebut dan klik **Cari** kembali untuk menampilkan seluruh daftar.
3. Periksa **Role**, **Satker**, dan **Status** akun. Gunakan navigasi halaman di bawah tabel apabila hasil pencarian terdiri atas beberapa halaman.

![Daftar pengguna yang menampilkan role, Satker, status, dan tindakan](../images/admin/04-users.png)

### Membuat akun

1. Klik **Tambah pengguna**. Masukkan **Nama lengkap** dan **Email** yang unik.
2. Pada **Role**, pilih **Admin** untuk administrasi sistem, **Pusat** untuk operator yang menangani satu Satker, atau **Viewer** untuk akses hanya baca terhadap data bulanan.
3. Untuk role **Pusat**, pilih **Satker** operator tersebut. Kolom ini tidak ditampilkan untuk Admin dan Viewer.
4. Masukkan kata sandi minimal delapan karakter pada **Kata sandi** dan ulangi pada **Konfirmasi kata sandi**. Biarkan **Akun aktif** tercentang agar pengguna dapat masuk ke aplikasi.
5. Klik **Simpan pengguna**. Daftar akun akan menampilkan pesan **Akun pengguna berhasil dibuat.** Gunakan **Batal** untuk meninggalkan formulir tanpa menyimpan.

![Formulir pengguna baru dengan role Pusat dan Satker yang telah dipilih](../images/admin/05-user-create.png)

![Pesan keberhasilan setelah membuat pengguna](../images/admin/06-user-created.png)

### Mengubah, menonaktifkan, atau menghapus akun

1. Cari akun dan pastikan email pada baris yang sesuai. Klik **Ubah**.
2. Perbarui informasi akun sesuai kebutuhan. Untuk mempertahankan kata sandi saat ini, kosongkan kedua kolom kata sandi. Untuk mengubahnya, masukkan dan konfirmasi kata sandi baru.
3. Hilangkan centang **Akun aktif** untuk mencegah pengguna masuk tanpa menghapus data akunnya. Klik **Simpan pengguna** dan pastikan status baru ditampilkan pada daftar. Aplikasi mencegah Anda menonaktifkan akun sendiri.

![Hasil pencarian pengguna yang menampilkan akun contoh](../images/admin/07-user-search.png)

![Formulir ubah pengguna dengan pilihan Akun aktif tidak dicentang](../images/admin/08-user-edit.png)

4. Untuk menghapus akun pengguna lain, klik **Hapus** pada baris akun tersebut. Pada konfirmasi **Hapus akun ini?**, pilih **Cancel** (Batal) untuk mempertahankan akun atau **OK** untuk menghapusnya. Pastikan muncul pesan **Akun pengguna berhasil dihapus.** Akun Anda sendiri tidak memiliki tombol **Hapus**.

![Dialog konfirmasi browser untuk menghapus pengguna](../images/admin/09-user-delete-confirmation.png)

![Pesan keberhasilan setelah menghapus akun contoh](../images/admin/10-user-deleted.png)

## Mengelola klien API

Klien merupakan akun yang digunakan sistem eksternal untuk mengakses API keluaran (outbound API). Buka **Klien API** untuk melihat username, waktu terakhir masuk, dan status setiap klien.

![Daftar klien API](../images/admin/11-api-clients.png)

### Membuat klien

1. Klik **Tambah klien API**. Masukkan **Nama klien** dan **Username** yang unik untuk integrasi.
2. Masukkan kata sandi minimal 12 karakter dan ulangi pada **Konfirmasi kata sandi**. Biarkan **Klien aktif** tercentang apabila integrasi sudah dapat mulai menggunakan klien tersebut.
3. Klik **Simpan klien**. Pastikan muncul pesan **Klien API berhasil dibuat.** Gunakan **Batal** untuk keluar tanpa menyimpan.

![Formulir klien API baru](../images/admin/12-api-client-create.png)

![Pesan keberhasilan dan klien baru pada daftar](../images/admin/13-api-client-created.png)

### Mencari, mengubah, menonaktifkan, atau menghapus klien

1. Gunakan **Cari klien atau username...** dan tombol **Cari** untuk mencari klien. Kosongkan kolom pencarian dan klik **Cari** kembali untuk menampilkan seluruh klien.
2. Klik **Ubah** pada baris klien. Perbarui nama, username, atau status aktif. Kosongkan kedua kolom kata sandi untuk mempertahankan kata sandi saat ini, atau isi keduanya untuk menetapkan kata sandi baru.
3. Klik **Simpan klien** dan pastikan muncul pesan **Klien API berhasil diperbarui.** Klien yang dinonaktifkan ditampilkan dengan status **Nonaktif** pada daftar.

![Hasil pencarian klien API](../images/admin/14-api-client-search.png)

![Formulir ubah klien API dengan pilihan aktif tidak dicentang](../images/admin/15-api-client-edit.png)

4. Untuk menghapus klien, klik **Hapus** pada barisnya. Pada konfirmasi **Hapus klien API ini?**, pilih **Cancel** (Batal) untuk mempertahankan klien atau **OK** untuk menghapusnya. Pastikan muncul pesan **Klien API berhasil dihapus.**

![Dialog konfirmasi browser untuk menghapus klien API](../images/admin/16-api-client-delete-confirmation.png)

![Pesan keberhasilan setelah menghapus klien API contoh](../images/admin/17-api-client-deleted.png)

## Memperbarui daftar referensi wilayah

**Master Wilayah** adalah referensi geografis yang digunakan untuk memvalidasi nama provinsi, kabupaten/kota, kecamatan, dan desa pada saat proses impor.

1. Buka **Master Wilayah** dan periksa **Pembaruan terakhir**.
2. Pada **File CSV terbaru**, pilih file `desa.csv` yang lengkap dan telah diperbarui. File CSV harus memuat kolom `nama_provinsi`, `nama_kab_kota`, `nama_kecamatan`, dan `nama_desa`. Periksa batas ukuran file di bawah kolom pemilihan file. Proses impor file ini menggantikan seluruh daftar referensi yang berlaku saat ini.
3. Klik **Unggah dan perbarui** dan tunggu hingga halaman dimuat ulang. Periksa jumlah wilayah unik yang diperbarui serta waktu **Pembaruan terakhir** yang baru.
4. Jika muncul kesalahan, baca penjelasannya, perbaiki file CSV, dan unggah kembali. Satu baris yang tidak valid akan membatalkan seluruh proses pembaruan.

![Formulir unggah CSV Master Wilayah](../images/admin/18-master-wilayah.png)

![Pesan keberhasilan Master Wilayah dan waktu pembaruan terbaru](../images/admin/19-master-wilayah-updated.png)

## Mengaktifkan template pelaporan

Gunakan halaman manajemen template apabila struktur workbook pelaporan atau pilihan data referensi berubah. Gunakan [halaman unggah bulanan](#mengunduh-mengirim-dan-memperbaiki-workbook-bulanan) ketika mengirimkan laporan bulanan yang telah diisi.

### Template bulanan

1. Buka **Template Data Bulanan** pada menu samping.
2. Pada **Unggah versi terbaru**, pilih **Satker** dan pilih template Excel yang sesuai pada **File template Excel**. Kolom pemilihan file menerima format `.xlsx` dan `.xls` hingga batas ukuran yang ditampilkan.
3. Klik **Unggah dan aktifkan**. Tunggu pesan konfirmasi aktivasi. Versi baru langsung berlaku untuk Satker tersebut. Versi sebelumnya tetap terhubung dengan data historis.
4. Periksa **Template aktif** untuk memastikan Satker, versi aktif, jumlah sheet dan kolom data, nilai referensi, serta pengguna yang mengunggah. Jika workbook ditolak, gunakan pesan kesalahan di dekat **File template Excel** untuk mengetahui hal yang perlu diperbaiki.

![Formulir unggah template bulanan](../images/admin/20-monthly-template-management.png)

![Template bulanan yang telah diaktifkan beserta jumlah sheet dan kolom](../images/admin/21-monthly-template-active.png)

### Template triwulanan

1. Buka **Template Data Triwulan** pada menu samping.
2. Pilih **Satker** dan pilih template Excel pada **File template Excel**. Workbook harus memiliki satu sheet data yang terlihat (tidak disembunyikan). Nama sheet tersebut menjadi identitas dataset, misalnya `MASYARAKAT_DILATIH`. Periksa format yang didukung dan batas ukuran di bawah kolom pemilihan file.
3. Klik **Unggah dan aktifkan**. Pada **Template aktif**, pastikan Satker, dataset, versi, dan jumlah referensi telah sesuai. Versi sebelumnya tetap tersedia untuk periode historis.
4. Jika terjadi kesalahan unggah, periksa struktur workbook dan nama sheet yang terlihat, kemudian coba kembali. Pengiriman workbook triwulanan untuk Satker dilakukan oleh operator Pusat.

![Formulir unggah template triwulanan](../images/admin/22-quarterly-template-management.png)

![Template triwulanan yang telah diaktifkan beserta kode dataset](../images/admin/23-quarterly-template-active.png)

## Memperpanjang periode unggah bulanan

1. Buka **Jadwal Bulanan**. Periksa **Periode**, **Status**, dan **Batas akhir**. Untuk akun Pusat, unggahan bulanan dibuka pada tanggal 1 pukul 00.00 dan biasanya ditutup pada tanggal 15 pukul 23.59, mengikuti zona waktu yang ditampilkan pada halaman ini.
2. Jika periode berjalan membutuhkan tambahan waktu, klik **Perpanjang waktu sampai tanggal 18**. Batas waktu baru adalah tanggal 18 pukul 23.59. Tombol tersebut langsung memberlakukan perubahan pada periode berjalan.
3. Periksa konfirmasi, batas waktu baru, dan keterangan **Diperpanjang +3 hari**. Halaman ini mencatat siapa yang memberikan perpanjangan dan kapan tindakan tersebut dilakukan. Melalui alur unggah bulanan Admin, laporan periode berjalan atau periode sebelumnya dapat dikirim di luar periode unggah yang berlaku bagi akun Pusat.

![Jadwal unggah bulanan sebelum batas waktu diperpanjang](../images/admin/24-monthly-schedule.png)

![Jadwal unggah bulanan diperpanjang hingga tanggal 18](../images/admin/25-monthly-schedule-extended.png)

## Mengunduh, mengirim, dan memperbaiki workbook bulanan

### Memilih periode dan mengunduh workbook

1. Buka **Data Bulanan**, kemudian klik **Template dan unggah data**.
2. Pilih **Satker**, **Bulan**, dan **Tahun**. Pilih bulan berjalan atau bulan sebelumnya, kemudian klik **Tampilkan periode**.
3. Pastikan Satker dan periode pada panel template sudah sesuai. Apabila muncul **Template aktif belum tersedia**, klik **Kelola template bulanan** dan aktifkan workbook yang sesuai terlebih dahulu.

![Pemilihan periode untuk unduh dan unggah bulanan oleh Admin](../images/admin/26-monthly-upload-period.png)

4. Klik **Unduh template kosong** untuk mengunduh workbook kosong sesuai periode yang dipilih. Apabila tombol **Unduh data bulan lalu** ditampilkan, Anda dapat memulai pengisian menggunakan workbook yang telah berisi data yang kompatibel dari bulan sebelumnya. Tinjau dan perbarui nilai tersebut sesuai periode pelaporan yang dituju.

![Periode bulanan yang dipilih dengan dua pilihan unduhan workbook](../images/admin/27-monthly-upload-template.png)

### Mengisi dan mengirim workbook

1. Buka workbook Excel yang telah diunduh. Pada setiap sheet yang perlu dilaporkan, isi **Tabel Data** di sebelah kiri mulai baris ke-5. Pertahankan nama sheet dan header pada baris ke-4 sesuai template. Gunakan pilihan dropdown untuk kolom referensi dan simpan dalam format `.xlsx`.
2. Kembali ke PRADATA-MQ dan pastikan **Tujuan unggah** menampilkan Satker dan periode yang benar. Pilih file pada **Workbook yang sudah diisi**, periksa batas ukuran file, kemudian klik **Kirim ke antrean impor**.
3. Setelah aplikasi menyatakan bahwa file telah diterima, periksa status **Menunggu** atau **Diproses** pada **Riwayat pemrosesan**. Klik **Cek status** untuk memperbarui status. Aplikasi hanya mengganti data untuk periode tersebut setelah seluruh workbook lolos validasi.

![Workbook yang telah diisi, dipilih, dan siap dikirim ke antrean impor](../images/admin/28-monthly-workbook-selected.png)

![Workbook bulanan yang sedang menunggu dalam antrean impor](../images/admin/29-monthly-upload-queued.png)

### Memperbaiki proses impor yang gagal

1. Pada **Riwayat pemrosesan**, baca pesan kesalahan untuk unggahan berstatus **Gagal**.
2. Jika tersedia **Unduh berkas kerja (Excel)**, unduh dan buka workbook tersebut. Gunakan pesan pada kolom `gagal_import` untuk memperbaiki baris yang ditunjukkan. Pertahankan bagian lain dari workbook agar laporan lengkap dapat dikirim kembali.
3. Jika tautan tersebut tidak tersedia, gunakan pesan kesalahan yang ditampilkan untuk memperbaiki workbook asli atau mulai kembali menggunakan template baru untuk periode yang sama.
4. Unggah workbook yang telah diperbaiki untuk Satker dan periode yang sama. Klik **Cek status** hingga entri baru menunjukkan status **Berhasil**, kemudian buka **Data Bulanan** untuk meninjau hasilnya.

![Impor bulanan gagal dengan tautan untuk mengunduh berkas kerja](../images/admin/30-monthly-upload-working-file.png)

![Unggahan ulang yang berhasil di atas riwayat percobaan sebelumnya yang gagal](../images/admin/31-monthly-upload-success.png)

## Melihat dan mengekspor data bulanan

![Filter laporan bulanan sebelum memilih Satker](../images/admin/32-monthly-data-filters.png)

1. Buka **Data Bulanan**. Pilih **Satker** dan tunggu hingga pilihan **Tahun** dimuat. Pilih tahun, tunggu hingga pilihan **Bulan** dimuat, kemudian pilih bulan dan klik **Tampilkan data**. Filter menampilkan periode dengan impor yang berhasil. Jika suatu periode tidak tersedia, gunakan dashboard atau **Cek status** untuk memeriksa unggahan awal.
2. Pada **Pilih tabel data**, pilih **Nama tabel** dan klik **Tampilkan tabel**. Tabel pivot mengelompokkan nilai ke dalam baris dan kolom. Geser tabel secara horizontal untuk melihat kolom tambahan dan gunakan navigasi halaman di bawah tabel apabila tersedia.

![Periode laporan bulanan, pemilihan tabel, dan hasil tabel pivot](../images/admin/33-monthly-data-results.png)

3. Jika suatu sel menampilkan **Duplikat**, gunakan **Data duplikat** di bawah tabel untuk menemukan nomor baris pada data sumber. Apabila baris tersebut merupakan duplikasi yang tidak diinginkan, perbaiki workbook sumber dan kirimkan kembali untuk periode yang sama.
4. Klik **Export ke Excel** untuk mengunduh tabel yang dipilih sesuai Satker dan periode tersebut. Ubah **Nama tabel** dan klik **Tampilkan tabel** kembali sebelum mengekspor tabel yang berbeda.
5. Klik **Reset filter** untuk memulai pencarian baru.

![Tabel lain yang telah dipilih dan siap diekspor ke Excel](../images/admin/34-monthly-data-table-export.png)

## Melihat dan mengekspor data triwulanan

1. Buka **Data Triwulanan**. Pilih **Satker**, tunggu hingga pilihan **Tahun** dimuat, kemudian pilih tahun dan **Triwulan**. Daftar pilihan didasarkan pada laporan triwulanan yang telah berhasil diimpor.
2. Klik **Tampilkan data**. Pastikan nama dataset, Satker, tahun, dan triwulan yang tertera di atas tabel sudah sesuai. Jika tidak ada periode yang cocok, periksa riwayat impor triwulanan Satker pada **Dashboard**.

![Filter laporan triwulanan sebelum memilih Satker](../images/admin/35-quarterly-data-filters.png)

3. Geser tabel secara horizontal untuk melihat data asli dan kolom KUSUKA. Gunakan navigasi halaman apabila tersedia. Jika suatu baris memuat tautan sertifikat, klik tautan tersebut untuk membuka sertifikat pada tab lain.
4. Klik **Export ke Excel** untuk mengunduh dataset triwulanan yang telah dipilih, termasuk kolom KUSUKA. Gunakan **Reset filter** untuk memulai kembali.

![Hasil dataset triwulanan dan tombol ekspor Excel](../images/admin/36-quarterly-data-results.png)

![Tabel triwulanan digeser ke kanan untuk menampilkan status pencarian KUSUKA](../images/admin/37-quarterly-data-kusuka-columns.png)

## Memantau dan menjalankan ulang pengayaan data KUSUKA

Pengayaan data KUSUKA (enrichment) menambahkan hasil pencarian yang terkait dengan NIK (Nomor Induk Kependudukan) dalam laporan triwulanan.

1. Buka **Enrichment KUSUKA**. Kartu ringkasan menampilkan jumlah hasil pencarian yang tersimpan dalam cache berdasarkan status: **Ditemukan** (`FOUND`), **Tidak ditemukan** (`NOT_FOUND`), **Menunggu** (`PENDING`), dan **Gagal** (`ERROR`).
2. Pada **Aktivitas cache terbaru**, periksa hasil pencarian terbaru, jumlah percobaan ulang, dan waktu pemeriksaan terakhir. Jika muncul **Kredensial belum tersedia** dan tombol untuk menjalankan ulang dinonaktifkan, hubungi pengelola instalasi aplikasi untuk mengonfigurasi koneksi KUSUKA.

![Halaman pemantauan KUSUKA dengan fungsi percobaan ulang dinonaktifkan karena kredensial belum tersedia](../images/admin/38-kusuka-enrichment.png)

3. Setelah koneksi dikonfigurasi, klik **Jalankan Ulang Enrichment**. Aplikasi memasukkan unggahan triwulanan yang memenuhi syarat ke dalam antrean untuk memeriksa kembali NIK berstatus `NOT_FOUND` atau `ERROR`. NIK yang telah ditemukan sebelumnya tidak diperiksa ulang.
4. Baca pesan di bagian atas halaman. Pesan tersebut menginformasikan jumlah unggahan yang masuk dalam antrean atau apakah terdapat data yang memenuhi syarat. Setelah proses dalam antrean selesai dijalankan, buka kembali halaman ini untuk melihat status pencarian terbaru dan buka **Data Triwulanan** untuk melihat hasil laporan.

![Halaman pemantauan KUSUKA yang telah dikonfigurasi dengan contoh hasil pencarian yang memenuhi syarat untuk diperiksa ulang](../images/admin/39-kusuka-configured.png)

![Pesan KUSUKA yang mengonfirmasi bahwa pemeriksaan ulang telah masuk dalam antrean](../images/admin/40-kusuka-retry-queued.png)

## Memeriksa akses Admin dan keluar

- Jika perlu memastikan bahwa sesi Anda memiliki akses Admin, buka `/admin-area` pada situs PRADATA-MQ saat masih dalam keadaan masuk. Pesan **Akses terverifikasi** mengonfirmasi bahwa pemeriksaan role berhasil.

![Layar verifikasi akses Admin](../images/admin/41-admin-area.png)

- Setelah selesai menggunakan aplikasi, klik **Keluar** di pojok kanan atas. Halaman masuk akan ditampilkan kembali.

![Halaman masuk setelah pengguna keluar](../images/admin/42-logout.png)
