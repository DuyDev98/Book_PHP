<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChiTietDonHang;
use App\Models\ChiTietGioHang;
use App\Models\DonHang;
use App\Models\GioHang;
use App\Models\KhachHang;
use App\Models\MaGiamGia;
use App\Models\Sach;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * Khách hàng đặt hàng bằng COD (Checkout từ Giỏ hàng hoặc Mua ngay; hỗ trợ Mã giảm giá).
     */
    public function create(Request $request)
    {
        $user = $request->user();
        $khachHang = $user->khachHang;

        if (! $khachHang) {
            $khachHang = KhachHang::create([
                'Username' => $user->Username,
                'HoTen' => $user->Username,
                'DiaChi' => $request->get('DiaChiGiaoHang', ''),
            ]);
        }

        $validator = Validator::make($request->all(), [
            'DiaChiGiaoHang' => 'required|string|max:255',
            'GhiChuGiaoHang' => 'nullable|string|max:1000',
            'MaGiamGia' => 'nullable|string|max:50',
            'PhuongThucThanhToan' => 'nullable|string|in:COD',
            'buy_now' => 'nullable|boolean',
            'items' => 'nullable|array',
            'items.*.MaSach' => 'required_with:items|exists:sach,MaSach',
            'items.*.SoLuong' => 'required_with:items|integer|min:1',
        ], [
            'DiaChiGiaoHang.required' => 'Vui lòng cung cấp địa chỉ giao hàng.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request, $khachHang) {
                $orderItems = [];
                $isBuyNow = $request->boolean('buy_now', false);

                if ($request->has('items') && count($request->items) > 0) {
                    $orderItems = $request->items;
                } else {
                    $cart = GioHang::where('MaKH', $khachHang->MaKH)->first();
                    if (! $cart) {
                        throw new \Exception('Giỏ hàng của bạn đang trống.');
                    }

                    $cartDetails = ChiTietGioHang::where('MaGioHang', $cart->MaGioHang)->get();
                    if ($cartDetails->isEmpty()) {
                        throw new \Exception('Giỏ hàng của bạn đang trống.');
                    }

                    foreach ($cartDetails as $detail) {
                        $orderItems[] = [
                            'MaSach' => $detail->MaSach,
                            'SoLuong' => $detail->SoLuong,
                        ];
                    }
                }

                $tongTienHang = 0;
                $validatedItems = [];

                // Gộp các item trùng MaSach (nếu gửi trùng trong mảng items)
                $mergedItems = [];
                foreach ($orderItems as $it) {
                    $ms = (int) $it['MaSach'];
                    $sl = (int) $it['SoLuong'];
                    $mergedItems[$ms] = ($mergedItems[$ms] ?? 0) + $sl;
                }

                // 1. Kiểm tra tồn kho (lockForUpdate) và tính giá
                foreach ($mergedItems as $maSach => $soLuong) {
                    $sach = Sach::where('MaSach', $maSach)->lockForUpdate()->first();

                    if (! $sach) {
                        throw new \Exception("Không tìm thấy thông tin cuốn sách ID: {$maSach}.");
                    }

                    if ($sach->SoLuongTon < $soLuong) {
                        throw new \Exception("Sách '{$sach->TenSach}' không đủ số lượng trong kho (Hiện còn: {$sach->SoLuongTon}).");
                    }

                    $donGia = ($sach->IsSale && $sach->GiaSale !== null) ? (float) $sach->GiaSale : (float) $sach->GiaBan;
                    $thanhTien = $donGia * $soLuong;
                    $tongTienHang += $thanhTien;

                    $validatedItems[] = [
                        'sach' => $sach,
                        'MaSach' => $sach->MaSach,
                        'SoLuong' => $soLuong,
                        'DonGia' => $donGia,
                    ];
                }

                // 2. Kiểm tra & áp dụng Mã Giảm Giá (nếu có)
                $couponCode = null;
                $couponSnapshot = null;
                $soTienGiam = 0;
                if ($request->filled('MaGiamGia')) {
                    $rawCode = strtoupper(trim($request->MaGiamGia));
                    $coupon = MaGiamGia::where('Code', $rawCode)->lockForUpdate()->first();
                    if (! $coupon) {
                        throw new \Exception("Mã giảm giá '{$rawCode}' không tồn tại trong hệ thống.");
                    }

                    $check = $coupon->kiemTraVaTinhGiam($tongTienHang, (int) $khachHang->MaKH);
                    if (! $check['valid']) {
                        throw new \Exception($check['message']);
                    }

                    $couponCode = $coupon->Code;
                    $couponSnapshot = $coupon->snapshot();
                    $soTienGiam = $check['discount'];
                    $coupon->increment('DaSuDung', 1);
                }

                // 3. Phí vận chuyển do server tự tính (KHÔNG nhận từ client): miễn phí cho đơn có tiền sách >= 250.000đ
                $phiVanChuyen = DonHang::tinhPhiVanChuyen($tongTienHang);
                $tongThanhToan = max(0, $tongTienHang - $soTienGiam) + $phiVanChuyen;

                $phuongThuc = 'COD';
                $trangThaiThanhToan = DonHang::TT_PENDING;

                // 4. Tạo Đơn hàng
                $donHang = DonHang::create([
                    'MaKH' => $khachHang->MaKH,
                    'NgayDat' => now(),
                    'TongTien' => $tongThanhToan,
                    'PhiVanChuyen' => $phiVanChuyen,
                    'MaGiamGia' => $couponCode,
                    'SoTienGiam' => $soTienGiam,
                    'ThongTinGiamGia' => $couponSnapshot,
                    'PhuongThucThanhToan' => $phuongThuc,
                    'TrangThaiThanhToan' => $trangThaiThanhToan,
                    'DiaChiGiaoHang' => $request->DiaChiGiaoHang,
                    'GhiChuGiaoHang' => $request->GhiChuGiaoHang,
                    'TrangThai' => 'ChoDuyet',
                ]);

                // 5. Tạo Chi tiết Đơn hàng & Trừ tồn kho
                $cart = GioHang::where('MaKH', $khachHang->MaKH)->first();

                foreach ($validatedItems as $vItem) {
                    ChiTietDonHang::create([
                        'MaDH' => $donHang->MaDH,
                        'MaSach' => $vItem['MaSach'],
                        'SoLuong' => $vItem['SoLuong'],
                        'DonGia' => $vItem['DonGia'],
                    ]);

                    $vItem['sach']->decrement('SoLuongTon', $vItem['SoLuong']);

                    // Chỉ xóa món trong giỏ hàng nếu không phải chế độ Mua Ngay độc lập
                    if ($cart && ! $isBuyNow) {
                        ChiTietGioHang::where('MaGioHang', $cart->MaGioHang)
                            ->where('MaSach', $vItem['MaSach'])
                            ->delete();
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Đặt hàng thành công! Đơn hàng đang được chờ duyệt.',
                    'data' => $donHang->load('chiTiets.sach'),
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tạo đơn hàng: '.$e->getMessage(),
            ], 400);
        }
    }

    /**
     * Khách hàng xem danh sách đơn hàng của mình
     */
    public function myOrders(Request $request)
    {
        $khachHang = $request->user()->khachHang;
        if (! $khachHang) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $orders = DonHang::with(['chiTiets.sach.tacGia'])
            ->where('MaKH', $khachHang->MaKH)
            ->orderBy('NgayDat', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * Xem chi tiết 1 đơn hàng
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $query = DonHang::with(['chiTiets.sach.tacGia', 'khachHang']);

        if (! $user->isAdmin()) {
            $khachHang = $user->khachHang;
            if (! $khachHang) {
                return response()->json(['success' => false, 'message' => 'Không có quyền truy cập.'], 403);
            }
            $query->where('MaKH', $khachHang->MaKH);
        }

        $order = $query->find($id);

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng yêu cầu.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * Khách hàng hủy đơn (Tự động hoàn tồn kho & hoàn lượt voucher)
     */
    public function cancel(Request $request, $id)
    {
        $user = $request->user();
        $order = DonHang::with('chiTiets')->find($id);

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng.',
            ], 404);
        }

        if (! $user->isAdmin()) {
            $khachHang = $user->khachHang;
            if (! $khachHang || $order->MaKH !== $khachHang->MaKH) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn không có quyền hủy đơn hàng này.',
                ], 403);
            }

            if (! in_array($order->trangThaiChuan(), [DonHang::CHO_DUYET, DonHang::DANG_XU_LY], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng đang giao hoặc đã hoàn thành, không thể hủy.',
                ], 400);
            }

            if ($order->laDaThanhToan()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng đã được thanh toán. Vui lòng liên hệ cửa hàng để được hủy đơn và hoàn tiền.',
                ], 400);
            }
        }

        if ($order->huyDonHang($user->isAdmin())) {
            return response()->json([
                'success' => true,
                'message' => 'Đã hủy đơn hàng thành công và tự động hoàn lại sách vào kho!'
                    .($order->TrangThaiThanhToan === DonHang::TT_CAN_HOAN_TIEN ? ' Đơn đã thu tiền, cần hoàn tiền cho khách.' : ''),
                'data' => $order->fresh(),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Không thể hủy đơn hàng này.',
        ], 400);
    }

    public function requestCancellation(Request $request, string $orderCode)
    {
        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer = $request->user()->khachHang;
        if (! $customer) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản không có hồ sơ khách hàng.',
            ], 403);
        }

        $order = DonHang::where('MaDH', $orderCode)
            ->where('MaKH', $customer->MaKH)
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng yêu cầu.',
            ], 404);
        }

        try {
            $order->guiYeuCauHuy($validator->validated()['reason']);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã gửi yêu cầu hủy. Cửa hàng sẽ xem xét trước khi đơn bắt đầu giao.',
            'data' => $order->fresh(),
        ]);
    }

    // ================= DÀNH CHO ADMIN =================

    /**
     * Admin xem toàn bộ danh sách đơn hàng
     */
    public function adminIndex(Request $request)
    {
        $query = DonHang::with(['khachHang', 'chiTiets.sach'])
            ->orderBy('NgayDat', 'desc');

        if ($request->filled('status')) {
            $query->where('TrangThai', $request->status);
        }

        if ($request->filled('payment_method')) {
            $query->where('PhuongThucThanhToan', $request->payment_method);
        }

        if ($request->filled('payment_status')) {
            $query->where('TrangThaiThanhToan', $request->payment_status);
        }

        if ($request->filled('search')) {
            $search = ltrim(trim($request->search), '#');
            $query->where(function ($q) use ($search) {
                $q->where('MaDH', $search)
                    ->orWhere('DiaChiGiaoHang', 'like', "%{$search}%")
                    ->orWhereHas('khachHang', function ($qKH) use ($search) {
                        $qKH->where('HoTen', 'like', "%{$search}%")
                            ->orWhere('SDienThoai', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function reviewCancellationRequest(Request $request, string $orderCode)
    {
        $validator = Validator::make($request->all(), [
            'decision' => ['required', 'in:approve,reject'],
            'admin_note' => ['nullable', 'string', 'max:500', 'required_if:decision,reject'],
        ], [
            'admin_note.required_if' => 'Vui lòng nhập lý do từ chối yêu cầu hủy.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $order = DonHang::find($orderCode);
        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng.',
            ], 404);
        }

        $data = $validator->validated();
        $approved = $data['decision'] === 'approve';

        try {
            $order->xuLyYeuCauHuy($approved, $data['admin_note'] ?? null);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => $approved
                ? 'Đã duyệt yêu cầu hủy. Đơn đã hủy và chuyển sang chờ hoàn tiền nếu đã nhận tiền thật.'
                : 'Đã từ chối yêu cầu hủy của khách.',
            'data' => $order->fresh(),
        ]);
    }

    /**
     * Admin cập nhật trạng thái đơn hàng & trạng thái thanh toán
     * (Kiểm soát bước chuyển trạng thái, khóa đơn chống xử lý trùng, bảo vệ tồn kho & tiền hoàn)
     */
    public function updateStatus(Request $request, $id)
    {
        $rawStatus = $request->input('TrangThai', $request->input('status', $request->input('trang_thai')));
        $paymentStatus = $request->input('TrangThaiThanhToan');

        if (DonHang::chuanHoaTrangThai($rawStatus) === null) {
            return response()->json([
                'success' => false,
                'message' => 'Trạng thái đơn hàng không hợp lệ.',
            ], 422);
        }

        if ($paymentStatus !== null && ! in_array($paymentStatus, DonHang::TRANG_THAI_THANH_TOAN, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Trạng thái thanh toán không hợp lệ.',
            ], 422);
        }

        $order = DonHang::findOrFail($id);
        $oldStatus = $order->TrangThai;
        $oldPayment = $order->TrangThaiThanhToan;
        $newStatus = DonHang::chuanHoaTrangThai($rawStatus);

        if ($order->laDaGiao() && $newStatus !== DonHang::DA_GIAO) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng đã giao thành công đã được khóa, không thể thay đổi trạng thái.',
            ], 400);
        }

        if ($order->laDaHuy() && $newStatus !== DonHang::DA_HUY) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng đã hủy là trạng thái cuối, không thể chuyển sang trạng thái khác.',
            ], 400);
        }

        $isAllowedRefundUpdate = ! $order->laCod()
            && $newStatus === DonHang::DA_HUY
            && (
                ($paymentStatus === DonHang::TT_CAN_HOAN_TIEN && $oldPayment === DonHang::TT_PAID)
                || ($paymentStatus === DonHang::TT_DA_HOAN_TIEN && in_array($oldPayment, [DonHang::TT_PAID, DonHang::TT_CAN_HOAN_TIEN], true))
            );
        $isAllowedLegacyVietQrConfirm = $order->PhuongThucThanhToan === 'VIETQR'
            && $newStatus !== DonHang::DA_HUY
            && $paymentStatus === DonHang::TT_PAID
            && in_array($oldPayment, [DonHang::TT_PENDING, DonHang::TT_PENDING_VERIFY], true);
        if ($paymentStatus !== null && $paymentStatus !== $oldPayment && ! $isAllowedRefundUpdate && ! $isAllowedLegacyVietQrConfirm) {
            return response()->json([
                'success' => false,
                'message' => 'Dùng luồng xác nhận hoặc hoàn tiền tương ứng để thay đổi trạng thái thanh toán.',
            ], 409);
        }

        if ($order->PhuongThucThanhToan === 'VIETQR'
            && $newStatus === DonHang::DA_GIAO
            && $oldPayment !== DonHang::TT_PAID
            && ! $isAllowedLegacyVietQrConfirm) {
            return response()->json([
                'success' => false,
                'message' => 'Cần xác nhận đã nhận tiền VietQR trước khi hoàn tất giao hàng.',
            ], 409);
        }

        try {
            $order->capNhatTrangThai($rawStatus, $paymentStatus);
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }

        $message = ($oldStatus === $order->TrangThai && $oldPayment === $order->TrangThaiThanhToan)
            ? 'Trạng thái đơn hàng không thay đổi.'
            : "Cập nhật trạng thái đơn hàng #{$order->MaDH} thành '{$order->TrangThai}'!";

        if ($order->TrangThaiThanhToan === DonHang::TT_CAN_HOAN_TIEN) {
            $message .= ' Lưu ý: đơn đã thu tiền, cần hoàn tiền cho khách.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $order->fresh(),
        ]);
    }

    /**
     * Admin xóa 1 món lẻ trong đơn hàng (Hoàn kho & tính lại tiền theo voucher lúc đặt + phí ship)
     */
    public function deleteItem(Request $request, $id, $bookId)
    {
        $order = DonHang::findOrFail($id);

        try {
            $order->xoaMon((int) $bookId);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa món khỏi đơn hàng, hoàn trả vào kho và tính lại tổng tiền.',
            'data' => $order->fresh(['chiTiets.sach']),
        ]);
    }

    /**
     * Thống kê Top 5 sách bán chạy (chỉ tính từ các đơn Đã giao)
     */
    public function bestSellers()
    {
        $bestSellers = ChiTietDonHang::whereHas('donHang', function ($q) {
            $q->whereIn('TrangThai', ['Đã giao', 'DaGiao']);
        })
            ->select('MaSach', DB::raw('SUM(SoLuong) as total_sold'), DB::raw('SUM(SoLuong * DonGia) as total_revenue'))
            ->groupBy('MaSach')
            ->orderByDesc('total_sold')
            ->take(5)
            ->with('sach.tacGia')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bestSellers,
        ]);
    }

    /**
     * Lấy lịch sử đơn hàng theo mã khách hàng (cho Admin hoặc chính khách hàng đó)
     */
    public function customerOrders(Request $request, $maKH)
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            if (! $user->khachHang || (int) $user->khachHang->MaKH !== (int) $maKH) {
                return response()->json(['success' => false, 'message' => 'Không có quyền truy cập.'], 403);
            }
        }

        $orders = DonHang::with(['chiTiets.sach.tacGia'])
            ->where('MaKH', $maKH)
            ->orderBy('NgayDat', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }
}
