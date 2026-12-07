<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('triwulan');
            $table->unsignedInteger('processed_rows')->default(0)->after('total_rows');
        });
    }

    public function down(): void
    {
        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'processed_rows']);
        });
    }
};
