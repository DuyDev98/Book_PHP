<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DonHang extends Model
{
    use HasFactory;

    protected $table = 'donhang';

    protected $primaryKey = 'MaDH';

    // ===== Trạng thái đơn hàng (giá trị chuẩn lưu DB) =====
    public const CHO_DUYET = 'ChoDuyet';

    public const DANG_XU_LY = 'Đang xử lý';

    public const DANG_GIAO = 'Đang giao';

    public const DA_GIAO = 'Đã giao';

    public const DA_HUY = 'Đã hủy';

    // ===== Trạng thái thanh toán =====
    public const TT_PENDING = 'pending';

    public const TT_PENDING_VERIFY = 'pending_verify';

    public const TT_PAID = 'paid';

    public const TT_CHUA_THANH_TOAN = self::TT_PENDING;

    public const TT_CHO_XAC_NHAN_CK = self::TT_PENDING_VERIFY;

    public const TT_DA_THANH_TOAN = self::TT_PAID;

    public const TT_CAN_HOAN_TIEN = 'CanHoanTien'; // Đơn đã thu tiền nhưng bị hủy -> shop nợ khách

    public const TT_DA_HOAN_TIEN = 'DaHoanTien';

    public const CANCELLATION_REQUEST_PENDING = 'pending';

    public const CANCELLATION_REQUEST_APPROVED = 'approved';

    public const CANCELLATION_REQUEST_REJECTED = 'rejected';

    public const TRANG_THAI_THANH_TOAN = [
        self::TT_PENDING,
        self::TT_PENDING_VERIFY,
        self::TT_PAID,
        self::TT_CAN_HOAN_TIEN,
        self::TT_DA_HOAN_TIEN,
    ];

    public const TRANG_THAI_TINH_DOANH_THU = [
        self::TT_PAID,
        self::TT_CAN_HOAN_TIEN,
    ];

    // ===== Phí vận chuyển (server là nguồn sự thật duy nhất) =====
    public const PHI_VAN_CHUYEN = 30000;

    public const MUC_MIEN_PHI_SHIP = 250000;

    protected $fillable = [
        'MaKH',
        'NgayDat',
        'TongTien',
        'PhiVanChuyen',
        'MaGiamGia',
        'SoTienGiam',
        'ThongTinGiamGia',
        'PhuongThucThanhToan',
        'TrangThaiThanhToan',
        'payment_ref',
        'paid_at',
        'payment_reported_at',
        'cancellation_request_status',
        'cancellation_request_reason',
        'cancellation_requested_at',
        'cancellation_request_reviewed_at',
        'cancellation_request_admin_note',
        'DiaChiGiaoHang',
        'GhiChuGiaoHang',
        'TrangThai',
    ];

    protected $casts = [
        'TongTien' => 'decimal:2',
        'PhiVanChuyen' => 'decimal:2',
        'SoTienGiam' => 'decimal:2',
        'ThongTinGiamGia' => 'array',
        'NgayDat' => 'datetime',
        'paid_at' => 'datetime',
        'payment_reported_at' => 'datetime',
        'cancellation_requested_at' => 'datetime',
        'cancellation_request_reviewed_at' => 'datetime',
    ];

    public function khachHang()
    {
        return $this->belongsTo(KhachHang::class, 'MaKH', 'MaKH');
    }

    public function chiTiets()
    {
        return $this->hasMany(ChiTietDonHang::class, 'MaDH', 'MaDH');
    }

    // ================= HÀM TIỆN ÍCH =================

    public static function tinhPhiVanChuyen(float $tienSach): float
    {
        return $tienSach >= self::MUC_MIEN_PHI_SHIP ? 0 : self::PHI_VAN_CHUYEN;
    }

    /**
     * Chuẩn hóa các biến thể trạng thái cũ ('DaHuy', 'Chờ duyệt', 'DangGiao'...) về giá trị chuẩn.
     * Trả về null nếu không hợp lệ.
     */
    public static function chuanHoaTrangThai(?string $status): ?string
    {
        $map = [
            'ChoDuyet' => self::CHO_DUYET,
            'Chờ xác nhận' => self::CHO_DUYET,
            'Chờ duyệt' => self::CHO_DUYET,
            'DangXuLy' => self::DANG_XU_LY,
            'Đang xử lý' => self::DANG_XU_LY,
            'DangGiao' => self::DANG_GIAO,
            'Đang giao' => self::DANG_GIAO,
            'DaGiao' => self::DA_GIAO,
            'Đã giao' => self::DA_GIAO,
            'DaHuy' => self::DA_HUY,
            'Đã hủy' => self::DA_HUY,
        ];

        return $map[$status] ?? null;
    }

    public function trangThaiChuan(): ?string
    {
        return self::chuanHoaTrangThai($this->TrangThai);
    }

    public function laDaHuy(): bool
    {
        return $this->trangThaiChuan() === self::DA_HUY;
    }

    public function laDaGiao(): bool
    {
        return $this->trangThaiChuan() === self::DA_GIAO;
    }

    public function laDaThanhToan(): bool
    {
        return $this->TrangThaiThanhToan === self::TT_PAID;
    }

    public function laCod(): bool
    {
        return strtoupper((string) ($this->PhuongThucThanhToan ?: 'COD')) === 'COD';
    }

    /**
     * Chỉ tính doanh thu từ các đơn đã thu tiền hoặc chờ hoàn tiền thuộc đơn thanh toán trước (không tính đơn COD đã hủy).
     */
    public function scopeTinhDoanhThu($query)
    {
        return $query->whereIn('TrangThaiThanhToan', self::TRANG_THAI_TINH_DOANH_THU)
            ->where(function ($q) {
                $q->whereNotIn('TrangThai', [self::DA_HUY, 'DaHuy'])
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('PhuongThucThanhToan')
                            ->whereRaw('UPPER(PhuongThucThanhToan) != ?', ['COD']);
                    });
            });
    }

    /**
     * Khách hàng chỉ được tự hủy khi đơn còn Chờ duyệt / Đang xử lý và CHƯA thanh toán
     */
    public function khachDuocHuy(): bool
    {
        return in_array($this->trangThaiChuan(), [self::CHO_DUYET, self::DANG_XU_LY], true)
            && ! $this->laDaThanhToan();
    }

    /**
     * Lấy bản ghi đơn hàng hiện tại kèm khóa dòng (phải gọi bên trong DB::transaction)
     */
    protected function khoaBanGhi(): self
    {
        $locked = static::whereKey($this->getKey())->lockForUpdate()->first();
        if (! $locked) {
            throw new \RuntimeException('Không tìm thấy đơn hàng.');
        }

        return $locked;
    }

    /**
     * Đồng bộ thuộc tính từ bản ghi đã khóa về instance hiện tại
     */
    protected function dongBoTu(self $other): void
    {
        $this->setRawAttributes($other->getAttributes(), true);
        $this->unsetRelation('chiTiets');
    }

    protected function hoanKhoVaVoucher(): void
    {
        foreach ($this->chiTiets()->get() as $ct) {
            Sach::where('MaSach', $ct->MaSach)->increment('SoLuongTon', $ct->SoLuong);
        }

        if (! empty($this->MaGiamGia)) {
            MaGiamGia::where('Code', $this->MaGiamGia)
                ->where('DaSuDung', '>', 0)
                ->decrement('DaSuDung', 1);
        }
    }

    /**
     * Trạng thái thanh toán sau khi hủy: chỉ đơn thanh toán trước (khác COD) đã thu tiền -> chuyển sang Cần hoàn tiền
     */
    protected static function thanhToanKhiHuy(?string $current, ?string $paymentRef, ?string $paymentMethod = null): ?string
    {
        if (strtoupper((string) ($paymentMethod ?: 'COD')) === 'COD') {
            return self::TT_PENDING;
        }

        if ($current === self::TT_PAID && Str::startsWith((string) $paymentRef, 'MOCK-')) {
            return self::TT_PENDING;
        }

        return $current === self::TT_PAID ? self::TT_CAN_HOAN_TIEN : $current;
    }

    // ================= NGHIỆP VỤ =================

    /**
     * Hủy đơn hàng, hoàn kho & hoàn lượt voucher (an toàn khi gọi đồng thời).
     *
     * @param  bool  $byAdmin  Admin được hủy đơn đã thanh toán (-> Cần hoàn tiền); đơn đã giao được khóa
     */
    public function huyDonHang(bool $byAdmin = false): bool
    {
        return DB::transaction(function () use ($byAdmin) {
            $order = $this->khoaBanGhi();

            if ($order->laDaHuy() || $order->laDaGiao()) {
                return false;
            }

            if (! $byAdmin && ! $order->khachDuocHuy()) {
                return false;
            }

            $order->hoanKhoVaVoucher();
            $order->TrangThai = self::DA_HUY;
            $order->TrangThaiThanhToan = self::thanhToanKhiHuy(
                $order->TrangThaiThanhToan,
                $order->payment_ref,
                $order->PhuongThucThanhToan
            );
            if ($order->laCod()) {
                $order->paid_at = null;
            }
            if ($byAdmin && $order->cancellation_request_status === self::CANCELLATION_REQUEST_PENDING) {
                $order->cancellation_request_status = self::CANCELLATION_REQUEST_APPROVED;
                $order->cancellation_request_reviewed_at = now();
            }
            $order->save();

            $this->dongBoTu($order);

            return true;
        });
    }

    public function guiYeuCauHuy(string $reason): void
    {
        DB::transaction(function () use ($reason) {
            $order = $this->khoaBanGhi();

            if (! in_array($order->trangThaiChuan(), [self::CHO_DUYET, self::DANG_XU_LY], true)) {
                throw new \RuntimeException('Chỉ có thể yêu cầu hủy trước khi đơn bắt đầu giao.');
            }
            if ($order->TrangThaiThanhToan !== self::TT_PAID) {
                throw new \RuntimeException('Chỉ đơn đã thanh toán cần gửi yêu cầu hủy.');
            }
            if ($order->cancellation_request_status === self::CANCELLATION_REQUEST_PENDING) {
                throw new \RuntimeException('Yêu cầu hủy đơn này đang chờ Admin xử lý.');
            }

            $order->cancellation_request_status = self::CANCELLATION_REQUEST_PENDING;
            $order->cancellation_request_reason = $reason;
            $order->cancellation_requested_at = now();
            $order->cancellation_request_reviewed_at = null;
            $order->cancellation_request_admin_note = null;
            $order->save();

            $this->dongBoTu($order);
        });
    }

    public function xuLyYeuCauHuy(bool $approved, ?string $adminNote = null): void
    {
        DB::transaction(function () use ($approved, $adminNote) {
            $order = $this->khoaBanGhi();

            if ($order->cancellation_request_status !== self::CANCELLATION_REQUEST_PENDING) {
                throw new \RuntimeException('Đơn hàng không có yêu cầu hủy đang chờ xử lý.');
            }
            if (! in_array($order->trangThaiChuan(), [self::CHO_DUYET, self::DANG_XU_LY], true)) {
                throw new \RuntimeException('Không thể xử lý yêu cầu hủy sau khi đơn bắt đầu giao.');
            }

            if ($approved) {
                if ($order->TrangThaiThanhToan !== self::TT_PAID) {
                    throw new \RuntimeException('Đơn hàng không còn ở trạng thái đã thanh toán.');
                }

                $order->hoanKhoVaVoucher();
                $order->TrangThai = self::DA_HUY;
                $order->TrangThaiThanhToan = self::thanhToanKhiHuy(
                    $order->TrangThaiThanhToan,
                    $order->payment_ref,
                    $order->PhuongThucThanhToan
                );
                if ($order->laCod()) {
                    $order->paid_at = null;
                }
                $order->cancellation_request_status = self::CANCELLATION_REQUEST_APPROVED;
            } else {
                $order->cancellation_request_status = self::CANCELLATION_REQUEST_REJECTED;
            }

            $order->cancellation_request_admin_note = $adminNote;
            $order->cancellation_request_reviewed_at = now();
            $order->save();

            $this->dongBoTu($order);
        });
    }

    /**
     * Các bước chuyển trạng thái hợp lệ
     */
    protected static function chuyenTrangThaiHopLe(string $from, string $to): bool
    {
        $active = [self::CHO_DUYET, self::DANG_XU_LY, self::DANG_GIAO];

        if (in_array($from, $active, true)) {
            return in_array($to, array_merge($active, [self::DA_GIAO, self::DA_HUY]), true);
        }

        if ($from === self::DA_GIAO) {
            return false; // Đơn đã giao là trạng thái cuối, không cho hủy hay lùi ngược
        }

        if ($from === self::DA_HUY) {
            return $to === self::CHO_DUYET; // Chỉ cho phép khôi phục về Chờ duyệt (khóa không cho khôi phục về Đang xử lý / Đang giao / Đã giao)
        }

        return false;
    }

    /**
     * Admin cập nhật trạng thái vận đơn & thanh toán. Ném \RuntimeException nếu không hợp lệ.
     */
    public function capNhatTrangThai(string $rawStatus, ?string $paymentStatus = null): void
    {
        $newStatus = self::chuanHoaTrangThai($rawStatus);
        if ($newStatus === null) {
            throw new \InvalidArgumentException('Trạng thái đơn hàng không hợp lệ.');
        }

        if ($paymentStatus !== null && ! in_array($paymentStatus, self::TRANG_THAI_THANH_TOAN, true)) {
            throw new \InvalidArgumentException('Trạng thái thanh toán không hợp lệ.');
        }

        DB::transaction(function () use ($newStatus, $paymentStatus) {
            $order = $this->khoaBanGhi();
            $oldStatus = $order->trangThaiChuan() ?? self::CHO_DUYET;
            $oldPayment = $order->TrangThaiThanhToan ?? self::TT_PENDING;

            if ($oldStatus === self::DA_GIAO && $newStatus !== self::DA_GIAO) {
                throw new \RuntimeException('Đơn hàng đã giao thành công đã được khóa, không thể thay đổi trạng thái.');
            }
            if ($oldStatus !== $newStatus && ! self::chuyenTrangThaiHopLe($oldStatus, $newStatus)) {
                throw new \RuntimeException("Không thể chuyển đơn hàng từ '{$oldStatus}' sang '{$newStatus}'.");
            }
            if ($order->cancellation_request_status === self::CANCELLATION_REQUEST_PENDING
                && in_array($newStatus, [self::DANG_GIAO, self::DA_GIAO], true)) {
                throw new \RuntimeException('Hãy xử lý yêu cầu hủy của khách trước khi bắt đầu giao đơn.');
            }

            $isAllowedRefundUpdate = ! $order->laCod()
                && $newStatus === self::DA_HUY
                && (
                    ($paymentStatus === self::TT_CAN_HOAN_TIEN && $oldPayment === self::TT_PAID)
                    || ($paymentStatus === self::TT_DA_HOAN_TIEN && in_array($oldPayment, [self::TT_PAID, self::TT_CAN_HOAN_TIEN], true))
                );
            $isAllowedLegacyVietQrConfirm = $order->PhuongThucThanhToan === 'VIETQR'
                && $newStatus !== self::DA_HUY
                && $paymentStatus === self::TT_PAID
                && in_array($oldPayment, [self::TT_PENDING, self::TT_PENDING_VERIFY], true);
            if ($paymentStatus !== null && $paymentStatus !== $oldPayment && ! $isAllowedRefundUpdate && ! $isAllowedLegacyVietQrConfirm) {
                throw new \RuntimeException('Dùng luồng xác nhận hoặc hoàn tiền tương ứng để thay đổi trạng thái thanh toán.');
            }
            if ($order->PhuongThucThanhToan === 'VIETQR'
                && $newStatus === self::DA_GIAO
                && $oldPayment !== self::TT_PAID
                && ! $isAllowedLegacyVietQrConfirm) {
                throw new \RuntimeException('Cần xác nhận đã nhận tiền VietQR trước khi hoàn tất giao hàng.');
            }

            // 1. Hủy: hoàn kho & voucher
            if ($newStatus === self::DA_HUY && $oldStatus !== self::DA_HUY) {
                $order->hoanKhoVaVoucher();
            }

            // 2. Khôi phục từ Đã hủy về Chờ duyệt: kiểm tra & trừ lại tồn kho + voucher (chống âm kho / vượt lượt dùng)
            if ($oldStatus === self::DA_HUY && $newStatus !== self::DA_HUY) {
                if (! $order->laCod() && $oldPayment === self::TT_DA_HOAN_TIEN) {
                    throw new \RuntimeException('Đơn hàng đã hoàn tiền cho khách, không thể khôi phục. Vui lòng tạo đơn mới.');
                }

                foreach ($order->chiTiets()->get() as $ct) {
                    $sach = Sach::where('MaSach', $ct->MaSach)->lockForUpdate()->first();
                    if (! $sach || $sach->SoLuongTon < $ct->SoLuong) {
                        $tenSach = $sach ? $sach->TenSach : "ID #{$ct->MaSach}";
                        $tonHienTai = $sach ? $sach->SoLuongTon : 0;
                        throw new \RuntimeException("Không thể khôi phục đơn hàng: Sách '{$tenSach}' không đủ tồn kho (Cần {$ct->SoLuong}, kho còn {$tonHienTai}).");
                    }
                    $sach->decrement('SoLuongTon', $ct->SoLuong);
                }

                if (! empty($order->MaGiamGia)) {
                    $coupon = MaGiamGia::where('Code', $order->MaGiamGia)->lockForUpdate()->first();
                    if ($coupon) {
                        if ($coupon->SoLuong > 0 && $coupon->DaSuDung >= $coupon->SoLuong) {
                            throw new \RuntimeException("Không thể khôi phục đơn hàng: Mã giảm giá '{$order->MaGiamGia}' đã hết lượt sử dụng.");
                        }
                        if ($coupon->GioiHanMoiKhach !== null && $coupon->GioiHanMoiKhach > 0) {
                            $usedByCustomer = self::where('MaKH', $order->MaKH)
                                ->where('MaGiamGia', $coupon->Code)
                                ->where('MaDH', '!=', $order->MaDH)
                                ->whereNotIn('TrangThai', [self::DA_HUY, 'DaHuy'])
                                ->count();
                            if ($usedByCustomer >= $coupon->GioiHanMoiKhach) {
                                throw new \RuntimeException("Không thể khôi phục đơn hàng: Khách đã dùng hết lượt mã giảm giá '{$order->MaGiamGia}'.");
                            }
                        }
                        $coupon->increment('DaSuDung', 1);
                    }
                }
            }

            $order->TrangThai = $newStatus;
            if ($newStatus === self::DA_HUY
                && $oldStatus !== self::DA_HUY
                && $order->cancellation_request_status === self::CANCELLATION_REQUEST_PENDING) {
                $order->cancellation_request_status = self::CANCELLATION_REQUEST_APPROVED;
                $order->cancellation_request_reviewed_at = now();
            }
            $order->TrangThaiThanhToan = self::xacDinhThanhToan(
                $oldStatus,
                $newStatus,
                $oldPayment,
                $paymentStatus,
                $order->payment_ref,
                $order->PhuongThucThanhToan
            );
            if ($newStatus === self::DA_HUY && $order->laCod()) {
                $order->paid_at = null;
            } elseif (in_array($order->TrangThaiThanhToan, self::TRANG_THAI_TINH_DOANH_THU, true) && ! $order->paid_at) {
                $order->paid_at = now();
            }
            $order->save();

            $this->dongBoTu($order);
        });
    }

    /**
     * Quy tắc trạng thái thanh toán theo trạng thái đơn
     */
    protected static function xacDinhThanhToan(
        string $oldStatus,
        string $newStatus,
        string $oldPayment,
        ?string $input,
        ?string $paymentRef,
        ?string $paymentMethod = null
    ): string {
        $p = $input ?? $oldPayment;
        $refundStates = [self::TT_CAN_HOAN_TIEN, self::TT_DA_HOAN_TIEN];
        $isCod = strtoupper((string) ($paymentMethod ?: 'COD')) === 'COD';

        // Đã giao = đã thu tiền (COD bưu tá thu / CK đã nhận)
        if ($newStatus === self::DA_GIAO) {
            return self::TT_PAID;
        }

        if ($newStatus === self::DA_HUY) {
            if ($isCod) {
                return self::TT_PENDING;
            }
            if ($oldPayment === self::TT_PAID && Str::startsWith((string) $paymentRef, 'MOCK-')) {
                return self::TT_PENDING;
            }
            if ($oldPayment === self::TT_DA_HOAN_TIEN) {
                return self::TT_DA_HOAN_TIEN; // Đã trả tiền cho khách thì không quay lại được
            }
            if ($p === self::TT_PAID || ($oldStatus !== self::DA_HUY && $oldPayment === self::TT_PAID)) {
                return self::TT_CAN_HOAN_TIEN;
            }
            if ($oldPayment === self::TT_CAN_HOAN_TIEN && ! in_array($p, $refundStates, true)) {
                return self::TT_CAN_HOAN_TIEN; // Vẫn còn nợ khách
            }

            return $p;
        }

        // Đơn đang hoạt động
        if (in_array($p, $refundStates, true)) {
            if ($oldPayment === self::TT_CAN_HOAN_TIEN) {
                return self::TT_PAID; // Khôi phục đơn chưa hoàn tiền -> tiền khách vẫn ở shop
            }
            throw new \RuntimeException('Chỉ đơn đã hủy mới có trạng thái hoàn tiền.');
        }

        return $p;
    }

    /**
     * Admin xóa 1 món lẻ trong đơn: hoàn kho & tính lại tiền theo quy tắc voucher lúc đặt.
     * Ném \RuntimeException nếu không hợp lệ.
     */
    public function xoaMon(int $maSach): void
    {
        DB::transaction(function () use ($maSach) {
            $order = $this->khoaBanGhi();

            if ($order->laDaGiao() || $order->laDaHuy()) {
                throw new \RuntimeException('Không thể xóa món trong đơn đã giao hoặc đã hủy.');
            }

            if ($order->laDaThanhToan()) {
                throw new \RuntimeException('Đơn hàng đã thanh toán, không thể bớt món (sẽ lệch tiền khách đã trả). Hãy hủy đơn và hoàn tiền nếu cần.');
            }

            $chiTiet = ChiTietDonHang::where('MaDH', $order->MaDH)->where('MaSach', $maSach)->first();
            if (! $chiTiet) {
                throw new \RuntimeException('Không tìm thấy sản phẩm trong đơn hàng.');
            }

            Sach::where('MaSach', $maSach)->increment('SoLuongTon', $chiTiet->SoLuong);
            ChiTietDonHang::where('MaDH', $order->MaDH)->where('MaSach', $maSach)->delete();

            $remaining = ChiTietDonHang::where('MaDH', $order->MaDH)->get();

            if ($remaining->isEmpty()) {
                if (! empty($order->MaGiamGia)) {
                    MaGiamGia::where('Code', $order->MaGiamGia)
                        ->where('DaSuDung', '>', 0)
                        ->decrement('DaSuDung', 1);
                }
                $order->PhiVanChuyen = 0;
                $order->SoTienGiam = 0;
                $order->TongTien = 0;
                $order->TrangThai = self::DA_HUY;
            } else {
                $subtotal = (float) $remaining->sum(fn ($item) => $item->SoLuong * $item->DonGia);
                $discount = $order->tinhLaiGiamGia($subtotal);

                $order->SoTienGiam = $discount;
                $order->PhiVanChuyen = self::tinhPhiVanChuyen($subtotal);
                $order->TongTien = max(0, $subtotal - $discount) + $order->PhiVanChuyen;
            }

            $order->save();
            $this->dongBoTu($order);
        });
    }

    /**
     * Tính lại tiền giảm khi đơn thay đổi, dùng quy tắc voucher đã chụp lúc đặt hàng.
     * Nếu không còn đạt đơn tối thiểu -> gỡ voucher & hoàn lượt dùng.
     */
    protected function tinhLaiGiamGia(float $subtotal): float
    {
        if (empty($this->MaGiamGia)) {
            return 0;
        }

        $rule = $this->ThongTinGiamGia;
        $coupon = MaGiamGia::where('Code', $this->MaGiamGia)->first();

        if (! $rule && $coupon) {
            // Đơn cũ (trước khi có snapshot): dùng cấu hình voucher hiện tại
            $rule = $coupon->snapshot();
        }

        if (! $rule) {
            // Đơn cũ và voucher đã bị xóa: giữ nguyên số tiền giảm, không để khách bị tăng tiền
            return (float) min((float) $this->SoTienGiam, $subtotal);
        }

        $discount = MaGiamGia::tinhGiamTheoQuyTac($rule, $subtotal);
        if ($discount !== null) {
            return $discount;
        }

        // Không còn đủ điều kiện đơn tối thiểu -> gỡ voucher và hoàn lượt dùng
        if ($coupon && $coupon->DaSuDung > 0) {
            $coupon->decrement('DaSuDung', 1);
        }
        $this->MaGiamGia = null;
        $this->ThongTinGiamGia = null;

        return 0;
    }
}
