<?php

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\LoaiSach;
use App\Models\MaGiamGia;
use App\Models\NhaXuatBan;
use App\Models\Sach;
use App\Models\TacGia;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinancialAndDeleteIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('VaiTro', 'admin')->firstOrFail();
        $this->customer = User::where('VaiTro', 'customer')->firstOrFail();
    }

    /**
     * 1. Chặn khách giả mạo PhiVanChuyen = 0 khi đơn dưới 250.000đ
     */
    public function test_client_cannot_tamper_shipping_fee(): void
    {
        $book = Sach::create([
            'TenSach' => 'Sách 100K Kiểm Tra Ship',
            'GiaBan' => 100000,
            'SoLuongTon' => 10,
        ]);

        $res = $this->actingAs($this->customer, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => '123 Cầu Giấy, Hà Nội',
            'PhiVanChuyen' => 0, // Cố tình gian lận phí ship = 0
            'buy_now' => true,
            'items' => [
                ['MaSach' => $book->MaSach, 'SoLuong' => 1],
            ],
        ]);

        $res->assertStatus(201);
        $this->assertEquals(30000, (float) $res->json('data.PhiVanChuyen'));
        $this->assertEquals(130000, (float) $res->json('data.TongTien'));
    }

    /**
     * 2. Chặn khách tự hủy đơn đã thanh toán; Admin hủy đơn đã thanh toán phải chuyển sang CanHoanTien
     */
    public function test_paid_order_blocks_customer_cancel_and_tracks_refund_when_admin_cancels(): void
    {
        $book = Sach::create([
            'TenSach' => 'Sách Đã Thanh Toán',
            'GiaBan' => 260000,
            'SoLuongTon' => 5,
        ]);

        $res = $this->actingAs($this->customer, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => '88 Láng Hạ, Hà Nội',
            'PhuongThucThanhToan' => 'COD',
            'buy_now' => true,
            'items' => [
                ['MaSach' => $book->MaSach, 'SoLuong' => 1],
            ],
        ]);
        $res->assertStatus(201);
        $orderId = $res->json('data.MaDH');
        $this->assertEquals(4, $book->fresh()->SoLuongTon);

        $order = DonHang::findOrFail($orderId);
        $order->PhuongThucThanhToan = 'VIETQR';
        $order->TrangThaiThanhToan = DonHang::TT_PAID;
        $order->paid_at = now();
        $order->save();

        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId}/status", [
            'TrangThai' => 'Đang xử lý',
        ])->assertStatus(200);

        // Khách cố tình bấm hủy đơn đã thu tiền -> bị chặn 400, kho không bị cộng oan
        $this->actingAs($this->customer, 'sanctum')
            ->putJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(400);
        $this->assertEquals(4, $book->fresh()->SoLuongTon);

        // Cũng không cho Admin xóa bớt món trên đơn đã thu tiền (tránh lệch tiền khách đã trả)
        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/orders/{$orderId}/items/{$book->MaSach}")
            ->assertStatus(400);

        // Admin hủy đơn -> hoàn kho & tự động gắn nhãn CanHoanTien
        $cancelRes = $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId}/status", [
            'TrangThai' => 'Đã hủy',
        ]);
        $cancelRes->assertStatus(200);
        $this->assertEquals(5, $book->fresh()->SoLuongTon);
        $this->assertEquals(DonHang::TT_CAN_HOAN_TIEN, $cancelRes->json('data.TrangThaiThanhToan'));

        // Sau khi kế toán chuyển trả tiền -> đánh dấu DaHoanTien, từ đây cấm khôi phục lại đơn
        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId}/status", [
            'TrangThai' => 'Đã hủy',
            'TrangThaiThanhToan' => 'DaHoanTien',
        ])->assertStatus(200);

        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId}/status", [
            'TrangThai' => DonHang::CHO_DUYET,
        ])->assertStatus(400);
    }

    /**
     * 3. Chặn lùi trạng thái phi nghiệp vụ (Đã giao -> ChoDuyet) và chống hủy trùng 2 lần làm phình tồn kho
     */
    public function test_blocks_invalid_backward_transition_and_double_cancel_stock_inflation(): void
    {
        $book = Sach::create([
            'TenSach' => 'Sách Chống Hủy Trùng',
            'GiaBan' => 150000,
            'SoLuongTon' => 10,
        ]);

        $res = $this->actingAs($this->customer, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => 'Hà Nội',
            'buy_now' => true,
            'items' => [['MaSach' => $book->MaSach, 'SoLuong' => 2]],
        ]);
        $orderId = $res->json('data.MaDH');
        $this->assertEquals(8, $book->fresh()->SoLuongTon);

        // Hủy lần 1 -> kho về 10
        $this->actingAs($this->customer, 'sanctum')->putJson("/api/orders/{$orderId}/cancel")->assertStatus(200);
        $this->assertEquals(10, $book->fresh()->SoLuongTon);

        // Hủy lần 2 -> 400, kho giữ nguyên 10 (không phình lên 12)
        $this->actingAs($this->customer, 'sanctum')->putJson("/api/orders/{$orderId}/cancel")->assertStatus(400);
        $this->assertEquals(10, $book->fresh()->SoLuongTon);

        // Đã hủy là trạng thái cuối: khóa cứng không cho chuyển sang ChoDuyet, Đang xử lý, Đang giao hoặc Đã giao
        foreach ([DonHang::CHO_DUYET, DonHang::DANG_XU_LY, DonHang::DANG_GIAO, DonHang::DA_GIAO] as $blockedRestoreStatus) {
            $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId}/status", [
                'TrangThai' => $blockedRestoreStatus,
            ])->assertStatus(400);
        }
        $this->actingAs($this->admin)
            ->post(route('admin.orders.status', $orderId), ['trang_thai' => DonHang::CHO_DUYET])
            ->assertSessionHas('error');
        $this->assertEquals(10, $book->fresh()->SoLuongTon);
        $this->assertSame(DonHang::DA_HUY, DonHang::findOrFail($orderId)->TrangThai);

        // Tạo đơn mới giao thành công -> kiểm tra khóa cứng trạng thái Đã giao
        $res2 = $this->actingAs($this->customer, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => 'Hà Nội',
            'buy_now' => true,
            'items' => [['MaSach' => $book->MaSach, 'SoLuong' => 2]],
        ]);
        $orderId2 = $res2->json('data.MaDH');
        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId2}/status", [
            'TrangThai' => DonHang::DANG_XU_LY,
        ])->assertStatus(200);
        // Từ Đang xử lý không được lùi ngược về ChoDuyet
        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId2}/status", [
            'TrangThai' => DonHang::CHO_DUYET,
        ])->assertStatus(400);

        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId2}/status", [
            'TrangThai' => DonHang::DANG_GIAO,
        ])->assertStatus(200);
        // Từ Đang giao không được lùi ngược về ChoDuyet hoặc Đang xử lý
        foreach ([DonHang::CHO_DUYET, DonHang::DANG_XU_LY] as $backwardStatus) {
            $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId2}/status", [
                'TrangThai' => $backwardStatus,
            ])->assertStatus(400);
        }
        $this->actingAs($this->admin)->post(route('admin.orders.status', $orderId2), [
            'trang_thai' => DonHang::CHO_DUYET,
        ])->assertSessionHas('error');
        $this->assertSame(DonHang::DANG_GIAO, DonHang::findOrFail($orderId2)->TrangThai);

        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId2}/status", [
            'TrangThai' => DonHang::DA_GIAO,
        ])->assertStatus(200);

        // Từ Đã giao bị khóa cố định: không được đổi sang bất kỳ trạng thái nào (kể cả ChoDuyet hay Đã hủy)
        foreach ([DonHang::CHO_DUYET, DonHang::DANG_XU_LY, DonHang::DANG_GIAO, DonHang::DA_HUY] as $targetStatus) {
            $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId2}/status", [
                'TrangThai' => $targetStatus,
            ])->assertStatus(400);
        }

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$orderId2}/cancel")
            ->assertStatus(400);

        $this->assertSame(DonHang::DA_GIAO, DonHang::findOrFail($orderId2)->TrangThai);
    }

    public function test_cancelled_order_is_locked_as_final_and_keeps_voucher_and_stock_restored(): void
    {
        $coupon = MaGiamGia::create([
            'Code' => 'FINALCANCEL1',
            'MoTa' => 'Voucher 1 lượt dùng',
            'LoaiGiam' => 'fixed',
            'GiaTriGiam' => 20000,
            'DonToiThieu' => 100000,
            'SoLuong' => 1,
            'GioiHanMoiKhach' => 1,
            'DaSuDung' => 0,
            'TrangThai' => true,
        ]);

        $book = Sach::create([
            'TenSach' => 'Sách Đã Hủy Là Trạng Thái Cuối',
            'GiaBan' => 150000,
            'SoLuongTon' => 5,
        ]);

        $res = $this->actingAs($this->customer, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => 'Hà Nội',
            'MaGiamGia' => 'FINALCANCEL1',
            'buy_now' => true,
            'items' => [['MaSach' => $book->MaSach, 'SoLuong' => 1]],
        ]);
        $res->assertStatus(201);
        $orderId = $res->json('data.MaDH');
        $this->assertSame(1, $coupon->fresh()->DaSuDung);

        // Hủy đơn -> hoàn lượt voucher về 0 và kho về 5
        $this->actingAs($this->customer, 'sanctum')->putJson("/api/orders/{$orderId}/cancel")->assertStatus(200);
        $this->assertSame(0, $coupon->fresh()->DaSuDung);
        $this->assertSame(5, $book->fresh()->SoLuongTon);

        // Không cho phép chuyển từ Đã hủy sang bất kỳ trạng thái hoạt động nào
        foreach ([DonHang::CHO_DUYET, DonHang::DANG_XU_LY, DonHang::DANG_GIAO, DonHang::DA_GIAO] as $target) {
            $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$orderId}/status", [
                'TrangThai' => $target,
            ])->assertStatus(400);
        }

        $this->assertSame(DonHang::DA_HUY, DonHang::findOrFail($orderId)->TrangThai);
        $this->assertSame(0, $coupon->fresh()->DaSuDung);
        $this->assertSame(5, $book->fresh()->SoLuongTon);
    }

    /**
     * 4. Snapshot voucher bảo vệ đơn cũ khi Admin sửa giá trị voucher, chặn xóa/đổi mã voucher đã dùng & giới hạn lượt mỗi khách
     */
    public function test_coupon_snapshot_immutability_delete_protection_and_per_customer_limit(): void
    {
        $coupon = MaGiamGia::create([
            'Code' => 'SNAP50K',
            'MoTa' => 'Giảm 50K đơn từ 200K (tối đa 1 lần/khách)',
            'LoaiGiam' => 'fixed',
            'GiaTriGiam' => 50000,
            'DonToiThieu' => 200000,
            'SoLuong' => 10,
            'GioiHanMoiKhach' => 1,
            'DaSuDung' => 0,
            'TrangThai' => true,
        ]);

        $bookA = Sach::create(['TenSach' => 'Sách A 220K', 'GiaBan' => 220000, 'SoLuongTon' => 10]);
        $bookB = Sach::create(['TenSach' => 'Sách B 100K', 'GiaBan' => 100000, 'SoLuongTon' => 10]);

        // Đặt đơn 320K (BookA + BookB), giảm 50K, freeship -> 270K
        $orderRes = $this->actingAs($this->customer, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => 'Hà Nội',
            'MaGiamGia' => 'SNAP50K',
            'buy_now' => true,
            'items' => [
                ['MaSach' => $bookA->MaSach, 'SoLuong' => 1],
                ['MaSach' => $bookB->MaSach, 'SoLuong' => 1],
            ],
        ]);
        $orderRes->assertStatus(201);
        $orderId = $orderRes->json('data.MaDH');
        $this->assertEquals(270000, (float) $orderRes->json('data.TongTien'));

        // Cùng khách hàng dùng lại mã SNAP50K lần 2 -> bị chặn do GioiHanMoiKhach = 1
        $this->actingAs($this->customer, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => 'Hà Nội',
            'MaGiamGia' => 'SNAP50K',
            'buy_now' => true,
            'items' => [['MaSach' => $bookA->MaSach, 'SoLuong' => 1]],
        ])->assertStatus(400);

        // Chặn xóa cứng voucher đã phát sinh đơn hàng
        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/coupons/{$coupon->MaMGG}")
            ->assertStatus(400);

        // Chặn đổi Code của voucher đã phát sinh đơn hàng
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/coupons/{$coupon->MaMGG}", ['Code' => 'RENAMED50K'])
            ->assertStatus(400);

        // Admin sửa GiaTriGiam của voucher từ 50K xuống 10K cho các đơn tương lai
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/coupons/{$coupon->MaMGG}", ['GiaTriGiam' => 10000])
            ->assertStatus(200);

        // Admin xóa bớt BookB (100K) khỏi đơn cũ -> còn BookA (220K >= 200K):
        // Đơn cũ PHẢI vẫn được giảm 50K theo snapshot lúc đặt (220K - 50K + 30K ship = 200K), KHÔNG bị tụt xuống 10K!
        $delItemRes = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/orders/{$orderId}/items/{$bookB->MaSach}");
        $delItemRes->assertStatus(200);
        $this->assertEquals(50000, (float) $delItemRes->json('data.SoTienGiam'));
        $this->assertEquals(200000, (float) $delItemRes->json('data.TongTien'));
    }

    /**
     * 5. Chặn xóa Danh mục / Tác giả / NXB / Loại sách đang có sách hoặc danh mục con liên kết
     */
    public function test_blocks_deleting_catalog_entities_in_use(): void
    {
        $parentCat = DanhMuc::create(['TenDanhMuc' => 'DM Cha Bảo Vệ']);
        $childCat = DanhMuc::create(['TenDanhMuc' => 'DM Con Bảo Vệ', 'ParentID' => $parentCat->MaDanhMuc]);
        $author = TacGia::create(['TenTG' => 'Tác Giả Đang Có Sách']);
        $publisher = NhaXuatBan::create(['TenNXB' => 'NXB Đang Có Sách']);
        $bookType = LoaiSach::create(['TenLoaiSach' => 'Loại Bìa Đang Có Sách']);

        $book = Sach::create([
            'TenSach' => 'Sách Liên Kết Danh Mục',
            'GiaBan' => 99000,
            'SoLuongTon' => 5,
            'MaDanhMuc' => $childCat->MaDanhMuc,
            'MaTG' => $author->MaTG,
            'MaNXB' => $publisher->MaNXB,
            'MaLoaiSach' => $bookType->MaLoaiSach,
        ]);

        // Tất cả đều phải bị chặn (400) khi đang có dữ liệu phụ thuộc
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/danhmuc/{$parentCat->MaDanhMuc}")->assertStatus(400);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/danhmuc/{$childCat->MaDanhMuc}")->assertStatus(400);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/tacgia/{$author->MaTG}")->assertStatus(400);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/nhaxuatban/{$publisher->MaNXB}")->assertStatus(400);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/loaisach/{$bookType->MaLoaiSach}")->assertStatus(400);

        // Sau khi xóa sách chưa từng có đơn, mới xóa được các danh mục rỗng theo thứ tự con -> cha
        $book->delete();
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/danhmuc/{$childCat->MaDanhMuc}")->assertStatus(200);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/danhmuc/{$parentCat->MaDanhMuc}")->assertStatus(200);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/tacgia/{$author->MaTG}")->assertStatus(200);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/nhaxuatban/{$publisher->MaNXB}")->assertStatus(200);
        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/loaisach/{$bookType->MaLoaiSach}")->assertStatus(200);
    }

    /**
     * 6. Chặn đặt trạng thái hoàn tiền (CanHoanTien / DaHoanTien) cho đơn hủy chưa từng thu tiền (tránh cộng ảo doanh thu)
     */
    public function test_unpaid_cancelled_order_cannot_be_marked_refund_due_or_refunded(): void
    {
        $order = DonHang::create([
            'MaKH' => $this->customer->khachHang->MaKH,
            'NgayDat' => now(),
            'TongTien' => 500000,
            'PhiVanChuyen' => 0,
            'PhuongThucThanhToan' => 'COD',
            'TrangThaiThanhToan' => DonHang::TT_PENDING,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::DA_HUY,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", [
                'TrangThai' => DonHang::DA_HUY,
                'TrangThaiThanhToan' => DonHang::TT_CAN_HOAN_TIEN,
            ])
            ->assertStatus(409);

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", [
                'TrangThai' => DonHang::DA_HUY,
                'TrangThaiThanhToan' => DonHang::TT_DA_HOAN_TIEN,
            ])
            ->assertStatus(409);

        $this->assertSame(DonHang::TT_PENDING, $order->fresh()->TrangThaiThanhToan);
        $this->assertNull($order->fresh()->paid_at);
    }

    /**
     * 7. Đơn VietQR cũ (pending) có thể được Admin xác nhận thủ công sang paid rồi hoàn tất giao hàng
     */
    public function test_legacy_vietqr_order_can_be_manually_confirmed_paid_and_delivered(): void
    {
        $order = DonHang::create([
            'MaKH' => $this->customer->khachHang->MaKH,
            'NgayDat' => now(),
            'TongTien' => 230000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::DANG_GIAO,
        ]);

        // Chưa xác nhận tiền -> không cho hoàn tất giao
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", ['TrangThai' => DonHang::DA_GIAO])
            ->assertStatus(409);

        // Admin xác nhận đã nhận tiền thủ công -> gán paid & paid_at
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", [
                'TrangThai' => DonHang::DANG_GIAO,
                'TrangThaiThanhToan' => DonHang::TT_PAID,
            ])
            ->assertOk()
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_PAID);

        $this->assertNotNull($order->fresh()->paid_at);

        // Sau đó hoàn tất giao hàng thành công
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", ['TrangThai' => DonHang::DA_GIAO])
            ->assertOk();
    }
}
