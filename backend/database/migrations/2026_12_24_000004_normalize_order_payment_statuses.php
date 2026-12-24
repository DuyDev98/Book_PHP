<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('donhang')
            ->where('TrangThaiThanhToan', 'DaThanhToan')
            ->update([
                'TrangThaiThanhToan' => 'paid',
                'paid_at' => DB::raw('COALESCE(paid_at, NgayDat)'),
            ]);

        DB::table('donhang')
            ->where('TrangThaiThanhToan', 'ChoXacNhanCK')
            ->whereNotNull('payment_reported_at')
            ->update(['TrangThaiThanhToan' => 'pending_verify']);

        DB::table('donhang')
            ->whereIn('TrangThaiThanhToan', ['ChuaThanhToan', 'ChoXacNhanCK'])
            ->update(['TrangThaiThanhToan' => 'pending']);

        DB::table('donhang')
            ->whereNull('TrangThaiThanhToan')
            ->update(['TrangThaiThanhToan' => 'pending']);

        Schema::table('donhang', function (Blueprint $table) {
            $table->string('TrangThaiThanhToan', 30)->default('pending')->change();
        });
    }

    public function down(): void
    {
        DB::table('donhang')
            ->where('TrangThaiThanhToan', 'pending_verify')
            ->update(['TrangThaiThanhToan' => 'ChoXacNhanCK']);

        DB::table('donhang')
            ->where('TrangThaiThanhToan', 'pending')
            ->update(['TrangThaiThanhToan' => 'ChuaThanhToan']);

        DB::table('donhang')
            ->where('TrangThaiThanhToan', 'paid')
            ->update(['TrangThaiThanhToan' => 'DaThanhToan']);

        Schema::table('donhang', function (Blueprint $table) {
            $table->string('TrangThaiThanhToan', 30)->default('ChuaThanhToan')->change();
        });
    }
};
