# Antislop UI Audit

Tanggal audit: 8 Desember 2026

## Cakupan dan metode

Audit ini mencakup seluruh file Blade di `resources/views`, konfigurasi Tailwind CSS v4, dan stylesheet utama proyek. Audit dilakukan tanpa mengubah file tampilan atau CSS yang diaudit. Penilaian menggunakan aturan `antislop` dan `antislop-ui`, terutama konsistensi visual, tujuan penggunaan dekorasi, responsivitas, aksesibilitas, hierarki aksi, dan kualitas utility Tailwind CSS v4.

Tidak ditemukan `DESIGN.md` atau `design.md`. Karena itu, konsistensi tema dinilai berdasarkan token brand yang sudah tersedia di `resources/css/app.css`.

## Konfigurasi tema yang ditemukan

File: `resources/css/app.css`

- Font utama: `Instrument Sans`.
- Token primer: `marine-*`.
- Token informasi dan fokus: `ocean-*`.
- Token sukses atau terverifikasi: `kelp-*`.
- Token pending atau highlight: `garuda-*`.
- Token destruktif atau ditolak: `crimson-*`.
- Utility komponen: `.nav-link`, `.nav-link-active`, `.form-input`, `.form-label`, `.form-error`, `.btn-primary`, `.btn-secondary`, `.btn-table`, `.btn-table-danger`, `.data-table`, dan `.badge-*`.

Temuan konfigurasi:

- Utility komponen sudah menjadi fondasi yang baik, tetapi beberapa view masih mengulang class tombol, input, dan badge secara manual.
- `.nav-link-active` memakai `shadow-sm` dan `ring-1`. Keduanya masih valid di Tailwind CSS v4, bukan utility usang.
- `shadow-sm` masih valid di Tailwind CSS v4. `shadow-xs` dapat dipakai untuk elevasi yang lebih ringan, tetapi penggantian global tidak wajib.
- `ring` masih valid di Tailwind CSS v4. Untuk state keyboard yang lebih eksplisit, gunakan `focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2`.

## Temuan lintas-proyek

### Prioritas tinggi

1. **Konsistensi token warna**

   Banyak view memakai `teal-*`, `emerald-*`, `amber-*`, `red-*`, `blue-*`, `violet-*`, dan warna arbitrary seperti `bg-[#0b5363]`. Warna tersebut tidak mengikuti token brand yang sudah didefinisikan.

   Saran Tailwind v4:

   - `teal-*` atau `#0b5363` menjadi `ocean-*` atau `marine-*`.
   - `emerald-*` menjadi `kelp-*`.
   - `amber-*` menjadi `garuda-*`.
   - `red-*` menjadi `crimson-*`.
   - `blue-*` menjadi `ocean-*`.
   - `violet-*` menjadi `marine-*` atau `ocean-*`, sesuai fungsi.
   - `slate-*` dapat dipertahankan sebagai warna netral jika memang menjadi bagian dari sistem neutral.

2. **R-02, copywriting**

   Karakter em dash ditemukan pada beberapa teks UI, terutama pemisah kode dan nama satker, nilai kosong, serta keterangan tabel. Saran: ganti dengan koma, titik dua, atau copy yang lebih jelas seperti `Belum ditentukan` atau `Belum tersedia`.

3. **Focus state belum seragam**

   Banyak tombol, link aksi, tab, dan tombol ikon hanya memiliki hover state atau tidak memiliki focus state eksplisit. Tambahkan:

   ```text
   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2
   ```

4. **Responsivitas form aksi**

   Beberapa form pencarian dan kumpulan tombol menggunakan `flex gap-3` tanpa `flex-wrap`. Pada layar sempit, input dan tombol dapat menyempit atau bertabrakan. Saran: `flex flex-wrap items-end gap-3`.

### Prioritas sedang

