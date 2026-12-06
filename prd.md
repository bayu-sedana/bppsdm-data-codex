# Product Requirements Document (PRD)

## Sistem Manajemen Data Bulanan & Triwulanan Terintegrasi API KUSUKA

**Versi Dokumen:** 1.1

**Status:** Final / Siap Implementasi

**Tech Stack Utama:** PHP (Laravel 13), MySQL 8.4, Laravel Queue (Background Worker), PhpSpreadsheet / Maatwebsite Excel

## 1. Ringkasan Eksekutif & Tujuan Produk

Aplikasi ini merupakan platform berbasis web yang dibangun menggunakan **Laravel** dan **MySQL** untuk mengelola pelaporan data periodik dari berbagai Satuan Kerja (Satker) Pusat (Pusluh, Pusdik, Puslat, dan Pusss). Aplikasi menangani dua alur data utama:

1. **Data Bulanan:** Bersifat rekapitulasi, terdiri dari banyak *sheet* yang strukturnya berbeda-beda antar Satker, dan disimpan dalam skema relasional fleksibel (*Entity-Attribute-Value* / EAV).

2. **Data Triwulanan:** Bersifat *By Name By Address* (BNBA) yang bersifat kumulatif, terdiri dari 1 *sheet* dengan struktur kolom baku per jenis data, dan terintegrasi secara asinkron dengan API KUSUKA KKP untuk proses pengayaan data (*enrichment*) berdasarkan NIK.

Aplikasi juga menyediakan **Outbound API** terautentikasi agar sistem eksternal dapat menarik data triwulanan yang telah diperkaya.

## 2. Peran Pengguna (*User Roles*) & Matriks Hak Akses

Seluruh akun pengguna web maupun kredensial klien API eksternal dibuat dan dikelola sepenuhnya oleh **Admin**.

| Fitur / Modul | Admin | Pusat | Viewer | 
| ----- | ----- | ----- | ----- | 
| **Manajemen Akun Web & Klien API** | CRUD Penuh | Tidak Ada | Tidak Ada | 
| **Manajemen Master Wilayah (`desa.csv`)** | Upload & Update | Tidak Ada | Tidak Ada | 
| **Upload Template Excel (Bulanan & Triwulanan)** | Semua Satker | Tidak Ada | Tidak Ada | 
| **Perpanjangan Jadwal *Cut-off* Bulanan (+3 Hari)** | Ya | Tidak Ada | Tidak Ada | 
| **Download Template Bulanan (Ter-generate)** | Semua Satker | Milik Sendiri | Tidak Ada | 
| **Upload Data Bulanan** | Tidak Ada | Milik Sendiri (Tgl 1–15 / +3 hr) | Tidak Ada | 
| **Lihat & Export Excel Data Bulanan** | Semua Satker | Milik Sendiri | Semua Satker | 
| **Download Template Triwulanan (Ter-generate)** | Semua Satker | Milik Sendiri | Tidak Ada | 
| **Upload Data Triwulanan** | Tidak Ada | Milik Sendiri (Tanpa *Cut-off*) | Tidak Ada | 
| **Lihat & Export Excel Data Triwulanan (+KUSUKA)** | Semua Satker | Milik Sendiri | Tidak Ada | 
| **Trigger Ulang *Enrichment* API KUSUKA** | Ya | Tidak Ada | Tidak Ada | 

## 3. Spesifikasi Fungsional

### 3.1. Manajemen Master Wilayah (`desa.csv`)

* Sistem menyimpan referensi wilayah administratif Indonesia (Provinsi, Kabupaten/Kota, Kecamatan, Desa/Kelurahan) dalam tabel master di MySQL yang bersumber dari file `desa.csv`.

* **Aturan Penulisan Wilayah:**

  * Seluruh nilai wilayah dikonversi otomatis menjadi huruf kapital (*UPPERCASE*) dan di-*trim* spasinya saat validasi.

  * Pencocokan dilakukan secara *exact match* sesuai data di `desa.csv`: nama **Kabupaten tidak menggunakan awalan** (contoh: `ACEH BARAT`), sedangkan nama **Kota menggunakan awalan** (contoh: `KOTA BANDUNG`, `KOTA ADM. JAKARTA UTARA`).

