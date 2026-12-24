<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaGiamGia;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CouponController extends Controller
{
    /**
     * Danh sách các mã giảm giá đang hoạt động cho khách hàng xem & chọn nhanh (Public)
     */
    public function available()
    {
        $now = Carbon::now();

        $coupons = MaGiamGia::where('TrangThai', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('NgayBatDau')->orWhere('NgayBatDau', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('NgayKetThuc')->orWhere('NgayKetThuc', '>=', $now);
            })
            ->whereRaw('(SoLuong = 0 OR DaSuDung < SoLuong)')
            ->orderBy('DonToiThieu', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $coupons,
        ]);
    }

    /**
     * Kiểm tra và tính số tiền giảm của 1 mã voucher theo tổng tiền sách tạm tính
     */
    public function apply(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'Code' => 'required|string|max:50',
            'subtotal' => 'required|numeric|min:0',
        ], [
            'Code.required' => 'Vui lòng nhập mã giảm giá.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
            ], 422);
        }

        $code = strtoupper(trim($request->Code));
        $subtotal = (float) $request->subtotal;

        $coupon = MaGiamGia::where('Code', $code)->first();
        if (! $coupon) {
            return response()->json([
                'success' => false,
                'message' => "Mã giảm giá '{$code}' không tồn tại.",
            ], 404);
        }

        $user = $request->user('sanctum');
        $maKH = ($user && $user->khachHang) ? (int) $user->khachHang->MaKH : null;

        $result = $coupon->kiemTraVaTinhGiam($subtotal, $maKH);
        if (! $result['valid']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'Code' => $coupon->Code,
                'MoTa' => $coupon->MoTa,
                'LoaiGiam' => $coupon->LoaiGiam,
                'GiaTriGiam' => (float) $coupon->GiaTriGiam,
                'DonToiThieu' => (float) $coupon->DonToiThieu,
                'discount_amount' => $result['discount'],
                'final_subtotal' => max(0, $subtotal - $result['discount']),
            ],
        ]);
    }

    // ================= QUẢN TRỊ ADMIN =================

    public function adminIndex()
    {
        $coupons = MaGiamGia::orderByDesc('MaMGG')->get();

        return response()->json([
            'success' => true,
            'data' => $coupons,
        ]);
    }

    public function store(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('Code')));
        $request->merge(['Code' => $code]);

        $validator = Validator::make($request->all(), [
            'Code' => 'required|string|max:50|unique:magiamgia,Code',
            'MoTa' => 'nullable|string|max:255',
            'LoaiGiam' => 'required|in:fixed,percent',
            'GiaTriGiam' => 'required|numeric|min:1',
            'GiamToiDa' => 'nullable|numeric|min:0',
            'DonToiThieu' => 'nullable|numeric|min:0',
            'SoLuong' => 'required|integer|min:1',
            'GioiHanMoiKhach' => 'nullable|integer|min:1',
            'NgayBatDau' => 'nullable|date',
            'NgayKetThuc' => 'nullable|date|after_or_equal:NgayBatDau',
            'TrangThai' => 'nullable|boolean',
        ], [
            'Code.required' => 'Vui lòng nhập mã giảm giá.',
            'Code.unique' => 'Mã giảm giá này đã tồn tại.',
            'NgayKetThuc.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($request->LoaiGiam === 'percent' && (float) $request->GiaTriGiam > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Mức giảm theo phần trăm không được vượt quá 100%.',
            ], 422);
        }

        $coupon = MaGiamGia::create([
            'Code' => $code,
            'MoTa' => $request->MoTa,
            'LoaiGiam' => $request->LoaiGiam,
            'GiaTriGiam' => $request->GiaTriGiam,
            'GiamToiDa' => $request->GiamToiDa ?: null,
            'DonToiThieu' => $request->DonToiThieu ?? 0,
            'SoLuong' => $request->SoLuong,
            'GioiHanMoiKhach' => $request->GioiHanMoiKhach ?: null,
            'DaSuDung' => 0,
            'NgayBatDau' => $request->NgayBatDau ?: null,
            'NgayKetThuc' => $request->NgayKetThuc ?: null,
            'TrangThai' => $request->has('TrangThai') ? $request->boolean('TrangThai') : true,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Tạo mã giảm giá '{$coupon->Code}' thành công!",
            'data' => $coupon,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $coupon = MaGiamGia::findOrFail($id);

        if ($request->filled('Code')) {
            $request->merge(['Code' => strtoupper(trim((string) $request->Code))]);
        }

        $validator = Validator::make($request->all(), [
            'Code' => 'sometimes|required|string|max:50|unique:magiamgia,Code,'.$coupon->MaMGG.',MaMGG',
            'MoTa' => 'nullable|string|max:255',
            'LoaiGiam' => 'sometimes|required|in:fixed,percent',
            'GiaTriGiam' => 'sometimes|required|numeric|min:1',
            'GiamToiDa' => 'nullable|numeric|min:0',
            'DonToiThieu' => 'nullable|numeric|min:0',
            'SoLuong' => 'sometimes|required|integer|min:1',
            'GioiHanMoiKhach' => 'nullable|integer|min:1',
            'NgayBatDau' => 'nullable|date',
            'NgayKetThuc' => 'nullable|date',
            'TrangThai' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $newCode = $request->input('Code', $coupon->Code);
        if ($newCode !== $coupon->Code && $coupon->daPhatSinhGiaoDich()) {
            return response()->json([
                'success' => false,
                'message' => "Mã '{$coupon->Code}' đã được sử dụng trong đơn hàng, không thể đổi tên mã để bảo toàn lịch sử đối soát.",
            ], 400);
        }

        $newSoLuong = (int) $request->input('SoLuong', $coupon->SoLuong);
        if ($newSoLuong > 0 && $newSoLuong < $coupon->DaSuDung) {
            return response()->json([
                'success' => false,
                'message' => "Tổng số lượng mã ({$newSoLuong}) không được nhỏ hơn số lượt đã sử dụng ({$coupon->DaSuDung}).",
            ], 422);
        }

        $ngayBatDau = $request->has('NgayBatDau') ? ($request->NgayBatDau ?: null) : $coupon->NgayBatDau;
        $ngayKetThuc = $request->has('NgayKetThuc') ? ($request->NgayKetThuc ?: null) : $coupon->NgayKetThuc;
        if ($ngayBatDau && $ngayKetThuc && Carbon::parse($ngayKetThuc)->lt(Carbon::parse($ngayBatDau))) {
            return response()->json([
                'success' => false,
                'message' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
            ], 422);
        }

        $loai = $request->input('LoaiGiam', $coupon->LoaiGiam);
        $giaTri = (float) $request->input('GiaTriGiam', $coupon->GiaTriGiam);
        if ($loai === 'percent' && $giaTri > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Mức giảm theo phần trăm không được vượt quá 100%.',
            ], 422);
        }

        $coupon->update([
            'Code' => $newCode,
            'MoTa' => $request->has('MoTa') ? $request->MoTa : $coupon->MoTa,
            'LoaiGiam' => $loai,
            'GiaTriGiam' => $giaTri,
            'GiamToiDa' => $request->has('GiamToiDa') ? ($request->GiamToiDa ?: null) : $coupon->GiamToiDa,
            'DonToiThieu' => $request->has('DonToiThieu') ? ($request->DonToiThieu ?? 0) : $coupon->DonToiThieu,
            'SoLuong' => $newSoLuong,
            'GioiHanMoiKhach' => $request->has('GioiHanMoiKhach') ? ($request->GioiHanMoiKhach ?: null) : $coupon->GioiHanMoiKhach,
            'NgayBatDau' => $ngayBatDau,
            'NgayKetThuc' => $ngayKetThuc,
            'TrangThai' => $request->has('TrangThai') ? $request->boolean('TrangThai') : $coupon->TrangThai,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Cập nhật mã giảm giá '{$coupon->Code}' thành công!",
            'data' => $coupon->fresh(),
        ]);
    }

    public function destroy($id)
    {
        $coupon = MaGiamGia::findOrFail($id);

        if ($coupon->daPhatSinhGiaoDich()) {
            return response()->json([
                'success' => false,
                'message' => "Không thể xóa mã giảm giá '{$coupon->Code}' vì đã phát sinh trong lịch sử đơn hàng. Vui lòng tắt trạng thái hoạt động của mã thay vì xóa.",
            ], 400);
        }

        $code = $coupon->Code;
        $coupon->delete();

        return response()->json([
            'success' => true,
            'message' => "Đã xóa mã giảm giá '{$code}'.",
        ]);
    }
}
