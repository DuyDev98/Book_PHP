<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bổ sung các tính năng thương mại điện tử thực tế (tương thích ngược 100%):
     * 1. Bảng magiamgia (Voucher / Coupon khuyến mãi)
     * 2. Bảng yeuthich (Tủ sách yêu thích / Wishlist)
     * 3. Cột SoSao (1-5 sao) cho bảng binhluan
     * 4. Cột MaGiamGia, SoTienGiam, PhuongThucThanhToan, TrangThaiThanhToan cho bảng donhang
     */
    public function up(): void
    {
        if (! Schema::hasTable('magiamgia')) {
            Schema::create('magiamgia', function (Blueprint $table) {
                $table->increments('MaMGG');
                $table->string('Code', 50)->unique();
                $table->string('MoTa', 255)->nullable();
                $table->string('LoaiGiam', 20)->default('fixed'); // 'fixed' | 'percent'
                $table->decimal('GiaTriGiam', 10, 2)->default(0);
                $table->decimal('GiamToiDa', 10, 2)->nullable();
                $table->decimal('DonToiThieu', 12, 2)->default(0);
                $table->integer('SoLuong')->default(100);
                $table->integer('DaSuDung')->default(0);
                $table->dateTime('NgayBatDau')->nullable();
                $table->dateTime('NgayKetThuc')->nullable();
                $table->boolean('TrangThai')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('yeuthich')) {
            Schema::create('yeuthich', function (Blueprint $table) {
                $table->unsignedInteger('MaKH');
                $table->unsignedInteger('MaSach');
                $table->timestamps();

                $table->primary(['MaKH', 'MaSach']);
                $table->foreign('MaKH')->references('MaKH')->on('khachhang')->onDelete('cascade');
                $table->foreign('MaSach')->references('MaSach')->on('sach')->onDelete('cascade');
            });
        }

        Schema::table('binhluan', function (Blueprint $table) {
            if (! Schema::hasColumn('binhluan', 'SoSao')) {
                $table->unsignedTinyInteger('SoSao')->default(5)->after('MaSach');
            }
        });

        Schema::table('donhang', function (Blueprint $table) {
            if (! Schema::hasColumn('donhang', 'MaGiamGia')) {
                $table->string('MaGiamGia', 50)->nullable()->after('PhiVanChuyen');
            }
            if (! Schema::hasColumn('donhang', 'SoTienGiam')) {
                $table->decimal('SoTienGiam', 10, 2)->default(0)->after('MaGiamGia');
            }
            if (! Schema::hasColumn('donhang', 'PhuongThucThanhToan')) {
                $table->string('PhuongThucThanhToan', 30)->default('COD')->after('SoTienGiam');
            }
            if (! Schema::hasColumn('donhang', 'TrangThaiThanhToan')) {
                $table->string('TrangThaiThanhToan', 30)->default('ChuaThanhToan')->after('PhuongThucThanhToan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('donhang', function (Blueprint $table) {
            $cols = [];
            foreach (['MaGiamGia', 'SoTienGiam', 'PhuongThucThanhToan', 'TrangThaiThanhToan'] as $col) {
                if (Schema::hasColumn('donhang', $col)) {
                    $cols[] = $col;
                }
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('binhluan', function (Blueprint $table) {
            if (Schema::hasColumn('binhluan', 'SoSao')) {
                $table->dropColumn('SoSao');
            }
        });

        Schema::dropIfExists('yeuthich');
        Schema::dropIfExists('magiamgia');
    }
};
