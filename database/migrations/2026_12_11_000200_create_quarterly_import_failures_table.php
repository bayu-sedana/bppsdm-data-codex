<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->unsignedInteger('failed_rows')->default(0)->after('processed_rows');
        });

        Schema::create('quarterly_import_failures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quarterly_submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('payload');
            $table->text('gagal_import');
            $table->timestamps();
            $table->unique(['quarterly_submission_id', 'row_number'], 'quarterly_import_failure_row_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quarterly_import_failures');

        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->dropColumn('failed_rows');
        });
    }
};