* **Pembaruan Master Wilayah:** Admin memiliki menu khusus untuk mengunggah file `desa.csv` terbaru guna memperbarui tabel referensi wilayah di database.

### 3.2. Manajemen & Generasi Template Excel

#### A. Template Data Bulanan

1. **Upload oleh Admin:**

   * Admin mengunggah file Excel template bulanan untuk masing-masing Satker (Pusluh, Pusdik, Puslat, Pusss).

   * Perubahan versi template hanya berlaku untuk periode berjalan dan periode ke depan (tidak mengubah struktur atau tampilan data periode sebelumnya).

2. **Aturan Parsing Template Bulanan:**

   * *Sheet* pertama adalah Daftar Isi (diabaikan saat ekstraksi skema tabel data).

   * *Sheet* tersembunyi `__META` dan `__LOOKUP` diabaikan.

   * *Sheet* kedua dan seterusnya adalah *sheet* data rekap dengan struktur baris baku:

     * **Baris 1:** Judul tabel.

     * **Baris 2:** Keterangan periode (berubah setiap bulan).

     * **Baris 3:** Kosong.

     * **Baris 4:** Nama kolom (*header*).

     * **Baris 5 dst.:** Isi data.

   * **Pemisahan Tabel Data & Tabel Source:** Pada baris ke-4, bagian kiri adalah **Tabel Data** dan bagian kanan adalah **Tabel Source** (referensi pilihan dropdown), yang dipisahkan oleh **tepat 1 kolom kosong**.

   * Saat Admin mengunggah template, sistem menyimpan definisi *sheet*, urutan kolom Tabel Data, serta seluruh daftar nilai pada Tabel Source ke database sebagai referensi validasi (mencegah manipulasi dropdown manual oleh pengunggah).

3. **Download Template Bulanan oleh User Pusat:**

   * Template bulanan periode baru mulai tersedia untuk diunduh setiap **tanggal 1** pada bulan berjalan.

   * Sistem men-*generate* file Excel secara dinamis dengan mengisi **Baris 2** sesuai bulan berjalan, menyertakan Tabel Source terbaru, dan menerapkan *Excel Data Validation (Dropdown)* pada kolom-kolom Tabel Data yang merujuk ke Tabel Source.

#### B. Template Data Triwulanan

1. **Upload oleh Admin:**

   * Template triwulanan juga dikelola melalui menu Upload Template oleh Admin per Satker (saat ini mencakup `PUSLUH` → `KELOMPOK_DISULUH`, `PUSLAT` → `MASYARAKAT_DILATIH`, `PUSDIK` → `PESERTA_DIDIK`, serta mendukung penambahan template untuk `PUSSS` di masa mendatang).

   * File Excel hanya terdiri dari **1 *sheet*** (`KELOMPOK_DISULUH`, `MASYARAKAT_DILATIH`, atau `PESERTA_DIDIK`).

2. **Aturan Struktur Baris Template Triwulanan:**

   * **Baris 1:** Judul tabel.

   * **Baris 2:** Keterangan periode (berubah setiap triwulan).

   * **Baris 3:** Kosong.

   * **Baris Header & Mulai Data:**

     * `KELOMPOK_DISULUH`: Header pada **baris 4–6**, data mulai **baris 7**.

     * `MASYARAKAT_DILATIH`: Header pada **baris 4–5**, data mulai **baris 6**.

     * `PESERTA_DIDIK`: Header pada **baris 4–6**, data mulai **baris 7**.

   * **Pemisahan Tabel Data & Tabel Source:** Tabel Data (kiri) dan Tabel Source (kanan) dipisahkan oleh **1 kolom kosong**.

3. **Download Template Triwulanan oleh User Pusat:**

   * User Pusat memilih **Tahun** dan **Triwulan (1, 2, 3, atau 4)** terlebih dahulu sebelum mengunduh.

   * Sistem men-*generate* file Excel dengan **Baris 2** terisi periode yang dipilih beserta *dropdown* dari Tabel Source.

### 3.3. Proses Import Data (Background Worker & Validasi All-or-Nothing)

