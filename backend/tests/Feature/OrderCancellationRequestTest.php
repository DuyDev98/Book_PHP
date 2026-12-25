<?php

namespace Tests\Feature;

use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderCancellationRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $customerUser;

    protected $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('VaiTro', 'admin')->firstOrFail();
        $this->customerUser = User::where('VaiTro', 'customer')->firstOrFail();
        $this->customer = $this->customerUser->khachHang;
    }

    public function test_admin_approval_cancels_paid_order_and_restores_stock_once(): void
    {
        [$order, $book] = $this->createPaidOrder();

        $this->actingAs($this->customerUser, 'sanctum')
            ->postJson("/api/orders/{$order->MaDH}/cancel-request", [
                'reason' => 'Tôi muốn hủy vì đặt nhầm sách.',
            ])
            ->assertOk()
            ->assertJsonPath('data.cancellation_request_status', DonHang::CANCELLATION_REQUEST_PENDING);

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->MaDH}/status", ['TrangThai' => DonHang::DANG_GIAO])
            ->assertStatus(400);

        $this->assertSame(9, $book->fresh()->SoLuongTon);

        $endpoint = "/api/admin/orders/{$order->MaDH}/cancel-request/review";
        $response = $this->postJson($endpoint, ['decision' => 'approve']);
        $response->assertOk()
            ->assertJsonPath('data.TrangThai', DonHang::DA_HUY)
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_CAN_HOAN_TIEN)
            ->assertJsonPath('data.cancellation_request_status', DonHang::CANCELLATION_REQUEST_APPROVED);

        $this->assertSame(10, $book->fresh()->SoLuongTon);
        $this->postJson($endpoint, ['decision' => 'approve'])->assertStatus(409);
        $this->assertSame(10, $book->fresh()->SoLuongTon);
    }

    public function test_admin_can_reject_request_with_reason_without_cancelling_order(): void
    {
        [$order, $book] = $this->createPaidOrder();

        $this->actingAs($this->customerUser, 'sanctum')
            ->postJson("/api/orders/{$order->MaDH}/cancel-request", [
                'reason' => 'Tôi muốn hủy đơn hàng này.',
            ])
            ->assertOk();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/orders/{$order->MaDH}/cancel-request/review", [
                'decision' => 'reject',
                'admin_note' => 'Đơn đã được đóng gói để bàn giao.',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.TrangThai', DonHang::CHO_DUYET)
            ->assertJsonPath('data.TrangThaiThanhToan', DonHang::TT_PAID)
            ->assertJsonPath('data.cancellation_request_status', DonHang::CANCELLATION_REQUEST_REJECTED)
            ->assertJsonPath('data.cancellation_request_admin_note', 'Đơn đã được đóng gói để bàn giao.');
        $this->assertSame(9, $book->fresh()->SoLuongTon);
    }

    public function test_customer_cannot_request_cancellation_after_shipping_or_for_another_customer_order(): void
    {
        [$shippedOrder] = $this->createPaidOrder(DonHang::DANG_GIAO);

        $this->actingAs($this->customerUser, 'sanctum')
            ->postJson("/api/orders/{$shippedOrder->MaDH}/cancel-request", [
                'reason' => 'Tôi muốn hủy đơn hàng này.',
            ])
            ->assertStatus(409);

        $otherCustomer = User::where('VaiTro', 'customer')
            ->where('Username', '!=', $this->customerUser->Username)
            ->first();

        if ($otherCustomer) {
            [$order] = $this->createPaidOrder();
            $this->actingAs($otherCustomer, 'sanctum')
                ->postJson("/api/orders/{$order->MaDH}/cancel-request", [
                    'reason' => 'Tôi muốn hủy đơn hàng này.',
                ])
                ->assertNotFound();
        }
    }

    private function createPaidOrder(string $status = DonHang::CHO_DUYET): array
    {
        $book = Sach::create([
            'TenSach' => 'Sách kiểm thử yêu cầu hủy',
            'GiaBan' => 100000,
            'SoLuongTon' => 10,
        ]);
        $book->decrement('SoLuongTon', 1);

        $order = DonHang::create([
            'MaKH' => $this->customer->MaKH,
            'NgayDat' => now(),
            'TongTien' => 130000,
            'PhiVanChuyen' => 30000,
            'PhuongThucThanhToan' => 'VIETQR',
            'TrangThaiThanhToan' => DonHang::TT_PAID,
            'payment_ref' => 'CANCEL-'.Str::uuid(),
            'paid_at' => now(),
            'DiaChiGiaoHang' => 'Hà Nội',
            'TrangThai' => $status,
        ]);
        ChiTietDonHang::create([
            'MaDH' => $order->MaDH,
            'MaSach' => $book->MaSach,
            'SoLuong' => 1,
            'DonGia' => 100000,
        ]);

        return [$order, $book];
    }
}
