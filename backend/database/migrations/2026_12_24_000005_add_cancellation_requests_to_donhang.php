<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            if (! Schema::hasColumn('donhang', 'cancellation_request_status')) {
                $table->string('cancellation_request_status', 20)->nullable();
            }
            if (! Schema::hasColumn('donhang', 'cancellation_request_reason')) {
                $table->string('cancellation_request_reason', 500)->nullable();
            }
            if (! Schema::hasColumn('donhang', 'cancellation_requested_at')) {
                $table->dateTime('cancellation_requested_at')->nullable();
            }
            if (! Schema::hasColumn('donhang', 'cancellation_request_reviewed_at')) {
                $table->dateTime('cancellation_request_reviewed_at')->nullable();
            }
            if (! Schema::hasColumn('donhang', 'cancellation_request_admin_note')) {
                $table->string('cancellation_request_admin_note', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        $columns = [
            'cancellation_request_status',
            'cancellation_request_reason',
            'cancellation_requested_at',
            'cancellation_request_reviewed_at',
            'cancellation_request_admin_note',
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('donhang', $column)) {
                Schema::table('donhang', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
