<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quarterly_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('satker_id')->constrained()->cascadeOnDelete();
            $table->enum('nama_data', ['KELOMPOK_DISULUH', 'MASYARAKAT_DILATIH', 'PESERTA_DIDIK']);
            $table->unsignedInteger('version');
            $table->string('file_path');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['satker_id', 'nama_data', 'version'], 'quarterly_template_version_unique');
        });

        Schema::create('quarterly_template_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quarterly_template_id')->constrained()->cascadeOnDelete();
            $table->string('column_name');
            $table->string('allowed_value');
            $table->timestamps();
            $table->unique(['quarterly_template_id', 'column_name', 'allowed_value'], 'quarterly_reference_unique');
        });

        Schema::create('quarterly_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('satker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quarterly_template_id')->constrained()->restrictOnDelete();
            $table->enum('nama_data', ['KELOMPOK_DISULUH', 'MASYARAKAT_DILATIH', 'PESERTA_DIDIK']);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('triwulan');
            $table->enum('import_status', ['pending', 'processing', 'success', 'failed'])->default('pending')->index();
            $table->enum('enrichment_status', ['pending', 'processing', 'completed'])->default('pending')->index();
            $table->unsignedInteger('total_rows')->default(0);
            $table->text('error_message')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['satker_id', 'nama_data', 'tahun', 'triwulan'], 'quarterly_submission_period_index');
        });

        Schema::create('kusuka_nik_caches', function (Blueprint $table) {
            $table->string('nik', 16)->primary();
            $table->enum('kusuka_status_pencarian', ['FOUND', 'NOT_FOUND', 'PENDING', 'ERROR'])->default('PENDING')->index();
            $table->string('kusuka_no_kusuka')->nullable();
            $table->string('kusuka_nama_pelaku_kp')->nullable();
            $table->string('kusuka_jenis_pelaku_kp')->nullable();
            $table->string('kusuka_profesi_utama_text')->nullable();
            $table->string('kusuka_prov_text')->nullable();
            $table->string('kusuka_kab_text')->nullable();
            $table->string('kusuka_bentuk_bu_text')->nullable();
            $table->string('kusuka_status_text')->nullable();
            $table->string('kusuka_desil_nasional')->nullable();
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quarterly_kelompok_disuluh', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quarterly_submission_id')->constrained()->cascadeOnDelete();
            foreach (['no', 'no_balai', 'satminkal', 'provinsi', 'kab_kota', 'nama_kelompok', 'ketua_kelompok'] as $column) {
                $table->text($column)->nullable();
            }
            $table->string('nik_ketua_kelompok', 16)->index();
            foreach (['kelamin_ketua_kelompok', 'kelas_kelompok', 'no_reg_kelompok', 'bidang_usaha', 'jumlah_l', 'jumlah_p', 'jumlah_total', 'alamat_jalan', 'alamat_desa', 'alamat_kecamatan', 'nama_penyuluh', 'no_telp_penyuluh', 'jenjang_penyuluh', 'link_profil', 'link_pengesahan', 'link_piagam'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });

        Schema::create('quarterly_masyarakat_dilatih', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quarterly_submission_id')->constrained()->cascadeOnDelete();
            foreach (['no', 'penyelenggara', 'nama'] as $column) {
                $table->text($column)->nullable();
            }
            $table->string('nik', 16)->index();
            foreach (['tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'pendidikan_terakhir', 'telepon', 'alamat', 'provinsi', 'kab_kota', 'bidang_pelatihan', 'jenis_pelatihan', 'dukungan_program', 'nama_pelatihan', 'tanggal_pelatihan', 'no_sertifikat', 'link_sertifikat', 'no_kusuka', 'metode_pelatihan'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });

        Schema::create('quarterly_peserta_didik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quarterly_submission_id')->constrained()->cascadeOnDelete();
            foreach (['nama', 'angkatan', 'tingkat', 'status', 'lokasi', 'tanggal_sk_do_tanggal_sk_skorsing', 'tanggal_sk_aktif_kembali_tanggal_masuk_setelah_skorsing', 'nit_nis', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama', 'address', 'desa_kel', 'kecamatan', 'provinsi', 'kota_kab', 'kode_pos', 'phone1', 'satuan_pendidikan', 'kampus_induk', 'prodi', 'prodi_sh', 'prodi_comb', 'tahun_lulus', 'level', 'jenjang', 'asal_sekolah', 'asal_usul', 'nama_ayah', 'nama_ibu', 'alamat_ortu', 'desa_kel_2', 'kecamatan3', 'kabupaten_kota', 'kode_pos5', 'telp', 'pekerjaan_ayah', 'pekerjaan_ibu'] as $column) {
                $table->text($column)->nullable();
            }
            $table->string('nik_kepala_keluarga', 16)->index();
            foreach (['nomor_kusuka', 'nama_pemilik_kusuka', 'hubungan_pemilik_kusuka_dengan_peserta_didik', 'nama_wali_apabila_kk_tidak_bersama_orangtua', 'pekerjaan_wali', 'nik_peserta_didik', 'nisn'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quarterly_peserta_didik');
        Schema::dropIfExists('quarterly_masyarakat_dilatih');
        Schema::dropIfExists('quarterly_kelompok_disuluh');
        Schema::dropIfExists('kusuka_nik_caches');
        Schema::dropIfExists('quarterly_submissions');
        Schema::dropIfExists('quarterly_template_references');
        Schema::dropIfExists('quarterly_templates');
    }
};
