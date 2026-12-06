# Task Breakdown & Panduan Vibe Coding
## Sistem Manajemen Data Bulanan & Triwulanan Terintegrasi API KUSUKA

**Lingkungan Pengembangan:** Windows 11 + Laragon (PHP, Laravel, MySQL)  
**Dokumen Acuan:** `PRD_Sistem_Manajemen_Data_BPPSDMKP.md` (Versi 1.1)

---

## Aturan Main Eksekusi (Instruksi untuk Coding Agent)

1. **Kerjakan Secara Bertahap:** Kerjakan *task* di bawah ini secara berurutan dari atas ke bawah (mulai dari `Task 1.1`). Jangan melompati *task*.
2. **Stop Jika Ada Hambatan:** Apabila ada *task* yang tidak dapat diselesaikan karena error teknis, ambiguitas spesifikasi, atau kendala lingkungan Laragon/Windows, **berhenti segera**, jelaskan penyebabnya secara spesifik, dan tunggu diskusi hingga masalah selesai (*solved*).
3. **Verifikasi & Tandai Selesai:** Setelah sebuah *task* berhasil diselesaikan dan diverifikasi berfungsi tanpa error, ubah status checkbox menjadi `[x]`.
4. **Wajib Git Commit per Task:** Setiap kali satu *task* selesai dan ditandai `[x]`, lakukan `git add .` dan `git commit` dengan pesan commit yang tercantum pada *task* tersebut sebelum melanjutkan ke *task* berikutnya.

---

## Fase 1: Inisialisasi Proyek & Fondasi Database

- [x] **Task 1.1: Inisialisasi Proyek Laravel, Git, & Konfigurasi Laragon**
  * Buat proyek Laravel baru di direktori `www` Laragon, inisialisasi repositori Git (`git init`), pastikan `.gitignore` mengabaikan `.env`, `/vendor`, `/node_modules`, dan file upload sementara.
  * Konfigurasi `.env` untuk koneksi MySQL Laragon, `APP_TIMEZONE=Asia/Jakarta`, serta `QUEUE_CONNECTION=database`.
  * Install package pendukung: `maatwebsite/excel` (dan `phpoffice/phpspreadsheet`) untuk pembacaan & generasi Excel beserta *Data Validation dropdown*, serta `tymon/jwt-auth` (atau `firebase/php-jwt`) untuk autentikasi JWT Outbound API yang sesuai dengan struktur token KKP.
  * **Verifikasi:** Aplikasi dapat diakses di browser lokal Laragon dan `php artisan migrate` berjalan tanpa error.
  * **Git Commit:** `chore: initialize laravel project, packages, and laragon env`

- [x] **Task 1.2: Desain & Migrasi Skema Database Inti (Master, EAV Bulanan, Triwulanan, & KUSUKA Cache)**
  * Buat migrasi tabel master & akses:
    * `satkers` (`id`, `kode` [`PUSLUH`, `PUSLAT`, `PUSDIK`, `PUSSS`], `nama`, `timestamps`)
    * `users` (`id`, `satker_id` nullable, `name`, `email`, `password`, `role` [`admin`, `pusat`, `viewer`], `is_active`, `timestamps`)
    * `api_clients` (`id`, `client_name`, `username` unique, `password`, `is_active`, `last_login_at`, `timestamps`)
    * `master_wilayahs` (`id`, `provinsi`, `kab_kota`, `kecamatan`, `desa`, `timestamps` + indeks gabungan berjenjang untuk performa query)
  * Buat migrasi EAV Data Bulanan:
    * `monthly_templates`, `monthly_template_sheets`, `monthly_template_columns` (`wilayah_level`, `has_source_reference`), `monthly_template_references`
    * `monthly_periods` (`tahun`, `bulan`, `is_extended`, `extended_by`)
    * `monthly_submissions` (`status`, `error_message`), `monthly_rows`, `monthly_cells`
  * Buat migrasi Data Triwulanan & Cache NIK KUSUKA:
    * `quarterly_templates`, `quarterly_template_references`, `quarterly_submissions`
    * `kusuka_nik_caches` (`nik` unique 16 char, `kusuka_status_pencarian`, `kusuka_no_kusuka`, `kusuka_nama_pelaku_kp`, `kusuka_jenis_pelaku_kp`, `kusuka_profesi_utama_text`, `kusuka_prov_text`, `kusuka_kab_text`, `kusuka_bentuk_bu_text`, `kusuka_status_text`, `kusuka_desil_nasional`, `retry_count`, `last_checked_at`, `timestamps`)
    * `quarterly_kelompok_disuluh` (24 kolom baku sesuai PRD)
    * `quarterly_masyarakat_dilatih` (21 kolom baku sesuai PRD)
    * `quarterly_peserta_didik` (47 kolom baku sesuai PRD)
  * **Verifikasi:** Jalankan `php artisan migrate:fresh` tanpa error dan periksa struktur seluruh tabel di MySQL Laragon.
  * **Git Commit:** `feat(db): create complete relational schema for eav monthly, quarterly, wilayah, and kusuka cache`

