<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChiTietDonHang;
use App\Models\Sach;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookController extends Controller
{
    protected $cloudinaryService;

    public function __construct(CloudinaryService $cloudinaryService)
    {
        $this->cloudinaryService = $cloudinaryService;
    }

    /**
     * Danh sách sách kèm tìm kiếm, thống kê đánh giá/đã bán & bộ lọc đa tầng chuẩn giá thực bán
     */
    public function index(Request $request)
    {
        $effectivePriceSql = 'CASE WHEN IsSale = 1 AND GiaSale IS NOT NULL THEN GiaSale ELSE GiaBan END';

        $query = Sach::with(['tacGia', 'nhaXuatBan', 'loaiSach', 'danhMuc'])->withStats();

        // Tìm kiếm theo từ khóa (tên sách hoặc tác giả)
        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('TenSach', 'like', "%{$keyword}%")
                    ->orWhereHas('tacGia', function ($qTG) use ($keyword) {
                        $qTG->where('TenTG', 'like', "%{$keyword}%");
                    });
            });
        }

        // Lọc theo Danh mục (bao gồm cả danh mục con)
        if ($request->filled('category_id')) {
            $catId = $request->category_id;
            $query->where(function ($q) use ($catId) {
                $q->where('MaDanhMuc', $catId)
                    ->orWhereHas('danhMuc', function ($subQ) use ($catId) {
                        $subQ->where('ParentID', $catId);
                    });
            });
        }

        // Lọc theo Tác giả
        if ($request->filled('author_id')) {
            $query->where('MaTG', $request->author_id);
        }

        // Lọc theo Nhà xuất bản
        if ($request->filled('publisher_id')) {
            $query->where('MaNXB', $request->publisher_id);
        }

        // Lọc theo Loại sách / Định dạng bìa
        if ($request->filled('type_id')) {
            $query->where('MaLoaiSach', $request->type_id);
        }

        // Lọc sách đang giảm giá (Flash sale / IsSale)
        if ($request->boolean('is_sale')) {
            $query->where('IsSale', true);
        }

        // Lọc sách còn hàng
        if ($request->boolean('in_stock')) {
            $query->where('SoLuongTon', '>', 0);
        }

        // Lọc theo khoảng giá thực bán (đã tính giá giảm)
        if ($request->filled('min_price')) {
            $query->whereRaw("({$effectivePriceSql}) >= ?", [(float) $request->min_price]);
        }
        if ($request->filled('max_price')) {
            $query->whereRaw("({$effectivePriceSql}) <= ?", [(float) $request->max_price]);
        }

        // Sắp xếp theo tiêu chí
        $sortBy = $request->get('sort', 'newest');
        switch ($sortBy) {
            case 'price_asc':
                $query->orderByRaw("({$effectivePriceSql}) ASC");
                break;
            case 'price_desc':
                $query->orderByRaw("({$effectivePriceSql}) DESC");
                break;
            case 'discount':
                $query->orderBy('PhanTramGiamGia', 'desc');
                break;
            case 'best_selling':
                $query->orderByDesc('total_sold')->orderByDesc('MaSach');
                break;
            case 'rating':
                $query->orderByDesc('avg_rating')->orderByDesc('reviews_count');
                break;
            case 'newest':
            default:
                $query->orderBy('MaSach', 'desc');
                break;
        }

        $perPage = min(max((int) $request->get('per_page', 12), 1), 100);
        $books = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $books->items(),
            'pagination' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
        ]);
    }

    /**
     * Chi tiết cuốn sách kèm đánh giá đã duyệt (có nhãn Đã mua hàng)
     */
    public function show($id)
    {
        $book = Sach::with([
            'tacGia',
            'nhaXuatBan',
            'loaiSach',
            'danhMuc',
            'binhLuans' => function ($q) {
                $q->where('TrangThai', 'approved')
                    ->with('khachHang')
                    ->orderBy('NgayBinhLuan', 'desc');
            },
        ])->withStats()->find($id);

        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách yêu cầu.',
            ], 404);
        }

        // Kiểm tra danh sách khách hàng đã từng mua cuốn sách này (đơn không bị hủy) để gắn nhãn "Đã mua hàng"
        $commenterIds = $book->binhLuans->pluck('MaKH')->unique()->filter()->values();
        $verifiedBuyerIds = [];
        if ($commenterIds->isNotEmpty()) {
            $verifiedBuyerIds = ChiTietDonHang::where('MaSach', $book->MaSach)
                ->whereHas('donHang', function ($q) use ($commenterIds) {
                    $q->whereIn('MaKH', $commenterIds)
                        ->whereNotIn('TrangThai', ['Đã hủy', 'DaHuy']);
                })
                ->with('donHang:MaDH,MaKH')
                ->get()
                ->pluck('donHang.MaKH')
                ->unique()
                ->toArray();
        }

        $book->binhLuans->each(function ($bl) use ($verifiedBuyerIds) {
            $bl->setAttribute('da_mua_hang', in_array($bl->MaKH, $verifiedBuyerIds));
        });

        return response()->json([
            'success' => true,
            'data' => $book,
        ]);
    }

    /**
     * Lấy danh sách 4 cuốn sách liên quan cùng danh mục hoặc cùng tác giả
     */
    public function related($id)
    {
        $book = Sach::find($id);
        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách.',
            ], 404);
        }

        $related = Sach::with(['tacGia', 'danhMuc'])
            ->withStats()
            ->where('MaSach', '!=', $book->MaSach)
            ->where(function ($q) use ($book) {
                if ($book->MaDanhMuc) {
                    $q->where('MaDanhMuc', $book->MaDanhMuc);
                }
                if ($book->MaTG) {
                    $q->orWhere('MaTG', $book->MaTG);
                }
            })
            ->orderByDesc('SoLuongTon')
            ->take(4)
            ->get();

        // Nếu chưa đủ 4 cuốn liên quan, bổ sung các cuốn mới nhất còn hàng
        if ($related->count() < 4) {
            $excludeIds = $related->pluck('MaSach')->push($book->MaSach)->toArray();
            $extra = Sach::with(['tacGia', 'danhMuc'])
                ->withStats()
                ->whereNotIn('MaSach', $excludeIds)
                ->orderByDesc('SoLuongTon')
                ->orderByDesc('MaSach')
                ->take(4 - $related->count())
                ->get();
            $related = $related->concat($extra);
        }

        return response()->json([
            'success' => true,
            'data' => $related->values(),
        ]);
    }

    /**
     * Thêm sách mới (Admin)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'TenSach' => 'required|string|max:200',
            'GiaBan' => 'required|numeric|min:0',
            'SoLuongTon' => 'required|integer|min:0',
            'PhanTramGiamGia' => 'nullable|integer|min:0|max:100',
            'AnhBia' => 'nullable|image|max:5120',
            'AnhBiaUrl' => 'nullable|url|max:255',
            'MaTG' => 'nullable|exists:tacgia,MaTG',
            'MaNXB' => 'nullable|exists:nhaxuatban,MaNXB',
            'MaLoaiSach' => 'nullable|exists:loaisach,MaLoaiSach',
            'MaDanhMuc' => 'nullable|exists:danhmuc,MaDanhMuc',
            'NamXuatBan' => 'nullable|integer',
            'LanTaiBan' => 'nullable|integer',
            'MoTa' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $request->except(['AnhBia', 'AnhBiaUrl']);

        if ($request->hasFile('AnhBia')) {
            $data['AnhBia'] = $this->cloudinaryService->uploadImage($request->file('AnhBia'));
        } elseif ($request->filled('AnhBiaUrl')) {
            $data['AnhBia'] = trim($request->AnhBiaUrl);
        }

        $book = new Sach($data);
        $book->tinhGiaSale();
        $book->save();

        return response()->json([
            'success' => true,
            'message' => 'Thêm sách mới thành công!',
            'data' => $book->load(['tacGia', 'nhaXuatBan', 'loaiSach', 'danhMuc']),
        ], 201);
    }

    /**
     * Cập nhật thông tin sách (Admin)
     */
    public function update(Request $request, $id)
    {
        $book = Sach::find($id);
        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách cần cập nhật.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'TenSach' => 'sometimes|required|string|max:200',
            'GiaBan' => 'sometimes|required|numeric|min:0',
            'SoLuongTon' => 'sometimes|required|integer|min:0',
            'PhanTramGiamGia' => 'nullable|integer|min:0|max:100',
            'AnhBia' => 'nullable|image|max:5120',
            'AnhBiaUrl' => 'nullable|url|max:255',
            'MaTG' => 'nullable|exists:tacgia,MaTG',
            'MaNXB' => 'nullable|exists:nhaxuatban,MaNXB',
            'MaLoaiSach' => 'nullable|exists:loaisach,MaLoaiSach',
            'MaDanhMuc' => 'nullable|exists:danhmuc,MaDanhMuc',
            'NamXuatBan' => 'nullable|integer',
            'LanTaiBan' => 'nullable|integer',
            'MoTa' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $request->except(['AnhBia', 'AnhBiaUrl']);

        if ($request->hasFile('AnhBia')) {
            $data['AnhBia'] = $this->cloudinaryService->uploadImage($request->file('AnhBia'));
        } elseif ($request->filled('AnhBiaUrl')) {
            $data['AnhBia'] = trim($request->AnhBiaUrl);
        }

        $book->fill($data);
        $book->tinhGiaSale();
        $book->save();

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật sách thành công!',
            'data' => $book->fresh(['tacGia', 'nhaXuatBan', 'loaiSach', 'danhMuc']),
        ]);
    }

    /**
     * Xóa sách (Admin) - Kiểm tra toàn vẹn giao dịch đơn hàng trước khi xóa
     */
    public function destroy($id)
    {
        $book = Sach::find($id);
        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách cần xóa.',
            ], 404);
        }

        if (ChiTietDonHang::where('MaSach', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa cuốn sách này vì đã phát sinh trong lịch sử đơn hàng. Để ngừng kinh doanh mà vẫn bảo toàn báo cáo doanh thu, vui lòng chỉnh tồn kho về 0.',
            ], 400);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa cuốn sách khỏi hệ thống.',
        ]);
    }

    /**
     * Nhập hàng nhanh vào kho (Admin)
     */
    public function nhapHang(Request $request, $id)
    {
        $request->validate([
            'soLuong' => 'required|integer|min:1',
        ]);

        $book = Sach::find($id);
        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách.',
            ], 404);
        }

        $book->increment('SoLuongTon', $request->soLuong);

        return response()->json([
            'success' => true,
            'message' => "Đã nhập thêm {$request->soLuong} cuốn sách vào kho!",
            'data' => $book->fresh(),
        ]);
    }
}
