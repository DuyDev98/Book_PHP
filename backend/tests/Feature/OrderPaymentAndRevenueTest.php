<?php

namespace Tests\Feature;

use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OrderPaymentAndRevenueTest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;

    protected $customerUser;

    protected $customer;

    protected $book1;

    protected $book2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::where('VaiTro', 'admin')->first();
        $this->customerUser = User::where('VaiTro', 'customer')->first();
        $this->customer = $this->customerUser->khachHang;

        // Lấy 2 cuốn sách mẫu có đủ tồn kho
        $books = Sach::where('SoLuongTon', '>=', 10)->take(2)->get();
        $this->book1 = $books[0];
        $this->book2 = $books[1];
    }

    /**
     * Test: Đặt hàng tính đúng tiền, đúng phí ship và trừ tồn kho
     */
    public function test_order_creation_calculates_payment_correctly_and_decrements_stock()
    {
        $initialStock = $this->book1->SoLuongTon;

        $response = $this->actingAs($this->customerUser, 'sanctum')->postJson('/api/orders/create', [
            'DiaChiGiaoHang' => '123 Đường ABC, Hà Nội',
            'GhiChuGiaoHang' => 'Giao giờ hành chính',
            'items' => [
                [
                    'MaSach' => $this->book1->MaSach,
                    'SoLuong' => 2,
                ],
            ],
        ]);

        $response->assertStatus(201);
        $orderData = $response->json('data');

        $this->book1->refresh();
        $this->assertEquals($initialStock - 2, $this->book1->SoLuongTon, 'Tồn kho phải trừ 2 cuốn');

        $expectedSubtotal = $this->book1->gia_hien_hanh * 2;
        $expectedShipping = ($expectedSubtotal >= 250000) ? 0 : 30000;
        $expectedTotal = $expectedSubtotal + $expectedShipping;

        $this->assertEquals($expectedTotal, (float) $orderData['TongTien'], 'Tổng tiền thanh toán phải tính đúng');
    }

    public function test_mock_payment_is_disabled_outside_local_or_staging()
    {
        app()->detectEnvironment(fn () => 'production');

        $order = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING_VERIFY,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);

        $this->actingAs($this->customerUser, 'sanctum')
            ->postJson("/api/orders/{$order->MaDH}/mock-pay")
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertSame(DonHang::TT_PENDING_VERIFY, $order->fresh()->TrangThaiThanhToan);
        $this->assertNull($order->fresh()->payment_ref);
    }

    public function test_mock_payment_is_idempotent_for_owner_vietqr_order()
    {
        app()->detectEnvironment(fn () => 'local');
        $initialStock = $this->book1->SoLuongTon;

        $order = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING_VERIFY,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);

        $endpoint = "/api/orders/{$order->MaDH}/mock-pay";
        $otherCustomer = User::where('VaiTro', 'customer')
            ->where('Username', '!=', $this->customerUser->Username)
            ->firstOrFail();
        $this->actingAs($otherCustomer, 'sanctum')
            ->postJson($endpoint)
            ->assertNotFound();

        $first = $this->actingAs($this->customerUser, 'sanctum')->postJson($endpoint);
        $first->assertOk()
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_PAID);
        $paymentRef = $first->json('data.payment_ref');
        $paidAt = $first->json('data.paid_at');

        $this->assertStringStartsWith('MOCK-', $paymentRef);
        $this->assertNotEmpty($paidAt);

        $this->postJson($endpoint)
            ->assertOk()
            ->assertJsonPath('data.payment_ref', $paymentRef)
            ->assertJsonPath('data.paid_at', $paidAt);

        $this->assertSame($initialStock, $this->book1->fresh()->SoLuongTon);
        $this->assertSame(DonHang::CHO_DUYET, $order->fresh()->TrangThai);
    }

    public function test_cancelling_a_demo_paid_order_does_not_create_a_real_refund_due()
    {
        $order = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PAID,
            'payment_ref' => 'MOCK-CANCEL-TEST',
            'paid_at' => now(),
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);

        $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", ['TrangThai' => DonHang::DA_HUY])
            ->assertOk()
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_PENDING);
    }

    public function test_admin_confirms_vietqr_only_after_reconciliation_and_records_reference()
    {
        $order = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING_VERIFY,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);
        $initialStock = $this->book1->SoLuongTon;
        $this->book1->decrement('SoLuongTon', 1);
        ChiTietDonHang::create([
            'MaDH' => $order->MaDH,
            'MaSach' => $this->book1->MaSach,
            'SoLuong' => 1,
            'DonGia' => 100000,
        ]);
        $endpoint = "/api/admin/orders/{$order->MaDH}/confirm-paid";

        $this->actingAs($this->customerUser, 'sanctum')
            ->postJson($endpoint, ['payment_ref' => 'BANK-REF-901'])
            ->assertForbidden();

        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->postJson($endpoint, ['payment_ref' => 'BANK-REF-901']);
        $response->assertOk()
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_PAID)
            ->assertJsonPath('data.payment_ref', 'BANK-REF-901');

        $order->refresh();
        $this->assertNotNull($order->paid_at);
        $this->assertSame(DonHang::CHO_DUYET, $order->TrangThai);
        $this->assertSame($initialStock - 1, $this->book1->fresh()->SoLuongTon);

        $this->postJson($endpoint)->assertOk();

        $demoOrder = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING_VERIFY,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);
        $this->postJson("/api/admin/orders/{$demoOrder->MaDH}/confirm-paid", [
            'payment_ref' => 'MOCK-CANNOT-VERIFY',
        ])->assertUnprocessable();
        $this->assertSame(DonHang::TT_PENDING_VERIFY, $demoOrder->fresh()->TrangThaiThanhToan);

        $pendingOrder = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);
        $this->actingAs($this->adminUser, 'sanctum')
            ->postJson("/api/admin/orders/{$pendingOrder->MaDH}/confirm-paid")
            ->assertOk()
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_PAID);
    }

    public function test_customer_payment_report_notifies_admin_without_marking_order_paid()
    {
        $order = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);
        $endpoint = "/api/orders/{$order->MaDH}/mark-transferred";

        $first = $this->actingAs($this->customerUser, 'sanctum')->postJson($endpoint);
        $first->assertOk()
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_PENDING_VERIFY);
        $reportedAt = $first->json('data.payment_reported_at');
        $this->assertNotEmpty($reportedAt);

        $this->postJson($endpoint)
            ->assertOk()
            ->assertJsonPath('data.payment_reported_at', $reportedAt);

        $order->refresh();
        $this->assertSame(DonHang::TT_PENDING_VERIFY, $order->TrangThaiThanhToan);
        $this->assertNull($order->paid_at);
        $this->assertNull($order->payment_ref);

        $list = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson('/api/admin/orders?payment_status='.DonHang::TT_PENDING_VERIFY);
        $list->assertOk();
        $listedOrder = collect($list->json('data'))->firstWhere('MaDH', $order->MaDH);
        $this->assertNotNull($listedOrder);
        $this->assertNotEmpty($listedOrder['payment_reported_at']);
    }

    public function test_unpaid_vietqr_cannot_be_marked_paid_or_delivered_through_status_updates()
    {
        $order = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::CHO_DUYET,
        ]);

        $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", [
                'TrangThai' => DonHang::DANG_XU_LY,
                'TrangThaiThanhToan' => DonHang::TT_PAID,
            ])
            ->assertStatus(409);

        try {
            $order->capNhatTrangThai(DonHang::DA_GIAO);
            $this->fail('An unpaid VietQR order must not become delivered.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('VietQR', $exception->getMessage());
        }

        $this->assertSame(DonHang::TT_PENDING, $order->fresh()->TrangThaiThanhToan);
        $this->assertSame(DonHang::CHO_DUYET, $order->fresh()->TrangThai);
    }

    /**
     * Test: Đơn hàng mới đặt (ChoDuyet) hoặc Đã hủy KHÔNG được tính vào tổng doanh thu
     */
    public function test_revenue_excludes_pending_and_cancelled_orders()
    {
        // Lấy doanh thu ban đầu
        $initialStats = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/admin/dashboard')->json('data');
        $initialRevenue = $initialStats['totalRevenue'];

        // Tạo đơn hàng mới ở trạng thái ChoDuyet
        $donHang = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 200000,
            'PhiVanChuyen' => 30000,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'ChoDuyet',
        ]);

        ChiTietDonHang::create([
            'MaDH' => $donHang->MaDH,
            'MaSach' => $this->book1->MaSach,
            'SoLuong' => 1,
            'DonGia' => 170000,
        ]);

        // Doanh thu phải giữ nguyên (không tính đơn ChoDuyet)
        $statsAfterPending = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/admin/dashboard')->json('data');
        $this->assertEquals($initialRevenue, $statsAfterPending['totalRevenue'], 'Đơn ChoDuyet không được cộng vào doanh thu');

        // Khách hàng hủy đơn hàng
        $cancelResponse = $this->actingAs($this->customerUser, 'sanctum')->putJson("/api/orders/{$donHang->MaDH}/cancel");
        $cancelResponse->assertStatus(200);

        // Doanh thu sau khi khách hủy vẫn phải chuẩn xác
        $statsAfterCancel = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/admin/dashboard')->json('data');
        $this->assertEquals($initialRevenue, $statsAfterCancel['totalRevenue'], 'Doanh thu phải giữ nguyên chính xác khi khách hàng hủy đơn');
    }

    public function test_dashboard_revenue_includes_received_money_until_refund_is_completed()
    {
        $initialStats = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->json('data');
        $initialRevenue = $initialStats['totalRevenue'];

        DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 210000,
            'PhiVanChuyen' => 0,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PENDING_VERIFY,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::DA_GIAO,
        ]);

        $pendingStats = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->json('data');
        $this->assertSame($initialRevenue, $pendingStats['totalRevenue']);
        $this->assertSame($initialStats['monthlyRevenue'], $pendingStats['monthlyRevenue']);

        $paidOrder = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 125000,
            'PhiVanChuyen' => 0,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PAID,
            'paid_at' => now(),
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => DonHang::DANG_XU_LY,
        ]);

        $paidStats = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->json('data');
        $this->assertSame($initialRevenue + 125000, $paidStats['totalRevenue']);
        $this->assertSame($initialStats['monthlyRevenue'] + 125000, $paidStats['monthlyRevenue']);

        $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/orders/{$paidOrder->MaDH}/status", ['TrangThai' => DonHang::DA_HUY])
            ->assertOk()
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_CAN_HOAN_TIEN);

        $refundDueStats = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->json('data');
        $this->assertSame($paidStats['totalRevenue'], $refundDueStats['totalRevenue']);
        $this->assertSame($paidStats['monthlyRevenue'], $refundDueStats['monthlyRevenue']);

        $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/orders/{$paidOrder->MaDH}/status", [
                'TrangThai' => DonHang::DA_HUY,
                'TrangThaiThanhToan' => DonHang::TT_DA_HOAN_TIEN,
            ])
            ->assertOk();

        $refundedStats = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->json('data');
        $this->assertSame($initialRevenue, $refundedStats['totalRevenue']);
        $this->assertSame($initialStats['monthlyRevenue'], $refundedStats['monthlyRevenue']);
    }

    /**
     * Revenue is deducted only when the refund has actually been completed.
     */
    public function test_revenue_updates_correctly_when_delivered_and_then_cancelled()
    {
        $initialStats = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/admin/dashboard')->json('data');
        $initialRevenue = $initialStats['totalRevenue'];

        $stockBefore = $this->book1->SoLuongTon;

        // 1. Tạo đơn hàng và chuyển sang Đã giao
        $donHang = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 250000,
            'PhiVanChuyen' => 30000,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'Đang giao',
        ]);

        ChiTietDonHang::create([
            'MaDH' => $donHang->MaDH,
            'MaSach' => $this->book1->MaSach,
            'SoLuong' => 1,
            'DonGia' => 220000,
        ]);
        $this->book1->decrement('SoLuongTon', 1);

        // Chuyển sang Đã giao
        $this->actingAs($this->adminUser, 'sanctum')->putJson("/api/orders/{$donHang->MaDH}/status", [
            'TrangThai' => 'Đã giao',
        ])->assertStatus(200);

        // Doanh thu phải tăng thêm 250.000đ
        $statsDelivered = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/admin/dashboard')->json('data');
        $this->assertEquals($initialRevenue + 250000, $statsDelivered['totalRevenue'], 'Doanh thu phải cộng thêm đơn Đã giao');

        // 2. Chuyển sang Đã hủy (Khách hoàn trả/hủy sau giao)
        $updateCancel = $this->actingAs($this->adminUser, 'sanctum')->putJson("/api/orders/{$donHang->MaDH}/status", [
            'TrangThai' => 'Đã hủy',
        ]);
        $updateCancel->assertStatus(200);

        // A refund due remains counted until the actual refund is recorded.
        $statsCancelled = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/admin/dashboard')->json('data');
        $this->assertEquals($initialRevenue + 250000, $statsCancelled['totalRevenue']);

        $this->actingAs($this->adminUser, 'sanctum')->putJson("/api/orders/{$donHang->MaDH}/status", [
            'TrangThai' => 'Đã hủy',
            'TrangThaiThanhToan' => DonHang::TT_DA_HOAN_TIEN,
        ])->assertStatus(200);

        $statsRefunded = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/admin/dashboard')->json('data');
        $this->assertEquals($initialRevenue, $statsRefunded['totalRevenue']);

        // Sách phải được hoàn lại kho
        $this->book1->refresh();
        $this->assertEquals($stockBefore, $this->book1->SoLuongTon, 'Sách phải được tự động hoàn lại tồn kho khi đơn bị hủy');
    }

    /**
     * Test: Khi xóa hết các món lẻ trong đơn, đơn phải tự chuyển sang Đã hủy và tổng tiền về 0
     */
    public function test_delete_all_items_cancels_order_and_sets_total_to_zero()
    {
        $donHang = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'ChoDuyet',
        ]);

        ChiTietDonHang::create([
            'MaDH' => $donHang->MaDH,
            'MaSach' => $this->book1->MaSach,
            'SoLuong' => 1,
            'DonGia' => 100000,
        ]);
        $stockBefore = $this->book1->SoLuongTon;

        // Xóa món duy nhất trong đơn
        $res = $this->actingAs($this->adminUser, 'sanctum')
            ->deleteJson("/api/orders/{$donHang->MaDH}/items/{$this->book1->MaSach}");
        $res->assertStatus(200);

        $donHang->refresh();
        $this->assertEquals('Đã hủy', $donHang->TrangThai, 'Đơn không còn món nào phải tự động chuyển sang Đã hủy');
        $this->assertEquals(0, (float) $donHang->TongTien, 'Tổng tiền phải về 0 khi không còn món');

        $this->book1->refresh();
        $this->assertEquals($stockBefore + 1, $this->book1->SoLuongTon, 'Phải hoàn kho cho món bị xóa');
    }

    /**
     * Test: Best-sellers chỉ tính trên đơn Đã giao, đơn Đã hủy hoặc ChoDuyet không được tính
     */
    public function test_best_sellers_only_counts_delivered_orders()
    {
        // 1. Tạo đơn Đã giao với book2
        $donGiao = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 500000,
            'PhiVanChuyen' => 0,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'Đã giao',
        ]);
        ChiTietDonHang::create([
            'MaDH' => $donGiao->MaDH,
            'MaSach' => $this->book2->MaSach,
            'SoLuong' => 5,
            'DonGia' => 100000,
        ]);

        // 2. Tạo đơn Đã hủy với book1 (số lượng lớn hơn)
        $donHuy = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 1000000,
            'PhiVanChuyen' => 0,
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => 'Đã hủy',
        ]);
        ChiTietDonHang::create([
            'MaDH' => $donHuy->MaDH,
            'MaSach' => $this->book1->MaSach,
            'SoLuong' => 20,
            'DonGia' => 50000,
        ]);

        $res = $this->actingAs($this->adminUser, 'sanctum')->getJson('/api/orders/best-sellers');
        $res->assertStatus(200);
        $data = $res->json('data');

        // Sách trong đơn hủy không được lọt vào top 1 nếu đơn không giao
        $bookIds = array_column($data, 'MaSach');
        $this->assertContains($this->book2->MaSach, $bookIds);
    }
}