- [x] **Task 1.3: Seeder Data Awal (Satker, Akun Default, & Import Awal `desa.csv`)**
  * Buat seeder untuk 4 satker (`PUSLUH`, `PUSLAT`, `PUSDIK`, `PUSSS`) dan akun user awal untuk masing-masing role (`admin`, user `pusat` untuk tiap satker, dan `viewer`).
  * Buat Artisan Command / Seeder untuk mengimpor file `desa.csv` ke tabel `master_wilayahs` dengan konversi huruf kapital (`UPPER(TRIM(...))`) menggunakan batch insert.
  * **Verifikasi:** Jalankan `php artisan db:seed` dan pastikan seluruh data referensi wilayah dari `desa.csv` masuk ke `master_wilayahs`.
  * **Git Commit:** `feat(seed): seed default satkers, users, and master_wilayahs from desa.csv`

---

## Fase 2: Autentikasi, RBAC, & Master Wilayah

- [x] **Task 2.1: Sistem Login Web, Layout UI, & Middleware Role (RBAC)**
  * Buat halaman login web dan layout utama aplikasi (menggunakan Tailwind CSS) dengan menu navigasi dinamis berdasarkan role (`Admin`, `Pusat`, `Viewer`).
  * Buat middleware pembatasan akses (`role:admin`, `role:pusat`, `role:viewer`) dan pastikan user `Pusat` terisolasi hanya pada `satker_id` miliknya.
  * **Verifikasi:** Login menggunakan akun `Admin`, `Pusat`, dan `Viewer` menampilkan menu serta hak akses rute yang sesuai.
  * **Git Commit:** `feat(auth): implement web authentication, role middleware, and base ui layout`

- [x] **Task 2.2: Manajemen Akun User Web & Klien Outbound API (Khusus Admin)**
  * Buat halaman CRUD bagi `Admin` untuk mengelola akun pengguna web (`Admin`, `Pusat` + pilihan satker, `Viewer`).
  * Buat halaman CRUD bagi `Admin` untuk mengelola akun klien API eksternal (`client_name`, `username`, `password`, status aktif).
  * **Verifikasi:** Admin dapat menambah, mengubah, dan menonaktifkan user web maupun klien API eksternal.
  * **Git Commit:** `feat(admin): add web user management and outbound api client management`

- [x] **Task 2.3: Fitur Update Master Wilayah (`desa.csv`) & Service Validasi Berjenjang**
  * Buat menu Admin untuk mengunggah file `desa.csv` baru yang memperbarui isi tabel `master_wilayahs` secara transaksional.
  * Buat service class `WilayahValidatorService` dengan aturan:
    * Nilai wilayah dikonversi ke huruf besar semua (`UPPERCASE`).
    * Pencocokan persis (*exact match*) sesuai `master_wilayahs` (Kabupaten tanpa awalan, Kota dengan awalan).
    * Validasi berjenjang *fail-fast*: `Provinsi` → `Kab/Kota` (harus di provinsi terkait) → `Kecamatan` (harus di kab/kota terkait) → `Desa` (harus di kecamatan terkait).
  * **Verifikasi:** Uji `WilayahValidatorService` dengan data wilayah valid, provinsi salah, dan kab/kota yang tidak cocok dengan provinsinya.
  * **Git Commit:** `feat(wilayah): add desa.csv upload updater and hierarchical wilayah validator service`

---

## Fase 3: Manajemen Template & Jadwal Bulanan (Admin)

