<?php

namespace Database\Seeders;

use App\Models\BinhLuan;
use App\Models\ChiTietDonHang;
use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\LoaiSach;
use App\Models\MaGiamGia;
use App\Models\NhaXuatBan;
use App\Models\Sach;
use App\Models\TacGia;
use App\Models\User;
use App\Models\YeuThich;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ExtraDemoSeeder extends Seeder
{
    /**
     * Nạp thêm dữ liệu ảo phong phú để demo & kiểm thử hệ thống
     */
    public function run(): void
    {
        // 1. THÊM KHÁCH HÀNG MẪU (khachhang3 -> khachhang6)
        $extraCustomers = [
            [
                'Username' => 'khachhang3',
                'HoTen' => 'Lê Minh Hoàng',
                'DiaChi' => 'Số 45 Phố Huế, Hai Bà Trưng, Hà Nội',
                'SDienThoai' => '0903112233',
                'Email' => 'hoang.le@example.com',
            ],
            [
                'Username' => 'khachhang4',
                'HoTen' => 'Phạm Thu Hà',
                'DiaChi' => '78 Lê Lợi, Quận 1, TP.HCM',
                'SDienThoai' => '0938445566',
                'Email' => 'ha.pham@example.com',
            ],
            [
                'Username' => 'khachhang5',
                'HoTen' => 'Đỗ Quang Dũng',
                'DiaChi' => '12 Nguyễn Văn Linh, Hải Châu, Đà Nẵng',
                'SDienThoai' => '0977889900',
                'Email' => 'dung.do@example.com',
            ],
            [
                'Username' => 'khachhang6',
                'HoTen' => 'Vũ Ngọc Mai',
                'DiaChi' => '99 Trần Hưng Đạo, Ninh Kiều, Cần Thơ',
                'SDienThoai' => '0918223344',
                'Email' => 'mai.vu@example.com',
            ],
        ];

        $khachHangs = KhachHang::all()->keyBy('Username');
        foreach ($extraCustomers as $c) {
            if (! User::where('Username', $c['Username'])->exists()) {
                User::create([
                    'Username' => $c['Username'],
                    'PassWord' => Hash::make('123456'),
                    'VaiTro' => 'customer',
                ]);
                $kh = KhachHang::create($c);
                $khachHangs[$c['Username']] = $kh;
            }
        }
        $allKH = KhachHang::all();

        // 2. THÊM DANH MỤC MỚI
        $dmThieuNhi = DanhMuc::firstOrCreate(['TenDanhMuc' => 'Thiếu Nhi'], ['ParentID' => null]);
        $dmTamLy = DanhMuc::firstOrCreate(['TenDanhMuc' => 'Tâm Lý - Khoa Học'], ['ParentID' => null]);
        $dmCNTT = DanhMuc::where('TenDanhMuc', 'Công Nghệ Thông Tin')->first();
        $dmManga = DanhMuc::firstOrCreate(
            ['TenDanhMuc' => 'Truyện Tranh - Manga'],
            ['ParentID' => $dmThieuNhi->MaDanhMuc]
        );
        $dmAI = DanhMuc::firstOrCreate(
            ['TenDanhMuc' => 'AI & Khoa Học Dữ Liệu'],
            ['ParentID' => $dmCNTT ? $dmCNTT->MaDanhMuc : null]
        );

        $dmTieuThuyet = DanhMuc::where('TenDanhMuc', 'Tiểu Thuyết')->first() ?? $dmThieuNhi;
        $dmKyNang = DanhMuc::where('TenDanhMuc', 'Kỹ Năng Sống')->first() ?? $dmTamLy;
        $dmKhoiNghiep = DanhMuc::where('TenDanhMuc', 'Khởi Nghiệp - Làm Giàu')->first() ?? $dmTamLy;
        $dmLapTrinh = DanhMuc::where('TenDanhMuc', 'Lập Trình Phần Mềm')->first() ?? $dmAI;

        // 3. THÊM TÁC GIẢ MỚI
        $tgToHoai = TacGia::firstOrCreate(['TenTG' => 'Tô Hoài'], ['NamSinh' => 1920, 'NamMat' => 2014, 'QueQuan' => 'Hà Nội']);
        $tgMurakami = TacGia::firstOrCreate(['TenTG' => 'Haruki Murakami'], ['NamSinh' => 1949, 'QueQuan' => 'Nhật Bản']);
        $tgHarari = TacGia::firstOrCreate(['TenTG' => 'Yuval Noah Harari'], ['NamSinh' => 1976, 'QueQuan' => 'Israel']);
        $tgJamesClear = TacGia::firstOrCreate(['TenTG' => 'James Clear'], ['NamSinh' => 1986, 'QueQuan' => 'Hoa Kỳ']);
        $tgFowler = TacGia::firstOrCreate(['TenTG' => 'Martin Fowler'], ['NamSinh' => 1963, 'QueQuan' => 'Anh']);

        // 4. THÊM NHÀ XUẤT BẢN MỚI
        $nxbNhaNam = NhaXuatBan::firstOrCreate(['TenNXB' => 'NXB Nhã Nam'], ['NamThanhLap' => 2005, 'DiaChi' => '59 Đỗ Quang, Cầu Giấy, Hà Nội']);
        $nxbTheGioi = NhaXuatBan::firstOrCreate(['TenNXB' => 'NXB Thế Giới'], ['NamThanhLap' => 1957, 'DiaChi' => '46 Trần Hưng Đạo, Hà Nội']);
        $nxbPhuNu = NhaXuatBan::firstOrCreate(['TenNXB' => 'NXB Phụ Nữ Việt Nam'], ['NamThanhLap' => 1957, 'DiaChi' => '39 Hàng Chuối, Hà Nội']);

        $nxbKimDong = NhaXuatBan::where('TenNXB', 'NXB Kim Đồng')->first() ?? $nxbNhaNam;
        $nxbTre = NhaXuatBan::where('TenNXB', 'NXB Trẻ')->first() ?? $nxbNhaNam;

        // 5. LOẠI SÁCH
        $loaiBiaMem = LoaiSach::where('TenLoaiSach', 'Sách Bìa Mềm')->first() ?? LoaiSach::first();
        $loaiBiaCung = LoaiSach::where('TenLoaiSach', 'Sách Bìa Cứng Cao Cấp')->first() ?? $loaiBiaMem;
        $loaiTaiBan = LoaiSach::where('TenLoaiSach', 'Tái Bản Bổ Sung')->first() ?? $loaiBiaMem;

        // 6. THÊM 12 CUỐN SÁCH MỚI
        $newBooksData = [
            [
                'TenSach' => 'Dế Mèn Phiêu Lưu Ký (Ấn Bản Kỷ Niệm)',
                'AnhBia' => 'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=500&q=80',
                'GiaBan' => 120000,
                'SoLuongTon' => 60,
                'PhanTramGiamGia' => 15,
                'NamXuatBan' => 2023,
                'LanTaiBan' => 10,
                'MoTa' => 'Tác phẩm văn học thiếu nhi kinh điển của nhà văn Tô Hoài với tranh minh họa màu sống động.',
                'MaTG' => $tgToHoai->MaTG,
                'MaNXB' => $nxbKimDong->MaNXB,
                'MaLoaiSach' => $loaiBiaCung->MaLoaiSach,
                'MaDanhMuc' => $dmThieuNhi->MaDanhMuc,
            ],
            [
                'TenSach' => 'Rừng Na Uy (Norwegian Wood)',
                'AnhBia' => 'https://images.unsplash.com/photo-1476275466078-4007374efbbe?w=500&q=80',
                'GiaBan' => 145000,
                'SoLuongTon' => 35,
                'PhanTramGiamGia' => 20,
                'NamXuatBan' => 2022,
                'LanTaiBan' => 14,
                'MoTa' => 'Tiểu thuyết nổi tiếng nhất của Haruki Murakami về tuổi trẻ, tình yêu và những mất mát.',
                'MaTG' => $tgMurakami->MaTG,
                'MaNXB' => $nxbNhaNam->MaNXB,
                'MaLoaiSach' => $loaiBiaMem->MaLoaiSach,
                'MaDanhMuc' => $dmTieuThuyet->MaDanhMuc,
            ],
            [
                'TenSach' => 'Kafka Bên Bờ Biển',
                'AnhBia' => 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?w=500&q=80',
                'GiaBan' => 168000,
                'SoLuongTon' => 24,
                'PhanTramGiamGia' => 10,
                'NamXuatBan' => 2023,
                'LanTaiBan' => 7,
                'MoTa' => 'Hành trình kỳ ảo đan xen giữa hiện thực và siêu thực của cậu bé Kafka Tamura 15 tuổi.',
                'MaTG' => $tgMurakami->MaTG,
                'MaNXB' => $nxbNhaNam->MaNXB,
                'MaLoaiSach' => $loaiBiaMem->MaLoaiSach,
                'MaDanhMuc' => $dmTieuThuyet->MaDanhMuc,
            ],
            [
                'TenSach' => 'Sapiens: Lược Sử Loài Người',
                'AnhBia' => 'https://images.unsplash.com/photo-1457369804613-52c61a468e7d?w=500&q=80',
                'GiaBan' => 229000,
                'SoLuongTon' => 42,
                'PhanTramGiamGia' => 25,
                'NamXuatBan' => 2024,
                'LanTaiBan' => 18,
                'MoTa' => 'Bức tranh toàn cảnh về lịch sử tiến hóa của loài người từ thời kỳ đồ đá đến kỷ nguyên công nghệ.',
                'MaTG' => $tgHarari->MaTG,
                'MaNXB' => $nxbTheGioi->MaNXB,
                'MaLoaiSach' => $loaiTaiBan->MaLoaiSach,
                'MaDanhMuc' => $dmTamLy->MaDanhMuc,
            ],
            [
                'TenSach' => 'Homo Deus: Lược Sử Tương Lai',
                'AnhBia' => 'https://images.unsplash.com/photo-1513475382585-d06e58bcb0e0?w=500&q=80',
                'GiaBan' => 245000,
                'SoLuongTon' => 6, // Sắp hết hàng (< 10)
                'PhanTramGiamGia' => 15,
                'NamXuatBan' => 2023,
                'LanTaiBan' => 9,
                'MoTa' => 'Dự báo tương lai nhân loại trước làn sóng trí tuệ nhân tạo và công nghệ sinh học.',
                'MaTG' => $tgHarari->MaTG,
                'MaNXB' => $nxbTheGioi->MaNXB,
                'MaLoaiSach' => $loaiBiaCung->MaLoaiSach,
                'MaDanhMuc' => $dmTamLy->MaDanhMuc,
            ],
            [
                'TenSach' => 'Thói Quen Nguyên Tử (Atomic Habits)',
                'AnhBia' => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=500&q=80',
                'GiaBan' => 189000,
                'SoLuongTon' => 85,
                'PhanTramGiamGia' => 30,
                'NamXuatBan' => 2024,
                'LanTaiBan' => 15,
                'MoTa' => 'Phương pháp xây dựng thói quen tốt và loại bỏ thói quen xấu chỉ bằng những thay đổi 1% mỗi ngày.',
                'MaTG' => $tgJamesClear->MaTG,
                'MaNXB' => $nxbTheGioi->MaNXB,
                'MaLoaiSach' => $loaiBiaMem->MaLoaiSach,
                'MaDanhMuc' => $dmKyNang->MaDanhMuc,
            ],
            [
                'TenSach' => 'Refactoring: Cải Tiến Thiết Kế Mã Nguồn',
                'AnhBia' => 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=500&q=80',
                'GiaBan' => 360000,
                'SoLuongTon' => 18,
                'PhanTramGiamGia' => 10,
                'NamXuatBan' => 2022,
                'LanTaiBan' => 2,
                'MoTa' => 'Tài liệu kinh điển giúp lập trình viên tái cấu trúc mã nguồn sạch, tối ưu hiệu năng và dễ bảo trì.',
                'MaTG' => $tgFowler->MaTG,
                'MaNXB' => $nxbTre->MaNXB,
                'MaLoaiSach' => $loaiBiaCung->MaLoaiSach,
                'MaDanhMuc' => $dmLapTrinh->MaDanhMuc,
            ],
            [
                'TenSach' => 'Nhập Môn Machine Learning & Python Thực Chiến',
                'AnhBia' => 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?w=500&q=80',
                'GiaBan' => 275000,
                'SoLuongTon' => 3, // Sắp hết hàng (< 10)
                'PhanTramGiamGia' => 20,
                'NamXuatBan' => 2024,
                'LanTaiBan' => 1,
                'MoTa' => 'Hướng dẫn từng bước xây dựng mô hình học máy, xử lý dữ liệu và triển khai thực tế với Python.',
                'MaTG' => $tgFowler->MaTG,
                'MaNXB' => $nxbTre->MaNXB,
                'MaLoaiSach' => $loaiBiaMem->MaLoaiSach,
                'MaDanhMuc' => $dmAI->MaDanhMuc,
            ],
            [
                'TenSach' => 'Tư Duy Nhanh Và Chậm (Thinking, Fast and Slow)',
                'AnhBia' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=500&q=80',
                'GiaBan' => 235000,
                'SoLuongTon' => 40,
                'PhanTramGiamGia' => 35,
                'NamXuatBan' => 2023,
                'LanTaiBan' => 11,
                'MoTa' => 'Khám phá hai hệ thống tư duy chi phối mọi quyết định trong cuộc sống và kinh doanh.',
                'MaTG' => $tgHarari->MaTG,
                'MaNXB' => $nxbTheGioi->MaNXB,
                'MaLoaiSach' => $loaiTaiBan->MaLoaiSach,
                'MaDanhMuc' => $dmKhoiNghiep->MaDanhMuc,
            ],
            [
                'TenSach' => 'Doraemon Tập 1 - Tuyển Tập Truyện Ngắn',
                'AnhBia' => 'https://images.unsplash.com/photo-1618519764620-7403abdbdfe9?w=500&q=80',
                'GiaBan' => 25000,
                'SoLuongTon' => 120,
                'PhanTramGiamGia' => 0,
                'NamXuatBan' => 2024,
                'LanTaiBan' => 30,
                'MoTa' => 'Chú mèo máy đến từ tương lai cùng nhóm bạn Nobita với những bảo bối thần kỳ đầy tiếng cười.',
                'MaTG' => $tgToHoai->MaTG,
                'MaNXB' => $nxbKimDong->MaNXB,
                'MaLoaiSach' => $loaiBiaMem->MaLoaiSach,
                'MaDanhMuc' => $dmManga->MaDanhMuc,
            ],
            [
                'TenSach' => 'Nghệ Thuật Sống Tối Giản Của Người Nhật',
                'AnhBia' => 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=500&q=80',
                'GiaBan' => 98000,
                'SoLuongTon' => 28,
                'PhanTramGiamGia' => 15,
                'NamXuatBan' => 2023,
                'LanTaiBan' => 6,
                'MoTa' => 'Sống nhẹ nhàng hơn, tập trung vào những giá trị cốt lõi và tìm thấy hạnh phúc từ sự giản đơn.',
                'MaTG' => $tgMurakami->MaTG,
                'MaNXB' => $nxbPhuNu->MaNXB,
                'MaLoaiSach' => $loaiBiaMem->MaLoaiSach,
                'MaDanhMuc' => $dmKyNang->MaDanhMuc,
            ],
            [
                'TenSach' => 'Khởi Nghiệp Tinh Gọn (The Lean Startup)',
                'AnhBia' => 'https://images.unsplash.com/photo-1553729459-efe14ef6055d?w=500&q=80',
                'GiaBan' => 155000,
                'SoLuongTon' => 0, // Hết hàng để test badge "Tạm hết hàng"
                'PhanTramGiamGia' => 10,
                'NamXuatBan' => 2022,
                'LanTaiBan' => 8,
                'MoTa' => 'Phương pháp xây dựng doanh nghiệp khởi nghiệp hiệu quả, thử nghiệm nhanh và giảm thiểu rủi ro.',
                'MaTG' => $tgJamesClear->MaTG,
                'MaNXB' => $nxbTre->MaNXB,
                'MaLoaiSach' => $loaiBiaMem->MaLoaiSach,
                'MaDanhMuc' => $dmKhoiNghiep->MaDanhMuc,
            ],
        ];

        $addedBooks = [];
        foreach ($newBooksData as $bData) {
            $existing = Sach::where('TenSach', $bData['TenSach'])->first();
            if (! $existing) {
                $book = new Sach($bData);
                $book->tinhGiaSale();
                $book->save();
                $addedBooks[] = $book;
            } else {
                $addedBooks[] = $existing;
            }
        }

        $allBooks = Sach::all();

        // 7. THÊM ĐƠN HÀNG TRONG 7 NGÀY GẦN NHẤT (Làm đẹp biểu đồ Chart.js & test quản lý đơn)
        $orderTemplates = [
            ['daysAgo' => 6, 'status' => 'Đã giao', 'bookIdx' => [0, 1], 'qty' => [2, 1], 'note' => 'Giao giờ hành chính'],
            ['daysAgo' => 5, 'status' => 'Đã giao', 'bookIdx' => [3, 5], 'qty' => [1, 2], 'note' => 'Bọc kỹ chống sốc giúp mình'],
            ['daysAgo' => 4, 'status' => 'Đã giao', 'bookIdx' => [2, 4], 'qty' => [2, 1], 'note' => null],
            ['daysAgo' => 3, 'status' => 'Đã giao', 'bookIdx' => [6, 7], 'qty' => [1, 1], 'note' => 'Gọi trước khi giao 15 phút'],
            ['daysAgo' => 2, 'status' => 'Đã giao', 'bookIdx' => [8, 9], 'qty' => [1, 3], 'note' => null],
            ['daysAgo' => 1, 'status' => 'Đã giao', 'bookIdx' => [5, 10], 'qty' => [2, 1], 'note' => 'Giao cuối tuần'],
            ['daysAgo' => 1, 'status' => 'Đang giao', 'bookIdx' => [1, 3], 'qty' => [1, 1], 'note' => 'Shipper đang trên đường'],
            ['daysAgo' => 0, 'status' => 'Đang xử lý', 'bookIdx' => [4, 8], 'qty' => [1, 2], 'note' => 'Đơn đặt gấp'],
            ['daysAgo' => 0, 'status' => 'ChoDuyet', 'bookIdx' => [0, 6], 'qty' => [3, 1], 'note' => 'Kiểm tra sách trước khi thanh toán'],
            ['daysAgo' => 3, 'status' => 'Đã hủy', 'bookIdx' => [2], 'qty' => [1], 'note' => 'Khách đổi địa chỉ nhận hàng'],
        ];

        // Chỉ thêm nếu hiện có ít hơn 6 đơn hàng để tránh lặp khi chạy lại
        if (DonHang::count() < 6 && $allBooks->count() >= 11 && $allKH->count() > 0) {
            foreach ($orderTemplates as $idx => $tpl) {
                $kh = $allKH[$idx % $allKH->count()];
                $tongHang = 0;
                $items = [];

                foreach ($tpl['bookIdx'] as $k => $bIndex) {
                    $book = $allBooks[$bIndex % $allBooks->count()];
                    $qty = $tpl['qty'][$k];
                    $donGia = $book->gia_hien_hanh;
                    $tongHang += $donGia * $qty;
                    $items[] = [
                        'MaSach' => $book->MaSach,
                        'SoLuong' => $qty,
                        'DonGia' => $donGia,
                    ];
                }

                $phiShip = DonHang::tinhPhiVanChuyen($tongHang);
                $isDelivered = $tpl['status'] === 'Đã giao';

                $dh = DonHang::create([
                    'MaKH' => $kh->MaKH,
                    'NgayDat' => Carbon::now()->subDays($tpl['daysAgo'])->setHour(rand(8, 20))->setMinute(rand(0, 59)),
                    'TongTien' => $tongHang + $phiShip,
                    'PhiVanChuyen' => $phiShip,
                    'PhuongThucThanhToan' => 'COD',
                    'TrangThaiThanhToan' => $isDelivered ? DonHang::TT_PAID : DonHang::TT_PENDING,
                    'paid_at' => $isDelivered ? Carbon::now()->subDays($tpl['daysAgo']) : null,
                    'DiaChiGiaoHang' => $kh->DiaChi ?: 'Số 1 Đại Cồ Việt, Hai Bà Trưng, Hà Nội',
                    'GhiChuGiaoHang' => $tpl['note'],
                    'TrangThai' => $tpl['status'],
                ]);

                foreach ($items as $it) {
                    ChiTietDonHang::create([
                        'MaDH' => $dh->MaDH,
                        'MaSach' => $it['MaSach'],
                        'SoLuong' => $it['SoLuong'],
                        'DonGia' => $it['DonGia'],
                    ]);
                }
            }
        }

        // 8. THÊM BÌNH LUẬN MẪU PHONG PHÚ (KÈM SỐ SAO)
        if (BinhLuan::count() < 6 && $allBooks->count() >= 8 && $allKH->count() > 0) {
            $sampleComments = [
                ['bookIdx' => 7, 'stars' => 5, 'status' => 'approved', 'daysAgo' => 5, 'text' => 'Sách Dế Mèn bản mới in giấy rất dày và đẹp, màu sắc minh họa tuyệt vời!'],
                ['bookIdx' => 8, 'stars' => 5, 'status' => 'approved', 'daysAgo' => 4, 'text' => 'Bản dịch Rừng Na Uy của Nhã Nam rất mượt mà, đọc cuốn hút từ đầu đến cuối.'],
                ['bookIdx' => 10, 'stars' => 5, 'status' => 'approved', 'daysAgo' => 3, 'text' => 'Sapiens mở mang rất nhiều kiến thức về lịch sử loài người. Rất đáng mua!'],
                ['bookIdx' => 12, 'stars' => 5, 'status' => 'approved', 'daysAgo' => 2, 'text' => 'Atomic Habits thực sự giúp mình thay đổi thói quen đọc sách mỗi ngày.'],
                ['bookIdx' => 13, 'stars' => 4, 'status' => 'approved', 'daysAgo' => 1, 'text' => 'Sách chuyên ngành chất lượng, ví dụ code rõ ràng dễ hiểu.'],
                ['bookIdx' => 14, 'stars' => 5, 'status' => 'pending', 'daysAgo' => 0, 'text' => 'Mình mới nhận sách hôm nay, đóng gói cẩn thận, chưa đọc nhưng bìa rất xịn.'],
                ['bookIdx' => 15, 'stars' => 4, 'status' => 'pending', 'daysAgo' => 0, 'text' => 'Giao hàng hơi chậm 1 ngày nhưng nội dung sách cực kỳ giá trị.'],
                ['bookIdx' => 9, 'stars' => 5, 'status' => 'pending', 'daysAgo' => 0, 'text' => 'Truyện hay, phù hợp cho cả trẻ em và người lớn đọc giải trí.'],
                ['bookIdx' => 11, 'stars' => 1, 'status' => 'rejected', 'daysAgo' => 2, 'text' => 'Bình luận spam quảng cáo không liên quan đến nội dung sách...'],
            ];

            foreach ($sampleComments as $idx => $c) {
                $kh = $allKH[$idx % $allKH->count()];
                $book = $allBooks[$c['bookIdx'] % $allBooks->count()];
                BinhLuan::create([
                    'MaKH' => $kh->MaKH,
                    'MaSach' => $book->MaSach,
                    'SoSao' => $c['stars'],
                    'NoiDung' => $c['text'],
                    'NgayBinhLuan' => Carbon::now()->subDays($c['daysAgo']),
                    'TrangThai' => $c['status'],
                ]);
            }
        }

        // 9. ĐẢM BẢO MÃ GIẢM GIÁ (VOUCHER) & WISHLIST LUÔN SẴN SÀNG KHI CHẠY SEEDER BỔ SUNG
        MaGiamGia::updateOrCreate(
            ['Code' => 'BOOK2026'],
            [
                'MoTa' => 'Tuần Lễ Tri Thức - Giảm 30.000đ cho đơn từ 299.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 30000,
                'GiamToiDa' => null,
                'DonToiThieu' => 299000,
                'SoLuong' => 200,
                'DaSuDung' => 5,
                'NgayBatDau' => Carbon::now()->subMonth(),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ]
        );

        MaGiamGia::updateOrCreate(
            ['Code' => 'WELCOME10'],
            [
                'MoTa' => 'Ưu đãi bạn đọc mới - Giảm 10% (tối đa 50.000đ) đơn từ 150.000đ',
                'LoaiGiam' => 'percent',
                'GiaTriGiam' => 10,
                'GiamToiDa' => 50000,
                'DonToiThieu' => 150000,
                'SoLuong' => 500,
                'DaSuDung' => 12,
                'NgayBatDau' => Carbon::now()->subMonth(),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ]
        );

        MaGiamGia::updateOrCreate(
            ['Code' => 'VIP50K'],
            [
                'MoTa' => 'Tri ân độc giả VIP - Giảm ngay 50.000đ cho đơn từ 500.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 50000,
                'GiamToiDa' => null,
                'DonToiThieu' => 500000,
                'SoLuong' => 100,
                'DaSuDung' => 2,
                'NgayBatDau' => Carbon::now()->subMonth(),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ]
        );

        MaGiamGia::updateOrCreate(
            ['Code' => 'SVIT20'],
            [
                'MoTa' => 'Đồng hành sinh viên - Giảm 20.000đ cho đơn từ 120.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 20000,
                'GiamToiDa' => null,
                'DonToiThieu' => 120000,
                'SoLuong' => 300,
                'DaSuDung' => 8,
                'NgayBatDau' => Carbon::now()->subMonth(),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ]
        );

        if ($allKH->isNotEmpty() && $allBooks->count() >= 3) {
            $firstKh = $allKH->first();
            YeuThich::firstOrCreate(['MaKH' => $firstKh->MaKH, 'MaSach' => $allBooks[0]->MaSach]);
            YeuThich::firstOrCreate(['MaKH' => $firstKh->MaKH, 'MaSach' => $allBooks[2]->MaSach]);
        }
    }
}
