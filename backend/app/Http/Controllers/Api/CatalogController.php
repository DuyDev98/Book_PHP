<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DanhMuc;
use App\Models\LoaiSach;
use App\Models\NhaXuatBan;
use App\Models\Sach;
use App\Models\TacGia;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    // ================= DANH MỤC =================
    public function getCategories()
    {
        // Lấy danh mục gốc kèm danh mục con (Cây danh mục đa cấp) và đếm số sách
        $categories = DanhMuc::with(['children' => function ($q) {
            $q->withCount('sachs');
        }])->withCount('sachs')->whereNull('ParentID')->get();

        $categories->each(function ($cat) {
            $childrenCount = $cat->children->sum('sachs_count');
            $cat->total_books = $cat->sachs_count + $childrenCount;
        });

        $allCategories = DanhMuc::withCount('sachs')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'tree' => $categories,
                'list' => $allCategories,
            ],
        ]);
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'TenDanhMuc' => 'required|string|max:100',
            'ParentID' => 'nullable|exists:danhmuc,MaDanhMuc',
        ]);

        $category = DanhMuc::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tạo danh mục mới thành công!',
            'data' => $category,
        ], 201);
    }

    public function updateCategory(Request $request, $id)
    {
        $category = DanhMuc::findOrFail($id);
        $request->validate([
            'TenDanhMuc' => 'required|string|max:100',
            'ParentID' => 'nullable|exists:danhmuc,MaDanhMuc',
        ]);

        $parentId = $request->input('ParentID');
        if ($parentId !== null && $parentId !== '') {
            if ((int) $parentId === (int) $category->MaDanhMuc) {
                return response()->json([
                    'success' => false,
                    'message' => 'Danh mục không thể chọn chính nó làm danh mục cha.',
                ], 422);
            }

            // Chặn vòng lặp phân cấp (chọn danh mục con/cháu làm cha)
            $cursor = DanhMuc::find($parentId);
            $visited = [(int) $category->MaDanhMuc];
            while ($cursor) {
                if (in_array((int) $cursor->MaDanhMuc, $visited, true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Không thể chọn danh mục con làm danh mục cha (gây vòng lặp phân cấp).',
                    ], 422);
                }
                $visited[] = (int) $cursor->MaDanhMuc;
                $cursor = $cursor->ParentID ? DanhMuc::find($cursor->ParentID) : null;
            }
        }

        $category->update([
            'TenDanhMuc' => trim($request->TenDanhMuc),
            'ParentID' => ($parentId === '' ? null : $parentId),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật danh mục thành công!',
            'data' => $category,
        ]);
    }

    public function destroyCategory($id)
    {
        $category = DanhMuc::findOrFail($id);

        if (DanhMuc::where('ParentID', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa danh mục này vì đang có các danh mục con trực thuộc.',
            ], 400);
        }

        if (Sach::where('MaDanhMuc', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa danh mục này vì đang có sách thuộc danh mục.',
            ], 400);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa danh mục!',
        ]);
    }

    // ================= TÁC GIẢ =================
    public function getAuthors()
    {
        $authors = TacGia::withCount('sachs')->get();

        return response()->json(['success' => true, 'data' => $authors]);
    }

    public function storeAuthor(Request $request)
    {
        $request->validate([
            'TenTG' => 'required|string|max:100',
            'NamSinh' => 'nullable|integer',
            'QueQuan' => 'nullable|string|max:100',
            'NamMat' => 'nullable|integer',
        ]);

        $author = TacGia::create($request->all());

        return response()->json(['success' => true, 'message' => 'Thêm tác giả thành công!', 'data' => $author], 201);
    }

    public function updateAuthor(Request $request, $id)
    {
        $author = TacGia::findOrFail($id);
        $author->update($request->all());

        return response()->json(['success' => true, 'message' => 'Cập nhật tác giả thành công!', 'data' => $author]);
    }

    public function destroyAuthor($id)
    {
        $author = TacGia::findOrFail($id);

        if (Sach::where('MaTG', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa tác giả này vì đang có sách liên kết.',
            ], 400);
        }

        $author->delete();

        return response()->json(['success' => true, 'message' => 'Đã xóa tác giả!']);
    }

    // ================= NHÀ XUẤT BẢN =================
    public function getPublishers()
    {
        $publishers = NhaXuatBan::withCount('sachs')->get();

        return response()->json(['success' => true, 'data' => $publishers]);
    }

    public function storePublisher(Request $request)
    {
        $request->validate([
            'TenNXB' => 'required|string|max:100',
            'NamThanhLap' => 'nullable|integer',
            'DiaChi' => 'nullable|string|max:100',
        ]);

        $publisher = NhaXuatBan::create($request->all());

        return response()->json(['success' => true, 'message' => 'Thêm NXB thành công!', 'data' => $publisher], 201);
    }

    public function updatePublisher(Request $request, $id)
    {
        $publisher = NhaXuatBan::findOrFail($id);
        $publisher->update($request->all());

        return response()->json(['success' => true, 'message' => 'Cập nhật NXB thành công!', 'data' => $publisher]);
    }

    public function destroyPublisher($id)
    {
        $publisher = NhaXuatBan::findOrFail($id);

        if (Sach::where('MaNXB', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa nhà xuất bản này vì đang có sách liên kết.',
            ], 400);
        }

        $publisher->delete();

        return response()->json(['success' => true, 'message' => 'Đã xóa NXB!']);
    }

    // ================= LOẠI SÁCH =================
    public function getBookTypes()
    {
        $types = LoaiSach::withCount('sachs')->get();

        return response()->json(['success' => true, 'data' => $types]);
    }

    public function storeBookType(Request $request)
    {
        $request->validate(['TenLoaiSach' => 'required|string|max:100']);
        $type = LoaiSach::create($request->all());

        return response()->json(['success' => true, 'message' => 'Thêm loại sách thành công!', 'data' => $type], 201);
    }

    public function updateBookType(Request $request, $id)
    {
        $type = LoaiSach::findOrFail($id);
        $type->update($request->all());

        return response()->json(['success' => true, 'message' => 'Cập nhật loại sách thành công!', 'data' => $type]);
    }

    public function destroyBookType($id)
    {
        $bookType = LoaiSach::findOrFail($id);

        if (Sach::where('MaLoaiSach', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa loại sách này vì đang có sách liên kết.',
            ], 400);
        }

        $bookType->delete();

        return response()->json(['success' => true, 'message' => 'Đã xóa loại sách!']);
    }
}
