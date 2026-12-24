<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1. Lưu "ảnh chụp" quy tắc voucher tại thời điểm đặt hàng (ThongTinGiamGia) vào bảng donhang
     *    để việc tính lại tiền đơn cũ không bị ảnh hưởng khi Admin sửa/xóa/tắt voucher sau này.
     * 2. Bổ sung cột GioiHanMoiKhach (tùy chọn) cho bảng magiamgia để giới hạn số lần mỗi khách được dùng 1 mã.
     */
    public function up(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            if (! Schema::hasColumn('donhang', 'ThongTinGiamGia')) {
                $table->json('ThongTinGiamGia')->nullable()->after('SoTienGiam');
            }
        });

        if (Schema::hasTable('magiamgia')) {
            Schema::table('magiamgia', function (Blueprint $table) {
                if (! Schema::hasColumn('magiamgia', 'GioiHanMoiKhach')) {
                    $table->unsignedInteger('GioiHanMoiKhach')->nullable()->after('SoLuong');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            if (Schema::hasColumn('donhang', 'ThongTinGiamGia')) {
                $table->dropColumn('ThongTinGiamGia');
            }
        });

        if (Schema::hasTable('magiamgia')) {
            Schema::table('magiamgia', function (Blueprint $table) {
                if (Schema::hasColumn('magiamgia', 'GioiHanMoiKhach')) {
                    $table->dropColumn('GioiHanMoiKhach');
                }
            });
        }
    }
};
