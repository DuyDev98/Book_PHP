<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            if (! Schema::hasColumn('donhang', 'payment_ref')) {
                $table->string('payment_ref', 64)->nullable()->unique();
            }
            if (! Schema::hasColumn('donhang', 'paid_at')) {
                $table->dateTime('paid_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            if (Schema::hasColumn('donhang', 'payment_ref')) {
                $table->dropUnique(['payment_ref']);
                $table->dropColumn('payment_ref');
            }
            if (Schema::hasColumn('donhang', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });
    }
};
