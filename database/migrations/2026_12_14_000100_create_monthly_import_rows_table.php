<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_submissions', function (Blueprint $table) {
            $table->unsignedInteger('failed_rows')->default(0);
        });

        Schema::create('monthly_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monthly_template_sheet_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('payload');
            $table->longText('gagal_import')->nullable();
            $table->unique(['monthly_submission_id', 'monthly_template_sheet_id', 'row_number'], 'monthly_import_sheet_row_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_import_rows');

        Schema::table('monthly_submissions', function (Blueprint $table) {
            $table->dropColumn('failed_rows');
        });
    }
};
