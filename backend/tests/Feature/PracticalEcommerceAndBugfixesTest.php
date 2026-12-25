<?php

namespace Tests\Feature;

use App\Models\ChiTietDonHang;
use App\Models\ChiTietGioHang;
use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\GioHang;
use App\Models\MaGiamGia;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PracticalEcommerceAndBugfixesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('VaiTro', 'admin')->firstOrFail();
        $this->customerUser = User::where('VaiTro', 'customer')->firstOrFail();
    }

    /**
     * 1. Vá lỗi 500 khi Admin xóa sách đã từng phát sinh trong đơn hàng
     */
    public function test_cannot_delete_book_that_exists_in_order_history(): void
    {
        $book = Sach::create([
            'TenSach' => 'Sách Có Đơn Hàng Không Được Xóa',
            'GiaBan' => 120000,
            'SoLuongTon' => 10,
        ]);

        $order = DonHang::create([
            'MaKH' => $this->customerUser->khachHang->MaKH,
            'NgayDat' => now(),
            'TongTien' => 150000,
            'PhiVanChuyen' => 30000,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'ChoDuyet',
        ]);

        ChiTietDonHang::create([
            'MaDH' => $order->MaDH,
            'MaSach' => $book->MaSach,
            'SoLuong' => 1,
            'DonGia' => 120000,
        ]);

        $res = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/sach/{$book->MaSach}");
        $res->assertStatus(400);
        $this->assertDatabaseHas('sach', ['MaSach' => $book->MaSach]);
    }

    /**
     * 2. Vá lỗi âm kho khi Admin khôi phục đơn hàng từ Đã hủy mà kho không đủ sách
     */
    public function test_cannot_restore_cancelled_order_when_stock_is_insufficient(): void
    {
        $book = Sach::create([
            'TenSach' => 'Sách Kiểm Tra Chống Âm Kho',
            'GiaBan' => 100000,
            'SoLuongTon' => 1,
        ]);

        $order = DonHang::create([
            'MaKH' => $this->customerUser->khachHang->MaKH,
            'NgayDat' => now(),
            'TongTien' => 330000,
            'PhiVanChuyen' => 30000,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'Đã hủy',
        ]);

        ChiTietDonHang::create([
            'MaDH' => $order->MaDH,
            'MaSach' => $book->MaSach,
            'SoLuong' => 3,
            'DonGia' => 100000,
        ]);

        $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$order->MaDH}/status", [
            'TrangThai' => 'Đang giao',
        ])->assertStatus(400);

        $res = $this->actingAs($this->admin, 'sanctum')->putJson("/api/orders/{$order->MaDH}/status", [
            'TrangThai' => DonHang::CHO_DUYET,
        ]);

        $res->assertStatus(400);
        $this->assertEquals(1, $book->fresh()->SoLuongTon);
        $this->assertEquals('Đã hủy', $order->fresh()->TrangThai);
    }

    /**
     * 3. Vá lỗi Null Pointer (500) khi tài khoản không có hồ sơ KhachHang gọi xóa giỏ hàng
     */
    public function test_admin_without_khachhang_profile_does_not_crash_cart_endpoints(): void
    {
        $pureAdmin = User::create([
            'Username' => 'pure_admin_no_kh',
            'PassWord' => Hash::make('123456'),
            'VaiTro' => 'admin',
        ]);
        $this->assertNull($pureAdmin->khachHang);

        $resClear = $this->actingAs($pureAdmin, 'sanctum')->deleteJson('/api/cart/clear');
        $resClear->assertStatus(200);

        $resRemove = $this->actingAs($pureAdmin, 'sanctum')->deleteJson('/api/cart/item/1');
        $resRemove->assertStatus(200);
    }

    /**
     * 4. Chặn vòng lặp phân cấp danh mục cha - con
     */
    public function test_category_cannot_set_itself_or_descendant_as_parent(): void
    {
        $parent = DanhMuc::create(['TenDanhMuc' => 'Danh Mục Cha Test', 'ParentID' => null]);
        $child = DanhMuc::create(['TenDanhMuc' => 'Danh Mục Con Test', 'ParentID' => $parent->MaDanhMuc]);

        // Chọn chính nó làm cha
        $resSelf = $this->actingAs($this->admin, 'sanctum')->putJson("/api/danhmuc/{$parent->MaDanhMuc}", [
            'TenDanhMuc' => 'Danh Mục Cha Test',
            'ParentID' => $parent->MaDanhMuc,
        ]);
        $resSelf->assertStatus(422);

        // Chọn danh mục con làm cha (tạo vòng lặp)
        $resCycle = $this->actingAs($this->admin, 'sanctum')->putJson("/api/danhmuc/{$parent->MaDanhMuc}", [
            'TenDanhMuc' => 'Danh Mục Cha Test',
            'ParentID' => $child->MaDanhMuc,
        ]);
        $resCycle->assertStatus(422);
    }

    /**
     * 5. Vá lỗ hổng bảo mật Google Firebase Login (chặn giả mạo email không cần token hợp lệ)
     */
    public function test_google_login_enforces_real_token_verification(): void
    {
        // Không gửi idToken -> 422
        $this->postJson('/api/auth/google-firebase', [
            'email' => 'an.nguyen@example.com',
        ])->assertStatus(422);

        // Gửi idToken giả mạo (lần 1 -> 400) và idToken hợp lệ (lần 2 -> 200)
        Http::fake([
            'identitytoolkit.googleapis.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'INVALID_ID_TOKEN']], 400)
                ->push([
                    'users' => [[
                        'email' => 'verified.reader@example.com',
                        'displayName' => 'Độc Giả Xác Thực',
                    ]],
                ], 200),
            'oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_token'], 400),
        ]);

        $this->postJson('/api/auth/google-firebase', [
            'email' => 'an.nguyen@example.com',
            'idToken' => 'fake_forged_token',
        ])->assertStatus(401);

        $okRes = $this->postJson('/api/auth/google-firebase', [
            'idToken' => 'valid_firebase_jwt_token',
        ]);
        $okRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertNotEmpty($okRes->json('data.token'));
    }

    /**
     * 6. Lọc khoảng giá tính đúng theo Giá Sale thực bán
     */
    public function test_book_price_filter_uses_effective_sale_price(): void
    {
        $saleBook = new Sach([
            'TenSach' => 'Sách Sale Nửa Giá Test Filter',
            'GiaBan' => 240000,
            'PhanTramGiamGia' => 50,
            'SoLuongTon' => 15,
        ]);
        $saleBook->tinhGiaSale(); // GiaSale = 120000
        $saleBook->save();

        $res = $this->getJson('/api/sach?q=Sách+Sale+Nửa+Giá+Test+Filter&max_price=130000');
        $res->assertStatus(200);
        $ids = array_column($res->json('data'), 'MaSach');
        $this->assertContains($saleBook->MaSach, $ids);
    }

    /**
     * 7. Mã giảm giá (Voucher BOOK2026), Mua ngay độc lập (không xóa giỏ cũ), COD & Hoàn voucher khi hủy đơn
     */
    public function test_coupon_buy_now_cod_and_cancel_refunds_coupon_usage(): void
    {
        $coupon = MaGiamGia::where('Code', 'BOOK2026')->firstOrFail();
        $initialUsed = $coupon->DaSuDung;

        // Kiểm tra áp dụng mã khi chưa đủ đơn tối thiểu 299k -> 400
        $this->postJson('/api/coupons/apply', [
            'Code' => 'BOOK2026',
            'subtotal' => 200000,
        ])->assertStatus(400);

        // Đủ điều kiện >= 299k -> giảm 30.000đ
        $this->postJson('/api/coupons/apply', [
            'Code' => 'BOOK2026',
            'subtotal' => 350000,
        ])->assertStatus(200)->assertJsonPath('data.discount_amount', 30000);

        // Chuẩn bị 1 món có sẵn trong giỏ hàng để chứng minh chế độ buy_now KHÔNG xóa giỏ hàng cũ
        $books = Sach::where('SoLuongTon', '>=', 10)->take(2)->get();
        $cartBook = $books[0];
        $buyNowBook = Sach::create([
            'TenSach' => 'Sách Mua Ngay Giá 350K',
            'GiaBan' => 350000,
            'SoLuongTon' => 10,
        ]);

        $cart = GioHang::firstOrCreate(
            ['MaKH' => $this->customerUser->khachHang->MaKH],
            ['NgayTao' => now()]
        );
        ChiTietGioHang::updateOrCreate(
            ['MaGioHang' => $cart->MaGioHang, 'MaSach' => $cartBook->MaSach],
            ['SoLuong' => 1]
        );

        // Đặt hàng Mua Ngay kèm mã BOOK2026 & thanh toán COD
        $orderRes = $this->actingAs($this->customerUser, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => '55 Giải Phóng, Hà Nội',
            'MaGiamGia' => 'BOOK2026',
            'PhuongThucThanhToan' => 'COD',
            'buy_now' => true,
            'items' => [
                ['MaSach' => $buyNowBook->MaSach, 'SoLuong' => 1],
            ],
        ]);

        $orderRes->assertStatus(201);
        $orderId = $orderRes->json('data.MaDH');
        $this->assertEquals(320000, (float) $orderRes->json('data.TongTien')); // 350k - 30k + freeship (0)
        $this->assertEquals('COD', $orderRes->json('data.PhuongThucThanhToan'));
        $this->assertEquals(DonHang::TT_PENDING, $orderRes->json('data.TrangThaiThanhToan'));
        $this->assertEquals($initialUsed + 1, $coupon->fresh()->DaSuDung);

        // Món cũ trong giỏ hàng vẫn được giữ nguyên
        $this->assertDatabaseHas('chitietgiohang', [
            'MaGioHang' => $cart->MaGioHang,
            'MaSach' => $cartBook->MaSach,
        ]);

        // Khách hủy đơn -> hoàn lại kho & hoàn lại lượt dùng mã giảm giá
        $this->actingAs($this->customerUser, 'sanctum')
            ->putJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(200);

        $this->assertEquals(10, $buyNowBook->fresh()->SoLuongTon);
        $this->assertEquals($initialUsed, $coupon->fresh()->DaSuDung);
    }

    /**
     * 8. Đánh giá 1-5 Sao, huy hiệu "Đã mua hàng" & Sách liên quan
     */
    public function test_star_rating_verified_buyer_badge_and_related_books(): void
    {
        $book = Sach::where('SoLuongTon', '>', 2)->firstOrFail();

        // Tạo đơn mua cho khách hàng để được chứng nhận "Đã mua hàng"
        $order = DonHang::create([
            'MaKH' => $this->customerUser->khachHang->MaKH,
            'NgayDat' => now(),
            'TongTien' => 150000,
            'PhiVanChuyen' => 0,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'Đã giao',
        ]);
        ChiTietDonHang::create([
            'MaDH' => $order->MaDH,
            'MaSach' => $book->MaSach,
            'SoLuong' => 1,
            'DonGia' => 150000,
        ]);

        // Gửi đánh giá 4 sao
        $commentRes = $this->actingAs($this->customerUser, 'sanctum')->postJson('/api/binhluan', [
            'MaSach' => $book->MaSach,
            'SoSao' => 4,
            'NoiDung' => 'Nội dung sách rất thực tế và trình bày đẹp!',
        ]);
        $commentRes->assertStatus(201);
        $maBL = $commentRes->json('data.MaBL');

        // Admin duyệt bình luận
        $this->actingAs($this->admin, 'sanctum')->putJson("/api/binhluan/{$maBL}/status", [
            'TrangThai' => 'approved',
        ])->assertStatus(200);

        // Xem chi tiết sách -> thấy bình luận 4 sao kèm da_mua_hang = true
        $detailRes = $this->getJson("/api/sach/{$book->MaSach}");
        $detailRes->assertStatus(200);
        $approvedComments = collect($detailRes->json('data.binh_luans'));
        $found = $approvedComments->firstWhere('MaBL', $maBL);
        $this->assertNotNull($found);
        $this->assertEquals(4, $found['SoSao']);
        $this->assertTrue($found['da_mua_hang']);

        // API Sách liên quan
        $relatedRes = $this->getJson("/api/sach/related/{$book->MaSach}");
        $relatedRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertNotEmpty($relatedRes->json('data'));
    }

    /**
     * 9. Tủ sách yêu thích (Wishlist), Đổi mật khẩu & Quản trị Voucher + Khách hàng
     */
    public function test_wishlist_change_password_and_admin_coupon_customer_endpoints(): void
    {
        $book = Sach::firstOrFail();

        // Toggle Wishlist: Thêm -> Xóa
        $addWish = $this->actingAs($this->customerUser, 'sanctum')->postJson('/api/wishlist/toggle', [
            'MaSach' => $book->MaSach,
        ]);
        $addWish->assertStatus(200);
        $firstLikedState = $addWish->json('data.liked');

        $secondWish = $this->actingAs($this->customerUser, 'sanctum')->postJson('/api/wishlist/toggle', [
            'MaSach' => $book->MaSach,
        ]);
        $secondWish->assertStatus(200)->assertJsonPath('data.liked', ! $firstLikedState);

        $this->actingAs($this->customerUser, 'sanctum')->getJson('/api/wishlist')->assertStatus(200);

        // Đổi mật khẩu: sai mật khẩu hiện tại -> 400
        $this->actingAs($this->customerUser, 'sanctum')->putJson('/api/auth/change-password', [
            'current_password' => 'wrong_old_pass',
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ])->assertStatus(400);

        // Đổi mật khẩu đúng -> 200
        $this->actingAs($this->customerUser, 'sanctum')->putJson('/api/auth/change-password', [
            'current_password' => '123456',
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ])->assertStatus(200);
        $this->assertTrue(Hash::check('newpass123', $this->customerUser->fresh()->PassWord));

        // Admin CRUD Voucher & Quản lý Khách hàng
        $createCoupon = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/coupons', [
            'Code' => 'TESTFLASH40',
            'MoTa' => 'Voucher kiểm thử tự động',
            'LoaiGiam' => 'fixed',
            'GiaTriGiam' => 40000,
            'DonToiThieu' => 200000,
            'SoLuong' => 50,
            'TrangThai' => true,
        ]);
        $createCoupon->assertStatus(201);
        $couponId = $createCoupon->json('data.MaMGG');

        $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/admin/coupons/{$couponId}")->assertStatus(200);

        $custList = $this->actingAs($this->admin, 'sanctum')->getJson('/api/admin/customers');
        $custList->assertStatus(200)->assertJsonPath('success', true);
        $firstCustId = $custList->json('data.0.MaKH');
        $this->actingAs($this->admin, 'sanctum')->getJson("/api/admin/customers/{$firstCustId}")->assertStatus(200);
    }
}