1. Hampir semua card memakai `rounded-2xl` dan `shadow-sm`. Ini masih valid, tetapi hierarki visual menjadi monoton. Pertahankan radius besar untuk panel utama, gunakan `rounded-xl` untuk panel kecil, dan hilangkan shadow pada panel yang sudah memiliki border.
2. Penggunaan `rounded-full` pada badge dan progress bar masih memiliki fungsi yang jelas. Jangan mengubahnya hanya demi menghindari bentuk pill.
3. `auth/login.blade.php` memakai orb `blur-3xl`, gradient, dan shadow besar sekaligus. Sederhanakan dekorasi agar tidak menyerupai pola AI default.
4. Ikon berbasis karakter seperti `⌂`, `⌖`, `▤`, `▥`, `◎`, `◈`, dan `◷` dipakai di navigasi dan statistik. Gunakan satu sistem ikon yang konsisten atau pertahankan label teks tanpa dekorasi tambahan.
5. `welcome.blade.php` masih merupakan template bawaan Laravel dengan warna arbitrary, logo Laravel, dark mode tersendiri, dan motion template. Jika route ini masih dipakai, perlu diselaraskan dengan identitas PRADATA-MQ. Jika tidak dipakai, tandai sebagai legacy.

## Audit per file

### `resources/views/dashboard.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Hero memakai `bg-gradient-to-r` dengan warna arbitrary `#0a5060` dan `#0b3546`, serta `rounded-3xl` dan `shadow-xl`.
- Kartu statistik memakai `cyan`, `emerald`, `amber`, dan `violet`, bukan token tema.
- Ikon statistik berupa karakter dekoratif.
- Banyak card memakai `shadow-sm` dengan pola yang sama.
- Saran class: gunakan `from-marine-800 to-marine-950` atau surface solid, ubah `rounded-3xl` menjadi `rounded-2xl`, petakan warna ke `ocean`, `kelp`, `garuda`, dan `marine`, serta gunakan sistem ikon yang konsisten.

**Perbaikan yang diterapkan:**

- [x] Hero memakai token `marine-*`, radius `rounded-2xl`, dan elevasi `shadow-lg` yang terbatas pada panel utama.
- [x] Warna statistik dan status dipetakan ke token `ocean-*`, `kelp-*`, `garuda-*`, dan `marine-*`.
- [x] Karakter ikon dekoratif dihapus; status warna kecil hanya digunakan sebagai penanda visual non-interaktif.
- [x] Card diseragamkan dengan border dan `rounded-xl`, tanpa shadow berulang pada panel sekunder.
- [x] Link aksi tabel dan alur kerja mendapat focus-visible ring berbasis token `ocean-*`.
- [x] Aksi tabel memakai `min-h-11` untuk memenuhi target sentuh minimum.
- [x] Grid dan spacing diberi state mobile, tablet, dan desktop yang lebih bertahap untuk mencegah panel terlalu padat.
- [x] Directive Blade, variabel, route, loop, dan kondisi tidak diubah.

### `resources/views/role-check.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- `text-teal-700` tidak memakai token tema.
- Card mengikuti pola radius dan shadow yang sama dengan sebagian besar halaman.
- Saran class: `text-ocean-700`; pertimbangkan menghapus shadow jika panel hanya berfungsi sebagai konfirmasi akses.

**Perbaikan yang diterapkan:**

- [x] Warna status akses menggunakan token tema `text-ocean-700`.
- [x] Shadow card dihapus karena panel konfirmasi sudah memiliki border dan tidak memerlukan elevasi tambahan.
- [x] Padding card dibuat responsif dengan `p-6 sm:p-8` agar tetap nyaman pada layar sempit.
- [x] Directive Blade, variabel, dan konten dinamis tidak diubah.

### `resources/views/welcome.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Sebelumnya merupakan template bawaan Laravel dengan warna arbitrary, logo Laravel, dark mode tersendiri, dan motion template.

**Perbaikan yang diterapkan:**

- [x] Warna arbitrary Laravel dihapus dan diganti token brand `marine-*`, `ocean-*`, `kelp-*`, dan `garuda-*`.
- [x] Logo dan copy starter Laravel diganti identitas publik PRADATA-MQ tanpa membuat aset baru.
- [x] Dark mode khusus dan animasi template dihapus agar selaras dengan layout aplikasi.
- [x] Tombol diseragamkan memakai `.btn-primary` dan `.btn-secondary`, dengan target sentuh `min-h-11` serta focus-visible ring.
- [x] Panel utama dan panel pendukung memakai radius, border, dan shadow yang bertingkat tanpa shadow berulang.
- [x] Struktur navigasi, hero, alur kerja, dan footer dibuat responsif tanpa overflow horizontal.
- [x] Directive Blade, variabel, route, loop, dan kondisi tidak diubah.

