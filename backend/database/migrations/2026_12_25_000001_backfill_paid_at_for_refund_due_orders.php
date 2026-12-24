<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('donhang')
            ->whereIn('TrangThaiThanhToan', ['paid', 'CanHoanTien'])
            ->whereNull('paid_at')
            ->update([
                'paid_at' => DB::raw('NgayDat'),
            ]);
    }

    public function down(): void
    {
        // No destructive rollback for backfilled timestamps.
    }
};
