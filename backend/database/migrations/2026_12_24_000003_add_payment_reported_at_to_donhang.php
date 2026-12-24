<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            if (! Schema::hasColumn('donhang', 'payment_reported_at')) {
                $table->dateTime('payment_reported_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            if (Schema::hasColumn('donhang', 'payment_reported_at')) {
                $table->dropColumn('payment_reported_at');
            }
        });
    }
};
