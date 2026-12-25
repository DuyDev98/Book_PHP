<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonHang;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Danh sách đơn hàng trong hệ thống
     */
    public function index(Request $request)
    {
        $query = DonHang::with(['khachHang', 'chiTiets.sach']);

        if ($request->filled('status')) {
            $query->where('TrangThai', $request->status);
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('MaDH', 'like', "%{$keyword}%")
                    ->orWhereHas('khachHang', function ($qKh) use ($keyword) {
                        $qKh->where('HoTen', 'like', "%{$keyword}%")
                            ->orWhere('SDienThoai', 'like', "%{$keyword}%");
                    });
            });
        }

        $orders = $query->orderBy('MaDH', 'desc')->paginate(12)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    /**
     * Chi tiết đơn hàng
     */
    public function show($id)
    {
        $donHang = DonHang::with(['khachHang', 'chiTiets.sach.tacGia'])->findOrFail($id);

        return view('admin.orders.show', compact('donHang'));
    }

    /**
     * Cập nhật trạng thái đơn hàng (đồng bộ 100% nghiệp vụ với API: khóa dòng, hoàn kho, hoàn voucher, theo dõi hoàn tiền)
     */
    public function updateStatus(Request $request, $id)
    {
        $rawStatus = $request->input('trang_thai', $request->input('TrangThai'));
        $paymentStatus = $request->input('trang_thai_thanh_toan', $request->input('TrangThaiThanhToan'));
        $newStatus = DonHang::chuanHoaTrangThai($rawStatus);

        if ($newStatus === null) {
            return back()->with('error', 'Trạng thái đơn hàng không hợp lệ.');
        }

        $donHang = DonHang::findOrFail($id);
        if ($donHang->laDaGiao() && $newStatus !== DonHang::DA_GIAO) {
            return back()->with('error', 'Đơn hàng đã giao thành công đã được khóa, không thể thay đổi trạng thái.');
        }

        if ($donHang->laDaHuy() && $newStatus !== DonHang::DA_HUY) {
            return back()->with('error', 'Đơn hàng đã hủy là trạng thái cuối, không thể chuyển sang trạng thái khác.');
        }

        $oldStatus = $donHang->TrangThai;
        $oldPayment = $donHang->TrangThaiThanhToan;

        try {
            $donHang->capNhatTrangThai($rawStatus, $paymentStatus);
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($oldStatus === $donHang->TrangThai && $oldPayment === $donHang->TrangThaiThanhToan) {
            return back()->with('info', 'Trạng thái đơn hàng không thay đổi.');
        }

        return back()->with('success', "Cập nhật trạng thái đơn #DH-{$donHang->MaDH} thành '{$donHang->TrangThai}' thành công!");
    }

    /**
     * Admin xóa món lẻ trong đơn: hoàn tồn kho món đó và tính lại tổng tiền (kèm voucher & phí ship chuẩn)
     */
    public function removeItem($orderId, $itemId)
    {
        $donHang = DonHang::findOrFail($orderId);

        try {
            $donHang->xoaMon((int) $itemId);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã xóa món hàng khỏi đơn, hoàn trả kho và tính lại tổng tiền.');
    }
}