### `resources/views/layouts/app.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Temuan awal: sidebar mobile memakai `shadow-2xl`, header memakai `backdrop-blur-xl`, ikon navigasi berbasis karakter, serta tombol menu mobile dan tombol keluar belum mempunyai focus-visible ring yang eksplisit.

**Perbaikan yang diterapkan:**

- [x] Elevasi sidebar mobile diturunkan ke `shadow-lg`, overlay tidak lagi memakai blur, dan header memakai `backdrop-blur-sm` agar glass effect tetap menjadi aksen yang terkontrol.
- [x] Ikon karakter navigasi diganti ikon SVG inline dengan gaya stroke yang konsisten dan diberi `aria-hidden` karena label tautan sudah tersedia.
- [x] Tautan navigasi, tombol menu mobile, dan tombol keluar mendapat focus-visible ring berbasis token `ocean` atau `crimson`.
- [x] Tombol menu mobile memakai `min-h-11 min-w-11` untuk target sentuh minimum.
- [x] Tombol keluar memakai utility `.btn-secondary`, dengan state hover/focus destruktif yang tetap jelas.
- [x] Panel notifikasi memakai `rounded-xl` agar berbeda dari panel utama dan tidak menambah elevasi dekoratif.
- [x] Directive Blade, variabel, route, kondisi, `@csrf`, dan perilaku script tidak diubah.

### `resources/views/auth/login.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Container memakai `rounded-[2rem]`, `shadow-2xl shadow-black/30`, gradient, serta dua orb `blur-3xl`.
- Memakai `teal-*` pada beberapa elemen.
- Saran class: `rounded-[2rem]` menjadi `rounded-2xl`, shadow menjadi `shadow-xl` atau `shadow-lg`, pertahankan gradient hanya pada panel branding dengan alasan visual yang jelas, dan ganti `teal-*` menjadi `ocean-*` atau `kelp-*`.
- Label, autocomplete, error message, dan struktur breakpoint sudah baik.

**Perbaikan yang diterapkan:**

- [x] Dekorasi orb `blur-3xl` dihapus; gradient dipertahankan hanya pada panel branding desktop sebagai pembeda hierarki.
- [x] Container utama diseragamkan menjadi `rounded-2xl` dengan `shadow-xl` dan border brand yang lebih terukur.
- [x] Tombol login menggunakan utility `.btn-primary`, target sentuh `min-h-11`, dan focus-visible ring berbasis token `ocean-*`.
- [x] Label serta pesan error menggunakan `.form-label` dan `.form-error`; input dan checkbox memiliki state keyboard yang eksplisit.
- [x] Layout mobile memakai padding dan tinggi minimum bertahap agar form tetap nyaman tanpa overflow pada layar sempit.
- [x] Directive Blade, variabel, route, kondisi, dan `@csrf` tidak diubah.

### `resources/views/dashboard/center-sections.blade.php`
**Perbaikan yang diterapkan:**

- [x] Tab aktif memakai token `ocean-*`, tanpa warna arbitrary.
- [x] Tab dan link aksi memiliki `focus-visible` ring berbasis token `ocean-*`.
- [x] Tab dan link aksi memakai target sentuh minimum `min-h-11`.
- [x] Panel tabel memakai radius `rounded-xl` dan tanpa shadow berulang; tabel tetap memakai utility `.data-table` serta overflow horizontal.
- [x] Nilai keterangan kosong mengganti em dash dengan `Belum tersedia`.
- [x] Script tab hanya diselaraskan ke token warna baru; behavior dan directive Blade tidak diubah.

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Tab aktif memakai `bg-[#0b5363]`.
- Terdapat em dash pada nilai kosong.
- Tab belum memiliki focus-visible ring yang jelas.
- Saran class: `bg-ocean-700` atau `bg-marine-800`, tambahkan focus ring, dan ganti nilai kosong dengan `Belum tersedia` atau tanda baca yang sesuai.
- Dua panel tabel memiliki struktur sangat mirip. Pastikan pengulangan tersebut memang mengikuti kebutuhan data, bukan sekadar template.

### `resources/views/admin/api-clients/form.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Temuan awal: link kembali memakai `text-teal-700`, markup sangat padat, dan kontrol checkbox belum memiliki affordance focus yang konsisten.

**Perbaikan yang diterapkan:**

