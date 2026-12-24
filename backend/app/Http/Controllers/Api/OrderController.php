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
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /**
     * Let the customer notify the store that they initiated a VietQR transfer.
     * This only records the report; it never marks the order as paid.
     */
    public function markTransferred(Request $request, string $orderCode)
    {
        $customer = $request->user()->khachHang;
        if (! $customer) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản không có hồ sơ khách hàng.',
            ], 403);
        }

        return DB::transaction(function () use ($customer, $orderCode) {
            $order = DonHang::where('MaDH', $orderCode)
                ->where('MaKH', $customer->MaKH)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng yêu cầu.',
                ], 404);
            }

            if ($order->PhuongThucThanhToan !== 'VIETQR' || $order->trangThaiChuan() === DonHang::DA_HUY) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không còn chờ thanh toán VietQR.',
                ], 409);
            }

            if ($order->TrangThaiThanhToan === DonHang::TT_PENDING_VERIFY) {
                return response()->json([
                    'success' => true,
                    'message' => 'Đơn hàng đã được báo chuyển khoản và đang chờ Admin đối chiếu.',
                    'data' => [
                        'MaDH' => $order->MaDH,
                        'TrangThaiThanhToan' => $order->TrangThaiThanhToan,
                        'payment_reported_at' => $order->payment_reported_at,
                    ],
                ]);
            }

            if ($order->TrangThaiThanhToan !== DonHang::TT_PENDING) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không ở trạng thái chờ thanh toán VietQR.',
                ], 409);
            }

            $order->TrangThaiThanhToan = DonHang::TT_PENDING_VERIFY;
            $order->payment_reported_at = now();
            $order->save();

            return response()->json([
                'success' => true,
                'message' => 'Đã báo chuyển khoản. Đơn vẫn chờ Admin đối chiếu tiền vào tài khoản.',
                'data' => [
                    'MaDH' => $order->MaDH,
                    'TrangThaiThanhToan' => $order->TrangThaiThanhToan,
                    'payment_reported_at' => $order->payment_reported_at,
                ],
            ]);
        });
    }

    /**
     * Mark an eligible VietQR order as paid in local/staging demo mode.
     */
    public function mockPay(Request $request, string $orderCode)
    {
        if (! app()->environment(['local', 'staging'])) {
            return response()->json([
                'success' => false,
                'message' => 'Chế độ giả lập thanh toán hiện đang tắt.',
            ], 403);
        }

        $customer = $request->user()->khachHang;
        if (! $customer) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản không có hồ sơ khách hàng.',
            ], 403);
        }

        return DB::transaction(function () use ($customer, $orderCode) {
            $order = DonHang::where('MaDH', $orderCode)
                ->where('MaKH', $customer->MaKH)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng yêu cầu.',
                ], 404);
            }

            if ($order->PhuongThucThanhToan !== 'VIETQR') {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ hỗ trợ giả lập thanh toán cho đơn VietQR.',
                ], 409);
            }

            if ($order->TrangThaiThanhToan === DonHang::TT_PAID && Str::startsWith((string) $order->payment_ref, 'MOCK-')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Đơn hàng đã được thanh toán.',
                    'data' => [
                        'MaDH' => $order->MaDH,
                        'TrangThaiThanhToan' => $order->TrangThaiThanhToan,
                        'payment_ref' => $order->payment_ref,
                        'paid_at' => $order->paid_at,
                    ],
                ]);
            }

            if ($order->trangThaiChuan() === DonHang::DA_HUY
                || ! in_array($order->TrangThaiThanhToan, [DonHang::TT_PENDING, DonHang::TT_PENDING_VERIFY], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không ở trạng thái chờ thanh toán VietQR.',
                ], 409);
            }

            $order->TrangThaiThanhToan = DonHang::TT_PAID;
            $order->payment_ref = 'MOCK-'.Str::upper(Str::random(20));
            $order->paid_at = now();
            $order->save();

            return response()->json([
                'success' => true,
                'message' => 'Đã giả lập thanh toán thành công.',
                'data' => [
                    'MaDH' => $order->MaDH,
                    'TrangThaiThanhToan' => $order->TrangThaiThanhToan,
                    'payment_ref' => $order->payment_ref,
                    'paid_at' => $order->paid_at,
                ],
            ]);
        });
    }

    /**
     * Khách hàng đặt hàng (Checkout từ Giỏ hàng hoặc Mua ngay; hỗ trợ Mã giảm giá & Thanh toán COD/VietQR)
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
            'PhuongThucThanhToan' => 'nullable|string|in:COD,VIETQR',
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

                $phuongThuc = strtoupper($request->get('PhuongThucThanhToan', 'COD'));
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

    /**
     * Admin confirms receipt of a pending VietQR transfer after checking the bank statement.
     */
    public function confirmPaid(Request $request, string $orderCode)
    {
        $paymentRef = $request->input('payment_ref');
        if (is_string($paymentRef)) {
            $paymentRef = trim($paymentRef);
            $request->merge(['payment_ref' => $paymentRef !== '' ? $paymentRef : null]);
        }

        $validator = Validator::make($request->all(), [
            'payment_ref' => ['nullable', 'string', 'max:64', "unique:donhang,payment_ref,{$orderCode},MaDH", 'not_regex:/^MOCK-/i'],
        ], [
            'payment_ref.unique' => 'Mã giao dịch này đã được ghi nhận cho đơn hàng khác.',
            'payment_ref.not_regex' => 'Không thể dùng mã giao dịch Demo để xác nhận thanh toán thật.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $paymentRef = $request->input('payment_ref');

        return DB::transaction(function () use ($orderCode, $paymentRef) {
            $order = DonHang::where('MaDH', $orderCode)->lockForUpdate()->first();

            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng.',
                ], 404);
            }

            if ($order->PhuongThucThanhToan !== 'VIETQR') {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ xác nhận thanh toán chuyển khoản VietQR tại đây.',
                ], 409);
            }

            if ($order->TrangThaiThanhToan === DonHang::TT_PAID && ! Str::startsWith((string) $order->payment_ref, 'MOCK-')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Đơn hàng đã được xác nhận thanh toán.',
                    'data' => $order,
                ]);
            }

            if (! in_array($order->TrangThaiThanhToan, [DonHang::TT_PENDING, DonHang::TT_PENDING_VERIFY], true)
                || $order->trangThaiChuan() === DonHang::DA_HUY) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không còn ở trạng thái chờ xác nhận thanh toán VietQR.',
                ], 409);
            }

            // Inventory was deducted when the order was created; payment confirmation must not deduct it again.
            $order->TrangThaiThanhToan = DonHang::TT_PAID;
            $order->payment_ref = $paymentRef;
            $order->paid_at = now();
            $order->save();

            return response()->json([
                'success' => true,
                'message' => "Đã xác nhận nhận tiền chuyển khoản cho đơn hàng #{$order->MaDH}.",
                'data' => $order,
            ]);
        });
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

        $refundStatuses = [DonHang::TT_CAN_HOAN_TIEN, DonHang::TT_DA_HOAN_TIEN];
        $isAllowedRefundUpdate = $newStatus === DonHang::DA_HUY
            && in_array($paymentStatus, $refundStatuses, true);
        if ($paymentStatus !== null && $paymentStatus !== $oldPayment && ! $isAllowedRefundUpdate) {
            return response()->json([
                'success' => false,
                'message' => 'Dùng luồng xác nhận hoặc hoàn tiền tương ứng để thay đổi trạng thái thanh toán.',
            ], 409);
        }

        if ($order->PhuongThucThanhToan === 'VIETQR'
            && $newStatus === DonHang::DA_GIAO
            && $oldPayment !== DonHang::TT_PAID) {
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
