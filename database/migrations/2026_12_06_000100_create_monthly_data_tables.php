<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('satker_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('file_path');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['satker_id', 'version']);
        });

        Schema::create('monthly_template_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sheet_index');
            $table->string('sheet_name');
            $table->string('title_row_1')->nullable();
            $table->timestamps();
            $table->unique(['monthly_template_id', 'sheet_index']);
            $table->unique(['monthly_template_id', 'sheet_name']);
        });

        Schema::create('monthly_template_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_template_sheet_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('column_index');
            $table->string('column_name');
            $table->enum('wilayah_level', ['none', 'provinsi', 'kab_kota', 'kecamatan', 'desa'])->default('none');
            $table->boolean('has_source_reference')->default(false);
            $table->timestamps();
            $table->unique(['monthly_template_sheet_id', 'column_index'], 'monthly_sheet_column_index_unique');
        });

        Schema::create('monthly_template_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_template_column_id')->constrained()->cascadeOnDelete();
            $table->string('allowed_value');
            $table->timestamps();
            $table->unique(['monthly_template_column_id', 'allowed_value'], 'monthly_column_allowed_value_unique');
        });

        Schema::create('monthly_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->boolean('is_extended')->default(false);
            $table->foreignId('extended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tahun', 'bulan']);
        });

        Schema::create('monthly_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('satker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monthly_template_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->enum('status', ['pending', 'processing', 'success', 'failed'])->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['satker_id', 'tahun', 'bulan']);
        });

        Schema::create('monthly_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monthly_template_sheet_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('row_number');
            $table->unique(['monthly_submission_id', 'monthly_template_sheet_id', 'row_number'], 'monthly_submission_sheet_row_unique');
        });

        Schema::create('monthly_cells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_row_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monthly_template_column_id')->constrained()->restrictOnDelete();
            $table->text('cell_value')->nullable();
            $table->unique(['monthly_row_id', 'monthly_template_column_id'], 'monthly_row_column_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_cells');
        Schema::dropIfExists('monthly_rows');
        Schema::dropIfExists('monthly_submissions');
        Schema::dropIfExists('monthly_periods');
        Schema::dropIfExists('monthly_template_references');
        Schema::dropIfExists('monthly_template_columns');
        Schema::dropIfExists('monthly_template_sheets');
        Schema::dropIfExists('monthly_templates');
    }
};