- [x] Link kembali menggunakan token `text-ocean-700` dengan hover dan focus-visible ring.
- [x] Markup diformat per elemen agar struktur form, error, dan alur aksi mudah diaudit.
- [x] Panel form, input, dan tombol memakai sistem radius, border, dan utility komponen yang seragam.
- [x] Checkbox memakai token `ocean-*`, target sentuh minimum, cursor pointer, serta focus state pada wrapper.
- [x] Tombol aksi memakai `min-h-11`, focus-visible ring, dan form action dapat wrap pada layar sempit.
- [x] Directive Blade, variabel, route, kondisi, `@csrf`, dan perilaku submit tidak diubah.

### `resources/views/admin/api-clients/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Temuan awal: tab aktif memakai warna arbitrary, form pencarian belum dapat wrap, dan tombol aksi tabel belum memiliki target sentuh serta focus state yang konsisten.

**Perbaikan yang diterapkan:**

- [x] Tab aktif menggunakan token `bg-ocean-700` dengan hover dan focus-visible ring.
- [x] Form pencarian memakai `flex flex-wrap items-end gap-3` agar tidak bertabrakan pada layar sempit.
- [x] Tombol tambah, pencarian, ubah, dan hapus memakai target sentuh `min-h-11` serta focus-visible ring berbasis token.
- [x] Panel, tab, form filter, dan pagination memakai border serta radius yang selaras dengan sistem komponen.
- [x] Tabel tetap memakai `.data-table` dan overflow horizontal, dengan markup per baris yang lebih mudah diaudit.
- [x] Directive Blade, variabel, route, loop, kondisi, `@csrf`, dan perilaku hapus tidak diubah.

### `resources/views/admin/kusuka-enrichment/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Temuan awal: status memakai warna bawaan `emerald`, `amber`, `blue`, dan `red`, sementara panel dan tabel belum sepenuhnya memakai utility komponen bersama.

**Perbaikan yang diterapkan:**

- [x] Status `FOUND`, `NOT_FOUND`, `PENDING`, dan `ERROR` dipetakan ke token `kelp`, `garuda`, `ocean`, dan `crimson`.
- [x] Panel status memakai `rounded-xl` dan border tanpa shadow berulang; panel aksi dan tabel tetap memakai elevasi utama yang terukur.
- [x] Error state memakai token `crimson` dan semantic `role="alert"`.
- [x] Tombol retry memakai target sentuh `min-h-11`, focus-visible ring, serta state disabled yang jelas.
- [x] Tabel diseragamkan memakai utility `.data-table` dan tetap responsif dengan `overflow-x-auto`.
- [x] Directive Blade, variabel, route, loop, kondisi, `@csrf`, dan perilaku retry tidak diubah.

### `resources/views/admin/monthly-schedule/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Memakai `teal-*` dan `amber-*` di luar token tema.
- Node timeline berbentuk `rounded-full` dan memiliki fungsi step, sehingga tidak termasuk penggunaan pill dekoratif yang bermasalah.
- Saran class: gunakan `ocean-*`, `kelp-*`, dan `garuda-*`; kurangi shadow pada panel sekunder.

**Perbaikan yang diterapkan:**

- [x] Warna status dan timeline dipetakan dari `teal-*`/`amber-*` ke token `ocean-*`/`garuda-*`.
- [x] Shadow dihapus dari card statistik dan panel timeline; elevasi dibatasi pada panel aturan utama.
- [x] Card utama dan panel sekunder memakai radius bertingkat (`rounded-2xl` dan `rounded-xl`) untuk hierarki yang lebih jelas.
- [x] Tombol perpanjangan memakai target sentuh `min-h-11` dan focus-visible ring berbasis token `ocean-*`.
- [x] Node timeline tetap berbentuk `rounded-full` karena menandai step waktu, bukan badge dekoratif.
- [x] Directive Blade, variabel, route, kondisi, dan `@csrf` tidak diubah.

### `resources/views/admin/templates/monthly.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- File input memakai `file:bg-[#0b5363]`.
- Opsi Satker memakai em dash.
- Heading form memakai `mt-5` setelah awal form, yang berpotensi membuat spacing awal berlebih.
- Saran class: `file:bg-ocean-700` atau `file:bg-marine-800`, ganti em dash dengan koma atau titik dua, dan evaluasi `mt-5`.

**Perbaikan yang diterapkan:**

