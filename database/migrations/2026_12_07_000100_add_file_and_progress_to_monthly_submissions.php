<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_submissions', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('bulan');
            $table->unsignedInteger('total_rows')->default(0)->after('error_message');
            $table->unsignedInteger('processed_rows')->default(0)->after('total_rows');
        });
    }

    public function down(): void
    {
        Schema::table('monthly_submissions', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'total_rows', 'processed_rows']);
        });
    }
};