- [x] **Task 3.1: Parser & Upload Template Excel Bulanan (Multi-Sheet) oleh Admin**
  * Buat halaman Admin untuk mengunggah template Excel bulanan per Satker (`PUSLUH`, `PUSLAT`, `PUSDIK`, `PUSSS`).
  * Implementasikan parser yang:
    * Mengabaikan *sheet* pertama (`Daftar Isi`) serta *hidden sheet* `__META` dan `__LOOKUP`.
    * Membaca *sheet* ke-2 dan seterusnya yang *visible* (baris 1 judul, baris 2 periode, baris 3 kosong, baris 4 nama kolom).
    * Memisahkan **Tabel Data (kiri)** dan **Tabel Source (kanan)** pada baris ke-4 berdasarkan pemisah **tepat 1 kolom kosong**.
    * Menyimpan struktur *sheet*, kolom (beserta deteksi level wilayah), dan daftar nilai valid dari Tabel Source ke database sebagai versi template aktif terbaru (tanpa mengubah data periode lampau).
  * **Verifikasi:** Upload keempat file template bulanan (`Pusdik`, `Pusluh`, `Puslat`, `Pusss`) dan periksa hasil ekstraksi sheet, kolom, serta nilai referensi di database.
  * **Git Commit:** `feat(template-bulanan): implement admin upload and parser for multi-sheet monthly templates`

- [x] **Task 3.2: Parser & Upload Template Excel Triwulanan (Single-Sheet) oleh Admin**
  * Buat halaman Admin untuk mengunggah template Excel triwulanan per Satker (`PUSLUH` → `KELOMPOK_DISULUH`, `PUSLAT` → `MASYARAKAT_DILATIH`, `PUSDIK` → `PESERTA_DIDIK`, serta mendukung template baru untuk `PUSSS`).
  * Implementasikan parser yang memisahkan Tabel Data (kiri) dan Tabel Source (kanan) berdasarkan pemisah **1 kolom kosong**, memetakan nama kolom baku sesuai PRD, dan menyimpan nilai referensi Tabel Source ke database.
  * **Verifikasi:** Upload ketiga file template triwulanan dan pastikan struktur serta referensi source tersimpan dengan benar di database.
  * **Git Commit:** `feat(template-triwulan): implement admin upload and parser for quarterly templates`

- [ ] **Task 3.3: Manajemen Jadwal Upload Bulanan & Perpanjangan Waktu (+3 Hari)**
  * Buat halaman Admin untuk memantau jadwal unggah bulanan (otomatis terbuka setiap **tanggal 1 s.d. tanggal 15** bulan berjalan) dan tombol **Perpanjang Waktu (+3 Hari)** hingga tanggal 18.
  * **Verifikasi:** Uji pengecekan status buka/tutup jadwal pada tanggal 1–15, tanggal >15 tanpa perpanjangan, dan tanggal 16–18 dengan perpanjangan aktif.
  * **Git Commit:** `feat(schedule): add monthly upload window management and 3-day extension feature`

---

## Fase 4: Alur Download Template & Background Import Data Bulanan (Pusat)

- [ ] **Task 4.1: Generator Dinamis Download Template Excel Bulanan untuk User Pusat**
  * Buat fitur bagi user `Pusat` untuk mengunduh template bulanan bulan berjalan (tersedia mulai tanggal 1 setiap bulan sesuai jadwal aktif).
  * Sistem men-generate file `.xlsx` dari versi template aktif terbaru milik satker terkait: mengisi **baris ke-2** dengan periode bulan berjalan, menyertakan Tabel Source terbaru di kanan, dan menyematkan **Excel Data Validation Dropdown** pada kolom referensi di Tabel Data kiri.
  * **Verifikasi:** Download file hasil generate sebagai user Pusat, buka di Microsoft Excel, dan pastikan dropdown pilihan berfungsi serta baris periode sesuai bulan berjalan.
  * **Git Commit:** `feat(bulanan-download): generate dynamic monthly excel template with dropdown validations`

- [ ] **Task 4.2: Background Worker Import Data Bulanan (All-or-Nothing + EAV Storage)**
  * Buat fitur upload data bulanan untuk user `Pusat` (cek jadwal aktif + dukung *replace* jika upload ulang di bulan yang sama) yang memicu job antrean `ImportMonthlyExcelJob` dan menampilkan status progress di UI.
  * Di dalam worker:
    * Validasi kesesuaian daftar nama *sheet* dan header kolom **baris ke-4** terhadap versi template aktif di DB.
    * Validasi kolom referensi terhadap nilai yang tersimpan di DB (mengabaikan isi Tabel Source pada file upload user).
    * Validasi wilayah berjenjang menggunakan `WilayahValidatorService`.
    * Simpan data ke tabel EAV (`monthly_submissions`, `monthly_rows`, `monthly_cells`) dalam `DB::transaction()` (*all-or-nothing* — jika ada 1 baris/sel gagal, rollback seluruhnya dan simpan pesan error detail baris/kolom).
  * **Verifikasi:** Uji import file valid, uji file dengan nilai dropdown diubah manual atau wilayah salah (wajib gagal total dengan pesan error jelas), dan uji upload ulang di bulan yang sama (menimpa data lama).
  * **Git Commit:** `feat(bulanan-import): implement background worker for all-or-nothing monthly eav import`