- [x] File input memakai token `file:bg-ocean-700`, hover state `file:bg-ocean-900`, dan focus-visible ring berbasis token `ocean-*`.
- [x] Opsi Satker mengganti em dash dengan koma tanpa mengubah nilai atau logika pilihan.
- [x] Margin atas heading awal dihapus agar spacing form mengikuti alur panel secara konsisten.
- [x] Form utama memakai border dan `rounded-2xl` tanpa shadow berulang; panel tabel memakai `rounded-xl` tanpa shadow.
- [x] Navigasi template dan tombol submit memakai utility tombol bersama, target sentuh `min-h-11`, serta focus-visible ring.
- [x] Navigasi template dapat wrap pada layar sempit.
- [x] Directive Blade, variabel, route, loop, kondisi, dan `@csrf` tidak diubah.

### `resources/views/admin/templates/quarterly.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- File input memakai warna arbitrary `#0b5363`.
- Opsi Satker memakai em dash.
- Saran class: gunakan token `ocean` atau `marine`, ganti em dash, dan evaluasi spacing heading form.

**Perbaikan yang diterapkan:**

- [x] File input memakai token `file:bg-ocean-700`, hover state `file:bg-ocean-900`, dan focus-visible ring berbasis token `ocean-*`.
- [x] Opsi Satker mengganti em dash dengan koma tanpa mengubah nilai atau logika pilihan.
- [x] Margin atas heading awal dihapus agar spacing form mengikuti alur panel secara konsisten.
- [x] Form utama memakai border dan `rounded-2xl` tanpa shadow berulang; panel tabel memakai `rounded-xl` tanpa shadow.
- [x] Navigasi template dan tombol submit memakai utility tombol bersama, target sentuh `min-h-11`, serta focus-visible ring.
- [x] Navigasi template dapat wrap pada layar sempit.
- [x] Directive Blade, variabel, route, loop, kondisi, dan `@csrf` tidak diubah.

### `resources/views/admin/users/form.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Checkbox memakai `text-teal-600`.
- Opsi Satker memakai em dash.
- Field Satker disembunyikan melalui JavaScript, tetapi sinkronisasi `disabled` belum terlihat.
- Saran class: `text-ocean-600` atau `text-kelp-600`; ganti em dash; saat field tersembunyi, sinkronkan `disabled` agar perilaku keyboard dan submit tetap jelas.

**Perbaikan yang diterapkan:**

- [x] Link kembali memakai token `text-ocean-700` dengan focus-visible ring berbasis token `ocean-*`.
- [x] Checkbox memakai `text-ocean-600`, target sentuh `min-h-11`, dan focus state melalui `focus-within`.
- [x] Opsi Satker mengganti em dash dengan koma tanpa mengubah nilai atau logika pilihan.
- [x] Card form memakai border dan `rounded-2xl` tanpa shadow berulang.
- [x] Tombol aksi memakai utility bersama, target sentuh `min-h-11`, focus-visible ring, dan dapat wrap pada layar sempit.
- [x] Select Satker dinonaktifkan saat field disembunyikan agar tidak ikut navigasi keyboard atau submit ketika role bukan Pusat.
- [x] Directive Blade, variabel, route, loop, kondisi, `@csrf`, dan alur submit tidak diubah.

### `resources/views/admin/users/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Tab aktif memakai `bg-[#0b5363]`.
- Nilai Satker kosong memakai em dash.
- Form pencarian tidak memakai `flex-wrap`.
- Saran class: `bg-ocean-700`, gunakan `Belum ditentukan`, dan tambahkan `flex-wrap`.

**Perbaikan yang diterapkan:**

- [x] Tab aktif menggunakan token `bg-ocean-700`, dengan focus-visible ring pada kedua tab.
- [x] Nilai Satker kosong mengganti em dash dengan `Belum ditentukan`.
- [x] Form pencarian memakai `flex flex-wrap items-end gap-3` dan input responsif pada layar sempit.
- [x] Panel tabel memakai `rounded-xl` dan border tanpa shadow berulang.
- [x] Tombol tambah, cari, ubah, dan hapus memakai target sentuh `min-h-11` serta focus-visible ring berbasis token.
- [x] Aksi tabel dapat wrap pada layar sempit tanpa mengubah route, form method, atau perilaku hapus.
- [x] Tabel tetap memakai utility `.data-table` dan overflow horizontal.
- [x] Directive Blade, variabel, route, loop, kondisi, `@csrf`, dan pagination tidak diubah.