Seluruh proses unggah file Excel baik bulanan maupun triwulanan dijalankan secara asinkron menggunakan **Laravel Queue (Background Worker)** agar tidak mengunci *browser*. Status proses (*Pending*, *Processing*, *Success*, *Failed* beserta detail pesan error baris/kolom) ditampilkan pada riwayat unggahan.

**Prinsip Utama: *All-or-Nothing***

Jika ditemukan **1 saja kesalahan validasi** pada baris mana pun di dalam file Excel, seluruh proses import dibatalkan (*database transaction rollback*) dan tidak ada data yang disimpan.

#### A. Alur & Validasi Import Data Bulanan

1. **Jadwal *Cut-off*:** Unggah data bulanan dibuka setiap **tanggal 1 s.d. tanggal 15** setiap bulan. Admin dapat mengaktifkan perpanjangan waktu selama **3 hari** (hingga tanggal 18). Di luar rentang tersebut, tombol unggah terkunci.

2. **Validasi Struktur:** Sistem memeriksa kesesuaian daftar nama *sheet* dan nama kolom pada **baris ke-4** terhadap versi template aktif milik Satker tersebut. Jika berbeda, import langsung gagal.

3. **Validasi Nilai Referensi (*Dropdown*):** Untuk kolom yang memiliki padanan referensi pada Tabel Source, sistem memvalidasi nilai sel terhadap **data referensi yang tersimpan di database saat Admin mengunggah template** (bukan dari Tabel Source di dalam file Excel yang diunggah user).

4. **Validasi Wilayah Berjenjang (`desa.csv`):**

   * Nilai kolom wilayah diubah menjadi *UPPERCASE*.

   * Pengecekan dilakukan berjenjang dan *fail-fast*:

     1. Cek `Provinsi` di `desa.csv`. Jika tidak ditemukan → **Failed** (berhenti mengecek jenjang bawahnya).

     2. Jika lolos, cek `Kabupaten/Kota` harus ada di `desa.csv` **dan** berada di bawah `Provinsi` terkait. Jika tidak → **Failed**.

     3. Jika lolos, cek `Kecamatan` harus ada di `desa.csv` **dan** berada di bawah `Kabupaten/Kota` terkait. Jika tidak → **Failed**.

     4. Jika lolos, cek `Desa/Kelurahan` harus ada di `desa.csv` **dan** berada di bawah `Kecamatan` terkait. Jika tidak → **Failed**.

5. **Perilaku Timpa (*Replace*):** Jika user Pusat mengunggah ulang file pada periode bulan yang sama (selama masa unggah masih terbuka), data bulanan lama untuk Satker dan periode tersebut dihapus dan digantikan sepenuhnya oleh data baru.

#### B. Alur & Validasi Import Data Triwulanan (BNBA)

1. **Jadwal Upload:** Tidak ada pembatasan tanggal *cut-off* (verifikasi Monev dilakukan di luar sistem sebelum data diunggah). User memilih periode Tahun & Triwulan saat mengunggah.