---

## Fase 5: Alur Download Template, Background Import Triwulanan, & Enrichment API KUSUKA

- [ ] **Task 5.1: Generator Download Template Excel Triwulanan untuk User Pusat**
  * Buat halaman bagi user `Pusat` untuk memilih `Tahun` dan `Triwulan (1–4)` lalu mengunduh template triwulanan satkernya.
  * Sistem men-generate file `.xlsx` dengan **baris ke-2** terisi periode yang dipilih dan *dropdown* pilihan dari Tabel Source terbaru.
  * **Verifikasi:** Download template triwulanan setelah memilih periode dan cek hasilnya di Excel.
  * **Git Commit:** `feat(triwulan-download): generate quarterly excel template based on selected period`

- [ ] **Task 5.2: Background Worker Import Data Triwulanan (All-or-Nothing + Validasi NIK 16 Digit)**
  * Buat fitur upload data triwulanan untuk user `Pusat` (pilih Tahun & Triwulan, tanpa jadwal cut-off, otomatis *replace* data lama pada satker & periode yang sama) yang memicu `ImportQuarterlyExcelJob`.
  * Di dalam worker:
    * Validasi struktur 1 *sheet* dan baris awal data (`KELOMPOK_DISULUH` & `PESERTA_DIDIK` mulai baris 7, `MASYARAKAT_DILATIH` mulai baris 6).
    * Validasi kolom kunci NIK (`nik_ketua_kelompok` / `nik` / `nik_kepala_keluarga`) wajib terisi, tepat **16 karakter**, dan **hanya angka**.
    * Validasi wilayah berjenjang via `WilayahValidatorService` (pada `PESERTA_DIDIK`, hanya validasi wilayah peserta didik dan *skip* wilayah orang tua).
    * Simpan ke tabel triwulanan baku dalam `DB::transaction()` (*all-or-nothing*), lalu otomatis dispatch job *enrichment* KUSUKA.
  * **Verifikasi:** Uji upload file triwulanan valid, uji dengan NIK tidak valid (wajib gagal total), dan uji timpa data periode yang sama.
  * **Git Commit:** `feat(triwulan-import): implement background worker for quarterly import with strict nik and wilayah validation`

- [ ] **Task 5.3: Service Integrasi API KUSUKA, Tabel Cache NIK, & Background Enrichment Worker (60 Req/Menit)**
  * Buat `KusukaApiService` yang mengelola login ke `POST https://portaldata.kkp.go.id/api/auth/login` (caching token hingga mendekati timestamp `expired`, lalu auto re-login) dan pemanggilan `GET https://portaldata.kkp.go.id/api/kusuka/list_desil_bppsdmkp?no_kusuka={NIK}`.
  * Buat `EnrichKusukaNikJob` dengan aturan:
    * Lewati NIK yang sudah berstatus `FOUND` di `kusuka_nik_caches` (jangan panggil API lagi). Proses hanya NIK baru atau yang sebelumnya `NOT_FOUND` / `ERROR`.
    * Terapkan **Rate Limiting maksimal 60 request per menit** (`RateLimiter` Laravel).
    * Lakukan **retry otomatis maksimal 3 kali** jika terjadi gangguan jaringan / HTTP 5xx / timeout; tandai `ERROR` jika tetap gagal.
    * Simpan seluruh nilai return API ke kolom *flat* (`kusuka_*`) pada `kusuka_nik_caches`.
  * Sediakan tombol **"Jalankan Ulang Enrichment"** pada halaman Admin untuk memproses ulang NIK yang masih berstatus `NOT_FOUND` atau `ERROR`.
  * **Verifikasi:** Jalankan `php artisan queue:work` di Laragon, uji proses enrichment, pastikan NIK `FOUND` tidak dipanggil ulang pada upload berikutnya, dan pastikan rate limit 60 req/menit berjalan akurat.
  * **Git Commit:** `feat(kusuka-enrichment): implement kusuka api client, nik cache, 60rpm rate limiter, and manual retry`

---

## Fase 6: Tampilan Data Web & Ekspor Excel (Admin, Pusat, Viewer)

