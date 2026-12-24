<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BinhLuan;
use App\Models\ChiTietDonHang;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Lấy danh sách bình luận đã duyệt của cuốn sách kèm thống kê sao & nhãn "Đã mua hàng" (Public)
     */
    public function getByBook($maSach)
    {
        $comments = BinhLuan::with('khachHang')
            ->where('MaSach', $maSach)
            ->where('TrangThai', 'approved')
            ->orderBy('NgayBinhLuan', 'desc')
            ->get();

        $commenterIds = $comments->pluck('MaKH')->unique()->filter()->values();
        $verifiedBuyerIds = [];
        if ($commenterIds->isNotEmpty()) {
            $verifiedBuyerIds = ChiTietDonHang::where('MaSach', $maSach)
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

        $comments->each(function ($bl) use ($verifiedBuyerIds) {
            $bl->setAttribute('da_mua_hang', in_array($bl->MaKH, $verifiedBuyerIds));
        });

        $total = $comments->count();
        $avgRating = $total > 0 ? round($comments->avg('SoSao') ?: 5, 1) : 0;

        return response()->json([
            'success' => true,
            'data' => $comments,
            'summary' => [
                'total' => $total,
                'avg_rating' => $avgRating,
            ],
        ]);
    }

    /**
     * Đăng bình luận & đánh giá sao mới (Khách hàng - mặc định trạng thái 'pending')
     */
    public function store(Request $request)
    {
        $request->validate([
            'MaSach' => 'required|exists:sach,MaSach',
            'SoSao' => 'nullable|integer|min:1|max:5',
            'NoiDung' => 'required|string|min:3|max:1000',
        ], [
            'NoiDung.required' => 'Vui lòng nhập nội dung đánh giá/bình luận.',
            'NoiDung.min' => 'Nội dung bình luận phải có ít nhất 3 ký tự.',
            'SoSao.min' => 'Số sao đánh giá từ 1 đến 5.',
            'SoSao.max' => 'Số sao đánh giá từ 1 đến 5.',
        ]);

        $khachHang = $request->user()->khachHang;
        if (! $khachHang) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn cần có hồ sơ khách hàng để gửi đánh giá.',
            ], 400);
        }

        $comment = BinhLuan::create([
            'MaKH' => $khachHang->MaKH,
            'MaSach' => $request->MaSach,
            'SoSao' => (int) $request->input('SoSao', 5),
            'NoiDung' => trim($request->NoiDung),
            'NgayBinhLuan' => now(),
            'TrangThai' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Gửi đánh giá thành công! Nhận xét của bạn đang chờ Quản trị viên kiểm duyệt trước khi hiển thị.',
            'data' => $comment->load('khachHang'),
        ], 201);
    }

    /**
     * Admin xem danh sách bình luận (có filter trạng thái & tìm kiếm)
     */
    public function adminIndex(Request $request)
    {
        $query = BinhLuan::with(['khachHang', 'sach'])
            ->orderBy('NgayBinhLuan', 'desc');

        if ($request->filled('status')) {
            $query->where('TrangThai', $request->status);
        }

        if ($request->filled('rating')) {
            $query->where('SoSao', (int) $request->rating);
        }

        $comments = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $comments->items(),
            'pagination' => [
                'current_page' => $comments->currentPage(),
                'last_page' => $comments->lastPage(),
                'per_page' => $comments->perPage(),
                'total' => $comments->total(),
            ],
        ]);
    }

    /**
     * Admin duyệt hoặc từ chối bình luận
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'TrangThai' => 'required|in:approved,rejected,pending',
        ]);

        $comment = BinhLuan::findOrFail($id);
        $comment->TrangThai = $request->TrangThai;
        $comment->save();

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật trạng thái bình luận thành công!',
            'data' => $comment,
        ]);
    }

    /**
     * Admin xóa bình luận
     */
    public function destroy($id)
    {
        $comment = BinhLuan::findOrFail($id);
        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa bình luận thành công.',
        ]);
    }
}
