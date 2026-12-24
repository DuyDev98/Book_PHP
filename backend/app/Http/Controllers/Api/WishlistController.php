<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KhachHang;
use App\Models\Sach;
use App\Models\YeuThich;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    private function resolveKhachHang($user): ?KhachHang
    {
        if ($user->khachHang) {
            return $user->khachHang;
        }

        return KhachHang::create([
            'Username' => $user->Username,
            'HoTen' => $user->Username,
        ]);
    }

    /**
     * Lấy danh sách sách yêu thích của người dùng hiện tại
     */
    public function index(Request $request)
    {
        $kh = $request->user()->khachHang;
        if (! $kh) {
            return response()->json([
                'success' => true,
                'data' => [
                    'ids' => [],
                    'books' => [],
                ],
            ]);
        }

        $bookIds = YeuThich::where('MaKH', $kh->MaKH)
            ->orderByDesc('created_at')
            ->pluck('MaSach')
            ->toArray();

        $books = [];
        if (! empty($bookIds)) {
            $booksMap = Sach::with(['tacGia', 'danhMuc'])
                ->withStats()
                ->whereIn('MaSach', $bookIds)
                ->get()
                ->keyBy('MaSach');

            foreach ($bookIds as $id) {
                if (isset($booksMap[$id])) {
                    $books[] = $booksMap[$id];
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'ids' => array_map('intval', $bookIds),
                'books' => $books,
            ],
        ]);
    }

    /**
     * Bật / Tắt yêu thích 1 cuốn sách
     */
    public function toggle(Request $request)
    {
        $request->validate([
            'MaSach' => 'required|exists:sach,MaSach',
        ]);

        $kh = $this->resolveKhachHang($request->user());
        $maSach = (int) $request->MaSach;

        $exists = YeuThich::where('MaKH', $kh->MaKH)->where('MaSach', $maSach)->exists();

        if ($exists) {
            YeuThich::where('MaKH', $kh->MaKH)->where('MaSach', $maSach)->delete();
            $liked = false;
            $message = 'Đã bỏ sách khỏi danh sách yêu thích.';
        } else {
            YeuThich::create([
                'MaKH' => $kh->MaKH,
                'MaSach' => $maSach,
            ]);
            $liked = true;
            $message = 'Đã lưu sách vào tủ sách yêu thích!';
        }

        $ids = YeuThich::where('MaKH', $kh->MaKH)->pluck('MaSach')->map(fn ($v) => (int) $v)->values();

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'liked' => $liked,
                'ids' => $ids,
                'total' => $ids->count(),
            ],
        ]);
    }

    /**
     * Xóa 1 cuốn sách khỏi danh sách yêu thích
     */
    public function remove(Request $request, $maSach)
    {
        $kh = $request->user()->khachHang;
        if ($kh) {
            YeuThich::where('MaKH', $kh->MaKH)->where('MaSach', $maSach)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa sách khỏi danh sách yêu thích.',
        ]);
    }
}