### `resources/views/admin/wilayah/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- File input memakai `file:bg-[#0b5363]`.
- Saran class: gunakan `file:bg-ocean-700` atau `file:bg-marine-800`; pastikan focus state file input terlihat.

**Perbaikan yang diterapkan:**

- [x] File input memakai token `file:bg-ocean-700`, hover state `file:bg-ocean-900`, dan focus-visible ring berbasis token `ocean-*`.
- [x] Card form memakai border dan `rounded-2xl` tanpa shadow berulang.
- [x] Tombol unggah memakai utility `.btn-primary`, target sentuh `min-h-11`, dan focus-visible ring.
- [x] Directive Blade, variabel, route, kondisi, dan `@csrf` tidak diubah.

### `resources/views/monthly-data/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Opsi Satker memakai em dash.
- Tombol filter memakai `h-[50px]` arbitrary.
- Fetch JavaScript hanya melakukan `return` ketika gagal, tanpa feedback visual.
- Saran class: gunakan `min-h-11` atau class tombol terstandar, ganti em dash, dan tambahkan state loading/error untuk pilihan tahun dan bulan.
- Overflow tabel sudah ditangani dengan `overflow-x-auto`.

**Perbaikan yang diterapkan:**

- [x] Opsi Satker mengganti em dash dengan koma tanpa mengubah nilai atau logika pilihan.
- [x] Tombol filter, tabel, dan export mengganti `h-[50px]` dengan `min-h-11` serta focus-visible ring berbasis token.
- [x] Link aksi dan tombol pada halaman memakai focus-visible ring berbasis token `ocean-*`.
- [x] Panel filter, hasil tabel, dan empty state memakai border serta radius bertingkat tanpa shadow berulang.
- [x] Empty state periode memakai token `garuda-*` untuk status belum tersedia.
- [x] Fetch pilihan tahun dan bulan memiliki feedback loading serta error yang terlihat dan dapat dibaca screen reader.
- [x] Tabel tetap memakai utility `.data-table` dan overflow horizontal.
- [x] Directive Blade, variabel, route, loop, kondisi, dan struktur filter tidak diubah.

### `resources/views/pusat/monthly-template/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Banyak memakai `teal-*`, `red-*`, dan `amber-*` di luar token.
- List instruksi memakai bullet literal `•`.
- Progress bar `rounded-full` fungsional dan dapat dipertahankan.
- Auto reload lima detik hanya diberi indikasi melalui badge.
- Saran class: gunakan `ocean`, `kelp`, `garuda`, dan `crimson`; gunakan semantic `<ul class="list-disc ...">`; tambahkan penjelasan bahwa status diperbarui otomatis.

**Perbaikan yang diterapkan:**

- [x] Warna informasi dipetakan dari `teal-*` ke token `ocean-*`, status pending ke `garuda-*`, dan status error ke `crimson-*`.
- [x] Progress bar tetap memakai `rounded-full` karena menunjukkan persentase pemrosesan; warnanya memakai token `ocean-*`/`crimson-*`.
- [x] List instruksi menggunakan `<ul class="list-disc ...">` tanpa bullet literal.
- [x] Badge proses menjelaskan bahwa riwayat diperbarui otomatis setiap 5 detik.
- [x] Panel sekunder memakai `rounded-xl` dan border tanpa shadow berulang.
- [x] Tombol unduh dan unggah memakai target sentuh `min-h-11` serta focus-visible ring berbasis token.
- [x] Inline style progress bar yang sudah ada dipertahankan karena diperlukan untuk lebar progres dinamis; tidak ada inline CSS baru.
- [x] Directive Blade, variabel, route, loop, kondisi, dan `@csrf` tidak diubah.

### `resources/views/pusat/quarterly-template/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Memakai `teal-*`, `red-*`, dan `amber-*` di luar token.
- Instruksi memakai bullet literal `•`.
- Progress bar `rounded-full` fungsional.
- Saran class: gunakan token `ocean`, `kelp`, `garuda`, dan `crimson`; gunakan semantic list; buat status auto-refresh lebih eksplisit.

**Perbaikan yang diterapkan:**