2. **Mapping Kolom Baku:** Sistem membaca dan memetakan kolom Tabel Data ke skema kolom standar berikut:

   * **`KELOMPOK_DISULUH` (24 Kolom):**

     `no`, `no_balai`, `satminkal`, `provinsi`, `kab_kota`, `nama_kelompok`, `ketua_kelompok`, `nik_ketua_kelompok`, `kelamin_ketua_kelompok`, `kelas_kelompok`, `no_reg_kelompok`, `bidang_usaha`, `jumlah_l`, `jumlah_p`, `jumlah_total`, `alamat_jalan`, `alamat_desa`, `alamat_kecamatan`, `nama_penyuluh`, `no_telp_penyuluh`, `jenjang_penyuluh`, `link_profil`, `link_pengesahan`, `link_piagam`

   * **`MASYARAKAT_DILATIH` (21 Kolom):**

     `no`, `penyelenggara`, `nama`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `pendidikan_terakhir`, `telepon`, `alamat`, `provinsi`, `kab_kota`, `bidang_pelatihan`, `jenis_pelatihan`, `dukungan_program`, `nama_pelatihan`, `tanggal_pelatihan`, `no_sertifikat`, `link_sertifikat`, `no_kusuka`, `metode_pelatihan`

   * **`PESERTA_DIDIK` (47 Kolom):**

     `nama`, `angkatan`, `tingkat`, `status`, `lokasi`, `tanggal_sk_do_tanggal_sk_skorsing`, `tanggal_sk_aktif_kembali_tanggal_masuk_setelah_skorsing`, `nit_nis`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `agama`, `address`, `desa_kel`, `kecamatan`, `provinsi`, `kota_kab`, `kode_pos`, `phone1`, `satuan_pendidikan`, `kampus_induk`, `prodi`, `prodi_sh`, `prodi_comb`, `tahun_lulus`, `level`, `jenjang`, `asal_sekolah`, `asal_usul`, `nama_ayah`, `nama_ibu`, `alamat_ortu`, `desa_kel_2`, `kecamatan3`, `kabupaten_kota`, `kode_pos5`, `telp`, `pekerjaan_ayah`, `pekerjaan_ibu`, `nik_kepala_keluarga`, `nomor_kusuka`, `nama_pemilik_kusuka`, `hubungan_pemilik_kusuka_dengan_peserta_didik`, `nama_wali_apabila_kk_tidak_bersama_orangtua`, `pekerjaan_wali`, `nik_peserta_didik`, `nisn`

3. **Validasi NIK (Wajib & Ketat):**

   * Kolom kunci NIK yang divalidasi:

     * `KELOMPOK_DISULUH`: kolom `nik_ketua_kelompok`

     * `MASYARAKAT_DILATIH`: kolom `nik`

     * `PESERTA_DIDIK`: kolom `nik_kepala_keluarga`

   * Kolom kunci NIK tersebut **wajib diisi** pada setiap baris, memiliki panjang **tepat 16 karakter**, dan **hanya boleh terdiri dari angka (`0-9`)**. Jika kosong atau tidak sesuai format, import gagal (*all-or-nothing*).

4. **Validasi Wilayah Berjenjang (`desa.csv`):**

   * Diterapkan dengan logika berjenjang yang sama seperti data bulanan.

   * Khusus `PESERTA_DIDIK`, validasi wilayah **hanya dilakukan pada alamat peserta didik** (`provinsi`, `kota_kab`, `kecamatan`, `desa_kel`), sedangkan kolom wilayah orang tua (`desa_kel_2`, `kecamatan3`, `kabupaten_kota`) dilewati (*skip*).

5. **Perilaku Timpa (*Replace*):** Jika user Pusat mengunggah ulang pada periode Tahun dan Triwulan yang sama, seluruh baris data lama untuk Satker dan periode tersebut di-*hard delete* dan diganti dengan data baru.

### 3.4. Integrasi API KUSUKA (*Inbound Enrichment*)

Segera setelah job import data triwulanan berhasil (*Success*), sistem secara otomatis memicu job *background worker* untuk proses *enrichment* data KUSUKA.

1. **Mekanisme Cache NIK (`kusuka_nik_caches`):**

   * Sistem memeriksa seluruh NIK unik pada periode triwulan yang baru diimport terhadap tabel `kusuka_nik_caches`.

   * **NIK yang sudah pernah dicari dan berstatus `FOUND` (ditemukan) TIDAK dipanggil ulang ke API KUSUKA**, melainkan langsung mengambil hasil dari tabel cache.

   * **NIK yang belum pernah dicari** atau **sebelumnya berstatus `NOT_FOUND` / `ERROR`** akan dimasukkan ke dalam antrean pemanggilan API KUSUKA (untuk mengakomodasi pembaruan data KUSUKA dari KKP).

