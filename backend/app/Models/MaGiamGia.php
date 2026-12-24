<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaGiamGia extends Model
{
    use HasFactory;

    protected $table = 'magiamgia';

    protected $primaryKey = 'MaMGG';

    protected $fillable = [
        'Code',
        'MoTa',
        'LoaiGiam', // 'fixed' | 'percent'
        'GiaTriGiam',
        'GiamToiDa',
        'DonToiThieu',
        'SoLuong',
        'GioiHanMoiKhach',
        'DaSuDung',
        'NgayBatDau',
        'NgayKetThuc',
        'TrangThai',
    ];

    protected $casts = [
        'GiaTriGiam' => 'decimal:2',
        'GiamToiDa' => 'decimal:2',
        'DonToiThieu' => 'decimal:2',
        'SoLuong' => 'integer',
        'GioiHanMoiKhach' => 'integer',
        'DaSuDung' => 'integer',
        'NgayBatDau' => 'datetime',
        'NgayKetThuc' => 'datetime',
        'TrangThai' => 'boolean',
    ];

    /**
     * Voucher đã phát sinh trong đơn hàng (đã dùng ít nhất 1 lần) -> không được xóa / đổi mã
     */
    public function daPhatSinhGiaoDich(): bool
    {
        return $this->DaSuDung > 0 || DonHang::where('MaGiamGia', $this->Code)->exists();
    }

    /**
     * Ảnh chụp quy tắc giảm giá để lưu kèm đơn hàng
     */
    public function snapshot(): array
    {
        return [
            'Code' => $this->Code,
            'LoaiGiam' => $this->LoaiGiam,
            'GiaTriGiam' => (float) $this->GiaTriGiam,
            'GiamToiDa' => $this->GiamToiDa !== null ? (float) $this->GiamToiDa : null,
            'DonToiThieu' => (float) $this->DonToiThieu,
        ];
    }

    /**
     * Tính số tiền giảm theo 1 bộ quy tắc (không kiểm tra hạn/lượt dùng).
     * Trả về null nếu tiền sách chưa đạt đơn tối thiểu.
     */
    public static function tinhGiamTheoQuyTac(array $rule, float $tongTienHang): ?float
    {
        if ($tongTienHang < (float) ($rule['DonToiThieu'] ?? 0)) {
            return null;
        }

        if (($rule['LoaiGiam'] ?? 'fixed') === 'percent') {
            $discount = round($tongTienHang * ((float) $rule['GiaTriGiam']) / 100, 0);
            $max = $rule['GiamToiDa'] ?? null;
            if ($max !== null && (float) $max > 0) {
                $discount = min($discount, (float) $max);
            }
        } else {
            $discount = (float) $rule['GiaTriGiam'];
        }

        return (float) min($discount, $tongTienHang);
    }

    /**
     * Kiểm tra điều kiện hợp lệ của mã giảm giá với tổng tiền hàng tạm tính
     * Trả về mảng ['valid' => bool, 'message' => string, 'discount' => float]
     */
    public function kiemTraVaTinhGiam(float $tongTienHang, ?int $maKH = null): array
    {
        if (! $this->TrangThai) {
            return ['valid' => false, 'message' => 'Mã giảm giá này hiện đang tạm ngưng áp dụng.', 'discount' => 0];
        }

        $now = Carbon::now();
        if ($this->NgayBatDau && $now->lt($this->NgayBatDau)) {
            return ['valid' => false, 'message' => 'Mã giảm giá chưa đến thời gian bắt đầu sử dụng.', 'discount' => 0];
        }

        if ($this->NgayKetThuc && $now->gt($this->NgayKetThuc)) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã hết hạn sử dụng.', 'discount' => 0];
        }

        if ($this->SoLuong > 0 && $this->DaSuDung >= $this->SoLuong) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng.', 'discount' => 0];
        }

        if ($maKH !== null && $this->GioiHanMoiKhach !== null && $this->GioiHanMoiKhach > 0) {
            $usedByCustomer = DonHang::where('MaKH', $maKH)
                ->where('MaGiamGia', $this->Code)
                ->whereNotIn('TrangThai', [DonHang::DA_HUY, 'DaHuy'])
                ->count();

            if ($usedByCustomer >= $this->GioiHanMoiKhach) {
                return [
                    'valid' => false,
                    'message' => "Bạn đã sử dụng hết lượt cho phép ({$this->GioiHanMoiKhach} lần) của mã '{$this->Code}'.",
                    'discount' => 0,
                ];
            }
        }

        $discount = self::tinhGiamTheoQuyTac($this->snapshot(), $tongTienHang);
        if ($discount === null) {
            $formatted = number_format((float) $this->DonToiThieu, 0, ',', '.').' đ';

            return [
                'valid' => false,
                'message' => "Mã '{$this->Code}' chỉ áp dụng cho đơn hàng có tiền sách từ {$formatted} trở lên.",
                'discount' => 0,
            ];
        }

        return [
            'valid' => true,
            'message' => 'Áp dụng mã giảm giá thành công!',
            'discount' => $discount,
        ];
    }
}