- [x] Warna informasi dipetakan dari `teal-*` ke token `ocean-*`, status pending ke `garuda-*`, dan status error ke `crimson-*`.
- [x] Progress bar tetap memakai `rounded-full` karena menunjukkan persentase pemrosesan; warnanya memakai token `ocean-*`/`crimson-*`.
- [x] List instruksi menggunakan `<ul class="list-disc ...">` tanpa bullet literal.
- [x] Badge proses menjelaskan bahwa riwayat diperbarui otomatis setiap 5 detik.
- [x] Panel sekunder memakai `rounded-xl` dan border tanpa shadow berulang.
- [x] Tombol unduh dan unggah memakai target sentuh `min-h-11` serta focus-visible ring berbasis token.
- [x] Inline style progress bar yang sudah ada dipertahankan karena diperlukan untuk lebar progres dinamis; tidak ada inline CSS baru.
- [x] Directive Blade, variabel, route, loop, kondisi, dan `@csrf` tidak diubah.

### `resources/views/quarterly-data/index.blade.php`

- **Status:** Selesai diperbaiki pada 8 Desember 2026.
- Opsi Satker memakai em dash.
- Header grup KUSUKA memakai `bg-[#233b50]`.
- Tombol filter memakai `h-[50px]` arbitrary.
- Saran class: gunakan `bg-marine-800` atau `bg-marine-900`, ganti em dash, dan gunakan `min-h-11` atau class tombol terstandar.
- Link eksternal sudah memakai `target="_blank"` dan `rel="noopener noreferrer"`.

**Perbaikan yang diterapkan:**

- [x] Opsi Satker mengganti em dash dengan koma tanpa mengubah nilai atau logika pilihan.
- [x] Header grup KUSUKA memakai token `bg-marine-800`.
- [x] Tombol filter dan export mengganti `h-[50px]` dengan `min-h-11` serta focus-visible ring berbasis token `ocean-*`.
- [x] Link eksternal mendapat focus-visible ring tanpa mengubah `target="_blank"` atau `rel="noopener noreferrer"`.
- [x] Panel filter dan tabel memakai border serta radius bertingkat tanpa shadow berulang.
- [x] Empty state memakai token `garuda-*` dan radius `rounded-xl`.
- [x] Tabel tetap memakai utility `.data-table` dan overflow horizontal.
- [x] Directive Blade, variabel, route, loop, kondisi, dan struktur tabel tidak diubah.

## Checklist antislop-ui

- [ ] Palette seluruh view berasal dari token `@theme` atau alasan brand tertulis.
- [ ] Accent hanya dipakai pada momen hierarki penting.
- [ ] Copy bebas dari em dash dan dekorasi emoji atau karakter yang tidak diperlukan.
- [ ] Section rhythm tidak hanya mengulang template card yang sama.
- [ ] Tidak ada gradient default tanpa fungsi hierarki.
- [ ] Glass, glow, shadow, dan radius berada dalam dosis yang terkontrol.
- [ ] Semua navigasi dan interactive element memiliki tujuan atau behavior yang jelas.
- [ ] Empty, loading, dan error state menjelaskan kondisi serta langkah berikutnya.
- [ ] Layout diuji pada breakpoint mobile, keyboard-only, dan tanpa mouse.
- [ ] Semua angka dan status berasal dari data nyata atau diberi label sebagai placeholder.

## Urutan perbaikan yang disarankan

1. Ganti semua warna arbitrary dan semantic color bawaan dengan token `@theme`.
2. Hapus em dash dari copy UI.
3. Tambahkan `focus-visible` state pada tombol, tab, link aksi, dan kontrol form.
4. Perbaiki form `flex` agar dapat wrap pada breakpoint kecil.
5. Sederhanakan login decoration dan kurangi shadow/glass yang tidak memiliki fungsi.
6. Ganti ikon karakter dengan sistem ikon yang konsisten.
7. Tambahkan feedback loading dan error pada filter asynchronous.
8. Evaluasi kembali `welcome.blade.php` sebagai halaman legacy atau selaraskan dengan brand PRADATA-MQ.

## Kesimpulan

Fondasi UI proyek sudah cukup konsisten melalui utility komponen di `app.css`, penggunaan border, empty state, tabel responsif, dan struktur role-based. Risiko antislop terbesar adalah fragmentasi warna di luar `@theme`, penggunaan gradient atau glow dekoratif pada login dan dashboard, pengulangan radius dan shadow, em dash dalam copy, serta focus state yang belum seragam. Audit ini hanya mencatat temuan dan tidak mengubah file UI lain.