2. **Alur Autentikasi & Pemanggilan API Eksternal KKP:**

   * **Login:** `POST https://portaldata.kkp.go.id/api/auth/login` dengan body `username` dan `password` untuk mendapatkan JWT `token` dan timestamp `expired`. Token disimpan di cache aplikasi dan diperbarui otomatis sebelum kedaluwarsa.

   * **Lookup Data:** `GET https://portaldata.kkp.go.id/api/kusuka/list_desil_bppsdmkp?no_kusuka={NIK}&limit=10&page=1` dengan header `Authorization: Bearer {token}`.

   * **Field Hasil yang Disimpan (Menggunakan Prefiks `kusuka_` agar Flat & Tidak Bentrok):**
     * `kusuka_status_pencarian` (`FOUND`, `NOT_FOUND`, `PENDING`, `ERROR`)
     * `kusuka_no_kusuka`
     * `kusuka_nama_pelaku_kp`
     * `kusuka_jenis_pelaku_kp`
     * `kusuka_profesi_utama_text`
     * `kusuka_prov_text`
     * `kusuka_kab_text`
     * `kusuka_bentuk_bu_text`
     * `kusuka_status_text`
     * `kusuka_desil_nasional`

3. **Rate Limiting & Penanganan Error:**

   * Pemanggilan API dibatasi maksimal **60 request per menit** (*1 request per detik* via Laravel RateLimiter).

   * Apabila terjadi gangguan jaringan, *timeout*, atau HTTP 5xx, worker melakukan **retry otomatis sebanyak 3 kali**.

   * Disediakan tombol **"Jalankan Ulang Enrichment"** pada halaman Admin untuk memproses kembali NIK yang masih berstatus `NOT_FOUND` atau `ERROR`.

### 3.5. Tampilan Web & Export Excel

* **Data Bulanan:**

  * Menampilkan filter Satker (khusus Admin & Viewer), Tahun, Bulan, serta pilihan *Sheet*.

  * Merender tabel dinamis sesuai struktur kolom pada versi template periode tersebut.

  * Setiap tabel data bulanan dilengkapi tombol **Export to Excel** agar user tidak perlu menyalin data secara manual.

* **Data Triwulanan:**

  * Dapat diakses oleh **Admin** (semua Satker) dan **Pusat** (khusus Satkernya sendiri).

  * Menampilkan filter Jenis Data, Tahun, Triwulan, dan Status KUSUKA (`FOUND`, `NOT_FOUND`, `PENDING`, `ERROR`).

  * Menampilkan kolom data asli beserta kolom-kolom hasil *enrichment* KUSUKA secara sejajar (*flat*), dilengkapi tombol **Export to Excel**.

## 4. Spesifikasi Outbound API (Untuk Sistem Eksternal)

Aplikasi menyediakan REST API berformat JSON bagi sistem eksternal untuk menarik data triwulanan dengan struktur respons *flat* (sejajar langsung di setiap objek baris data).

### 4.1. Endpoint Autentikasi

* **URL:** `POST /api/auth/login`

* **Body (JSON / Form):**

  ```json
  {
    "username": "external_client_user",
    "password": "secret_password"
  }
  ```

* **Response (200 OK):**

  ```json
  {
    "status": 200,
    "message": "Berhasil",
    "data": {
      "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
      "expired": 1796548200
    }
  }
  ```

### 4.2. Endpoint Daftar Data Triwulanan Tersedia

* **URL:** `GET /api/v1/triwulan/available`

* **Header:** `Authorization: Bearer {token}`

* **Query Parameters:**

  * `tahun` *(integer, wajib)*: Contoh `2026`

* **Response (200 OK):**

  ```json
  {
    "status": 200,
    "message": "Berhasil",
    "data": [
      {
        "nama_data": "KELOMPOK_DISULUH",
        "satker": "PUSLUH",
        "tahun": 2026,
        "triwulan": 1,
        "total_rows": 41250,
        "enriched_rows": 39800,
        "last_updated_at": "2026-04-10 14:22:05"
      },
      {
        "nama_data": "MASYARAKAT_DILATIH",
        "satker": "PUSLAT",
        "tahun": 2026,
        "triwulan": 1,
        "total_rows": 12400,
        "enriched_rows": 11950,
        "last_updated_at": "2026-04-12 09:15:30"
      }
    ]
  }
  ```

### 4.3. Endpoint Tarik Data Triwulanan

* **URL:** `GET /api/v1/triwulan/data`

* **Header:** `Authorization: Bearer {token}`