- [ ] **Task 6.1: Tampilan Tabel Web & Export Excel Data Bulanan (Admin, Pusat, Viewer)**
  * Buat halaman penelusuran Data Bulanan (filter Satker, Tahun, Bulan, dan Sheet) yang merender data EAV kembali menjadi tabel sesuai struktur kolom versi template periode tersebut.
  * Terapkan isolasi akses: `Viewer` dan `Admin` dapat melihat & mengunduh semua pusat; `Pusat` hanya dapat melihat & mengunduh milik satkernya sendiri.
  * Tambahkan tombol **Export ke Excel** pada setiap tabel sheet data bulanan.
  * **Verifikasi:** Uji tampilan tabel dan unduhan Excel dari sisi `Viewer`, `Pusat`, dan `Admin`.
  * **Git Commit:** `feat(bulanan-view): add monthly data viewer and excel export with role-based scope`

- [ ] **Task 6.2: Tampilan Tabel Web & Export Excel Data Triwulanan + Kolom KUSUKA (Admin & Pusat)**
  * Buat halaman penelusuran Data Triwulanan (filter Satker, Tahun, Triwulan, dan Status KUSUKA) yang menampilkan kolom asli digabungkan (*LEFT JOIN* ke `kusuka_nik_caches`) dengan 10 kolom hasil enrichment `kusuka_*` secara *flat*.
  * Pastikan role `Viewer` tidak memiliki akses ke halaman/endpoint ini; `Admin` bisa akses semua pusat; `Pusat` hanya miliknya sendiri.
  * Tambahkan tombol **Export ke Excel** menggunakan *cursor/chunked export* agar aman untuk kapasitas >40.000 baris (seperti Pusluh).
  * **Verifikasi:** Uji tampilan & export Excel data triwulanan berkapasitas besar di Laragon tanpa melebihi batas memori PHP.
  * **Git Commit:** `feat(triwulan-view): add quarterly data viewer with flat kusuka columns and chunked excel export`

---

## Fase 7: Outbound API untuk Sistem Eksternal & Finalisasi

- [ ] **Task 7.1: Outbound API Autentikasi (`POST /api/auth/login`) & Daftar Data Tersedia (`GET /api/v1/triwulan/available`)**
  * Buat endpoint `POST /api/auth/login` yang memvalidasi kredensial dari tabel `api_clients` dan mengembalikan respons JSON format JWT/Bearer Token lengkap dengan `token` dan `expired` (meniru format dokumentasi API KKP).
  * Buat endpoint terproteksi Bearer Token `GET /api/v1/triwulan/available?tahun=YYYY` yang mengembalikan daftar data triwulanan yang tersedia pada tahun tersebut (`nama_data`, `satker`, `tahun`, `triwulan`, `total_rows`, `enriched_rows`).
  * **Verifikasi:** Uji login dan pengambilan daftar data tersedia menggunakan Postman / cURL.
  * **Git Commit:** `feat(outbound-api): implement bearer token login and available quarterly data endpoint`

- [ ] **Task 7.2: Outbound API Penarikan Data Triwulanan Flat (`GET /api/v1/triwulan/data`)**
  * Buat endpoint terproteksi Bearer Token `GET /api/v1/triwulan/data` dengan parameter wajib `nama_data` (`KELOMPOK_DISULUH`, `MASYARAKAT_DILATIH`, `PESERTA_DIDIK`), `triwulan`, `tahun`, serta paginasi (`page`, `limit`).
  * Kembalikan respons JSON berstruktur **flat** di mana seluruh kolom asli tabel triwulanan dan kolom `kusuka_*` berada sejajar di dalam objek tiap baris data.
  * **Verifikasi:** Uji penarikan data beserta paginasi menggunakan Postman / cURL dan pastikan struktur JSON *flat* sesuai PRD v1.1.
  * **Git Commit:** `feat(outbound-api): implement paginated flat quarterly data retrieval endpoint`

- [ ] **Task 7.3: Skrip Worker Laragon Windows 11 & End-to-End Verification**
  * Buat file skrip `run-workers.bat` di root proyek untuk memudahkan menjalankan 2 worker antrean terpisah di Windows 11 Laragon (`--queue=excel-imports` dan `--queue=kusuka-enrichment`).
  * Lakukan pengujian menyeluruh dari awal hingga akhir (Upload Template → Download Template → Upload Data & Background Import → Enrichment KUSUKA → Export Web → Tarik Data via Outbound API).
  * **Git Commit:** `docs: add windows laragon queue worker script and finalize v1.0 release`
