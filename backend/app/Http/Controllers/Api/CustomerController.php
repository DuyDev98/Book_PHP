<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KhachHang;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Admin xem danh sách khách hàng kèm thống kê số đơn & tổng chi tiêu thực tế (đơn Đã giao)
     */
    public function adminIndex(Request $request)
    {
        $query = KhachHang::with('user:id,Username,VaiTro,created_at')
            ->withCount(['donHangs as total_orders' => function ($q) {
                $q->whereNotIn('TrangThai', ['Đã hủy', 'DaHuy']);
            }])
            ->withSum(['donHangs as total_spent' => function ($q) {
                $q->whereIn('TrangThai', ['Đã giao', 'DaGiao']);
            }], 'TongTien')
            ->orderByDesc('MaKH');

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $query->where(function ($q) use ($kw) {
                $q->where('HoTen', 'like', "%{$kw}%")
                    ->orWhere('Username', 'like', "%{$kw}%")
                    ->orWhere('Email', 'like', "%{$kw}%")
                    ->orWhere('SDienThoai', 'like', "%{$kw}%");
            });
        }

        $customers = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $customers->items(),
            'pagination' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    /**
     * Admin xem chi tiết hồ sơ khách hàng & lịch sử đơn mua
     */
    public function show($id)
    {
        $customer = KhachHang::with([
            'user:id,Username,VaiTro,created_at',
            'donHangs' => function ($q) {
                $q->with('chiTiets.sach')->orderByDesc('NgayDat');
            },
            'binhLuans.sach:MaSach,TenSach',
        ])
            ->withCount(['donHangs as total_orders' => function ($q) {
                $q->whereNotIn('TrangThai', ['Đã hủy', 'DaHuy']);
            }])
            ->withSum(['donHangs as total_spent' => function ($q) {
                $q->whereIn('TrangThai', ['Đã giao', 'DaGiao']);
            }], 'TongTien')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $customer,
        ]);
    }
}