* **Query Parameters:**

  * `nama_data` *(string, wajib)*: Nilai baku `KELOMPOK_DISULUH`, `MASYARAKAT_DILATIH`, atau `PESERTA_DIDIK`.

  * `triwulan` *(integer, wajib)*: `1`, `2`, `3`, atau `4`.

  * `tahun` *(integer, wajib)*: Contoh `2026`.

  * `page` *(integer, opsional, default: 1)*: Nomor halaman.

  * `limit` *(integer, opsional, default: 100, max: 1000)*: Jumlah baris per halaman.

* **Response (200 OK - Struktur Flat):**

  Seluruh kolom asli dari tabel triwulanan dan 10 kolom hasil pencarian KUSUKA (dengan prefiks `kusuka_`) dikembalikan sejajar di dalam satu objek per baris data (bernilai `null` jika belum/tidak ditemukan):

  ```json
  {
    "status": 200,
    "message": "Berhasil",
    "meta": {
      "nama_data": "KELOMPOK_DISULUH",
      "tahun": 2026,
      "triwulan": 1,
      "page": 1,
      "limit": 100,
      "total_data": 41250,
      "total_pages": 413
    },
    "data": [
      {
        "no": "1",
        "no_balai": "BPPP-01",
        "satminkal": "BPPP MEDAN",
        "provinsi": "SUMATERA UTARA",
        "kab_kota": "KOTA MEDAN",
        "nama_kelompok": "MINA SEJAHTERA",
        "ketua_kelompok": "BUDI SANTOSO",
        "nik_ketua_kelompok": "1271010101800001",
        "kelamin_ketua_kelompok": "L",
        "kelas_kelompok": "PEMULA",
        "no_reg_kelompok": "1.2.12.71.01.0126.0001",
        "bidang_usaha": "PENANGKAPAN",
        "jumlah_l": "12",
        "jumlah_p": "3",
        "jumlah_total": "15",
        "alamat_jalan": "JL. PELABUHAN NO. 10",
        "alamat_desa": "BELAWAN I",
        "alamat_kecamatan": "MEDAN BELAWAN",
        "nama_penyuluh": "ANDI WIJAYA",
        "no_telp_penyuluh": "081234567890",
        "jenjang_penyuluh": "AHLI PERTAMA",
        "link_profil": "https://...",
        "link_pengesahan": "https://...",
        "link_piagam": "https://...",
        "kusuka_status_pencarian": "FOUND",
        "kusuka_no_kusuka": "1012011007851017",
        "kusuka_nama_pelaku_kp": "BUDI SANTOSO",
        "kusuka_jenis_pelaku_kp": "usaha",
        "kusuka_profesi_utama_text": "Subsektor Penangkapan Ikan",
        "kusuka_prov_text": "SUMATERA UTARA",
        "kusuka_kab_text": "KOTA MEDAN",
        "kusuka_bentuk_bu_text": null,
        "kusuka_status_text": "Valid",
        "kusuka_desil_nasional": "4"
      }
    ]
  }
  ```

## 5. Rancangan Arsitektur Database MySQL

### 5.1. Manajemen User, Satker, & Master Wilayah

* `satkers`: `id`, `kode` (`PUSLUH`, `PUSDIK`, `PUSLAT`, `PUSSS`), `nama`, `created_at`, `updated_at`.

* `users`: `id`, `satker_id` *(nullable untuk Admin & Viewer)*, `name`, `email`, `password`, `role` (`admin`, `pusat`, `viewer`), `is_active`, `timestamps`.

* `api_clients`: `id`, `client_name`, `username`, `password`, `is_active`, `last_login_at`, `timestamps`.

* `master_wilayahs`: `id`, `provinsi`, `kab_kota`, `kecamatan`, `desa`, `timestamps` *(diindeks pada kombinasi kolom berjenjang untuk mempercepat validasi puluhan ribu baris)*.

### 5.2. Skema Data Bulanan (Entity-Attribute-Value / EAV)

* `monthly_templates`: `id`, `satker_id`, `version`, `file_path`, `is_active`, `uploaded_by`, `timestamps`.

* `monthly_template_sheets`: `id`, `monthly_template_id`, `sheet_index`, `sheet_name`, `title_row_1`.

* `monthly_template_columns`: `id`, `monthly_template_sheet_id`, `column_index`, `column_name`, `wilayah_level` (`none`, `provinsi`, `kab_kota`, `kecamatan`, `desa`), `has_source_reference` *(boolean)*.

