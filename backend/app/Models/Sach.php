<?php

namespace App\Models;

use App\Support\BookCoverMockup;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sach extends Model
{
    use HasFactory;

    protected $table = 'sach';

    protected $primaryKey = 'MaSach';

    protected $fillable = [
        'TenSach',
        'AnhBia',
        'GiaBan',
        'SoLuongTon',
        'PhanTramGiamGia',
        'GiaSale',
        'IsSale',
        'NamXuatBan',
        'LanTaiBan',
        'MoTa',
        'MaTG',
        'MaNXB',
        'MaLoaiSach',
        'MaDanhMuc',
    ];

    protected $casts = [
        'GiaBan' => 'decimal:2',
        'GiaSale' => 'decimal:2',
        'IsSale' => 'boolean',
        'SoLuongTon' => 'integer',
        'PhanTramGiamGia' => 'integer',
    ];

    public function tacGia()
    {
        return $this->belongsTo(TacGia::class, 'MaTG', 'MaTG');
    }

    public function nhaXuatBan()
    {
        return $this->belongsTo(NhaXuatBan::class, 'MaNXB', 'MaNXB');
    }

    public function loaiSach()
    {
        return $this->belongsTo(LoaiSach::class, 'MaLoaiSach', 'MaLoaiSach');
    }

    public function danhMuc()
    {
        return $this->belongsTo(DanhMuc::class, 'MaDanhMuc', 'MaDanhMuc');
    }

    public function binhLuans()
    {
        return $this->hasMany(BinhLuan::class, 'MaSach', 'MaSach');
    }

    public function chiTietDonHangs()
    {
        return $this->hasMany(ChiTietDonHang::class, 'MaSach', 'MaSach');
    }

    public function yeuThichs()
    {
        return $this->hasMany(YeuThich::class, 'MaSach', 'MaSach');
    }

    /**
     * Nạp kèm thống kê thực tế: điểm đánh giá sao trung bình, số lượt đánh giá đã duyệt và tổng số lượng đã bán (đơn Đã giao)
     */
    public function scopeWithStats($query)
    {
        return $query
            ->withCount(['binhLuans as reviews_count' => function ($q) {
                $q->where('TrangThai', 'approved');
            }])
            ->withAvg(['binhLuans as avg_rating' => function ($q) {
                $q->where('TrangThai', 'approved');
            }], 'SoSao')
            ->withSum(['chiTietDonHangs as total_sold' => function ($q) {
                $q->whereHas('donHang', function ($dq) {
                    $dq->whereIn('TrangThai', ['Đã giao', 'DaGiao']);
                });
            }], 'SoLuong');
    }

    /**
     * Tự động tính giá Sale dựa theo phần trăm giảm giá
     */
    public function tinhGiaSale(): float
    {
        if ($this->PhanTramGiamGia > 0) {
            $giaSale = $this->GiaBan * (100 - $this->PhanTramGiamGia) / 100;
            $this->GiaSale = round($giaSale, 0);
            $this->IsSale = true;
        } else {
            $this->GiaSale = null;
            $this->IsSale = false;
        }

        return (float) ($this->GiaSale ?? $this->GiaBan);
    }

    /**
     * Lấy giá hiện hành của sách (Giá Sale nếu đang khuyến mãi, hoặc Giá Gốc)
     */
    public function getGiaHienHanhAttribute(): float
    {
        return ($this->IsSale && $this->GiaSale !== null) ? (float) $this->GiaSale : (float) $this->GiaBan;
    }

    /**
     * Lấy URL ảnh bìa hiển thị đầy đủ
     */
    public function getAnhBiaUrlAttribute(): string
    {
        $fallback = asset('assets/covers/book-placeholder.svg');
        $cover = trim((string) $this->AnhBia);

        if ($cover === '') {
            $category = $this->relationLoaded('danhMuc') ? $this->danhMuc?->TenDanhMuc : null;

            return asset(BookCoverMockup::pathForCategory($category));
        }

        if (preg_match('/^https?:\\/\\//i', $cover)) {
            return filter_var($cover, FILTER_VALIDATE_URL) ? $cover : $fallback;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $cover)
            || str_contains($cover, '<')
            || str_contains($cover, '>')) {
            return $fallback;
        }

        return asset(ltrim($cover, '/'));
    }

    public function getUsesCoverMockupAttribute(): bool
    {
        return trim((string) $this->AnhBia) === '' || BookCoverMockup::isMockupPath($this->AnhBia);
    }

    /**
     * Kiểm tra tồn kho
     */
    public function kiemTraTonKho(int $soLuong): bool
    {
        return $this->SoLuongTon >= $soLuong;
    }
}
