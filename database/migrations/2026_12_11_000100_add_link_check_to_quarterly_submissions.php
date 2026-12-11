<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->enum('link_check_status', ['pending', 'processing', 'completed', 'failed'])
                ->default('pending')
                ->after('enrichment_status')
                ->index();
            $table->unsignedBigInteger('link_check_cursor')->default(0)->after('link_check_status');
            $table->unsignedInteger('link_check_total')->default(0)->after('link_check_cursor');
            $table->unsignedInteger('link_check_failed')->default(0)->after('link_check_total');
            $table->timestamp('link_check_checked_at')->nullable()->after('link_check_failed');
        });

        Schema::create('quarterly_link_failures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quarterly_submission_id')->constrained()->cascadeOnDelete();
            $table->string('source_table');
            $table->unsignedBigInteger('source_id');
            $table->string('record_label')->nullable();
            $table->string('column_name');
            $table->text('url');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->enum('reason', ['format', 'unreachable']);
            $table->timestamps();
            $table->unique(['quarterly_submission_id', 'source_id', 'column_name'], 'quarterly_link_failure_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quarterly_link_failures');

        Schema::table('quarterly_submissions', function (Blueprint $table) {
            $table->dropColumn([
                'link_check_status',
                'link_check_cursor',
                'link_check_total',
                'link_check_failed',
                'link_check_checked_at',
            ]);
        });
    }
};