* `monthly_template_references`: `id`, `monthly_template_column_id`, `allowed_value` *(menyimpan nilai valid dari Tabel Source kanan)*.

* `monthly_periods`: `id`, `tahun`, `bulan`, `is_extended` *(boolean perpanjangan +3 hari)*, `extended_by`, `timestamps`.

* `monthly_submissions`: `id`, `satker_id`, `monthly_template_id`, `tahun`, `bulan`, `status` (`pending`, `processing`, `success`, `failed`), `error_message` *(text)*, `uploaded_by`, `timestamps`.

* `monthly_rows`: `id`, `monthly_submission_id`, `monthly_template_sheet_id`, `row_number`.

* `monthly_cells`: `id`, `monthly_row_id`, `monthly_template_column_id`, `cell_value` *(text)* *(diindeks pada `monthly_row_id` dan `monthly_template_column_id`)*.

### 5.3. Skema Data Triwulanan & Cache NIK KUSUKA

* `quarterly_templates`: `id`, `satker_id`, `nama_data` (`KELOMPOK_DISULUH`, `MASYARAKAT_DILATIH`, `PESERTA_DIDIK`), `version`, `file_path`, `is_active`, `uploaded_by`, `timestamps`.

* `quarterly_template_references`: `id`, `quarterly_template_id`, `column_name`, `allowed_value`.

* `quarterly_submissions`: `id`, `satker_id`, `quarterly_template_id`, `nama_data`, `tahun`, `triwulan`, `import_status` (`pending`, `processing`, `success`, `failed`), `enrichment_status` (`pending`, `processing`, `completed`), `total_rows`, `error_message`, `uploaded_by`, `timestamps`.

* `kusuka_nik_caches`:

  * `nik` *(VARCHAR(16), Primary Key / Unique)*

  * `kusuka_status_pencarian` (`FOUND`, `NOT_FOUND`, `ERROR`)

  * `kusuka_no_kusuka`, `kusuka_nama_pelaku_kp`, `kusuka_jenis_pelaku_kp`, `kusuka_profesi_utama_text`, `kusuka_prov_text`, `kusuka_kab_text`, `kusuka_bentuk_bu_text`, `kusuka_status_text`, `kusuka_desil_nasional`

  * `retry_count` *(integer)*, `last_checked_at` *(timestamp)*, `timestamps`.

* **Tabel Data Triwulanan Baku (`LEFT JOIN` ke `kusuka_nik_caches` via kolom kunci NIK):**

  * `quarterly_kelompok_disuluh`: `id`, `quarterly_submission_id`, *\[24 kolom baku\]*, indeks pada `nik_ketua_kelompok`.

  * `quarterly_masyarakat_dilatih`: `id`, `quarterly_submission_id`, *\[21 kolom baku\]*, indeks pada `nik`.

  * `quarterly_peserta_didik`: `id`, `quarterly_submission_id`, *\[47 kolom baku\]*, indeks pada `nik_kepala_keluarga`.

## 6. Persyaratan Non-Fungsional & Performa

1. **Optimasi Import Ribuan Baris (>40.000 Rows):**

   * Menggunakan pembacaan *chunk/streaming* pada PhpSpreadsheet/Maatwebsite Excel agar konsumsi memori PHP tetap rendah.

   * Melakukan *in-memory caching* untuk referensi wilayah (`master_wilayahs`) dan referensi *dropdown* selama 1 siklus *job* import berjalan guna menghindari puluhan ribu *query* berulang ke MySQL.

   * Menggunakan *Batch Insert* (`DB::table()->insert()`) per 500–1.000 baris di dalam transaksi database (`DB::transaction()`).

2. **Keandalan Antrean (*Queue Worker*):**

   * Menggunakan driver queue berbasis database atau Redis dengan supervisor (`supervisord`) di server produksi.

   * Memisahkan antrean (*queue name*) antara `excel-imports` dan `kusuka-enrichment` agar proses pemanggilan API KUSUKA (yang dibatasi 60 req/menit) tidak menghambat proses import file Excel dari Satker lain.