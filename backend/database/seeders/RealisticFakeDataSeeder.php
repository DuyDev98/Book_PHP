<?php

namespace Database\Seeders;

use App\Models\BinhLuan;
use App\Models\ChiTietDonHang;
use App\Models\ChiTietGioHang;
use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\GioHang;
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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class RealisticFakeDataSeeder extends Seeder
{
    /**
     * Bảng màu bìa sách theo phong cách xuất bản Nhã Nam / Penguin Classics / Bloomsbury
     */
    private array $palettes = [
        ['bg' => '#1b4332', 'band' => '#d8f3dc', 'ink' => '#f8f5ee', 'accent' => '#d4a373'],
        ['bg' => '#f4efe6', 'band' => '#1b4332', 'ink' => '#1c1917', 'accent' => '#b83227'],
        ['bg' => '#2b2d42', 'band' => '#edf2f4', 'ink' => '#f8f5ee', 'accent' => '#e07a5f'],
        ['bg' => '#6b2737', 'band' => '#f4efe6', 'ink' => '#fdf8f3', 'accent' => '#e6b89c'],
        ['bg' => '#3d405b', 'band' => '#f2cc8f', 'ink' => '#f8f5ee', 'accent' => '#e07a5f'],
        ['bg' => '#ede6d6', 'band' => '#8c3b2b', 'ink' => '#292524', 'accent' => '#8c3b2b'],
        ['bg' => '#283618', 'band' => '#fefae0', 'ink' => '#fefae0', 'accent' => '#dda15e'],
        ['bg' => '#4a3f35', 'band' => '#e9dcc9', 'ink' => '#f8f5ee', 'accent' => '#d4a373'],
        ['bg' => '#f0ebe3', 'band' => '#264653', 'ink' => '#1c1917', 'accent' => '#2a9d8f'],
        ['bg' => '#1d3557', 'band' => '#f1faee', 'ink' => '#f8f5ee', 'accent' => '#e63946'],
        ['bg' => '#3c2a21', 'band' => '#e5e5cb', 'ink' => '#fdfaf6', 'accent' => '#d5cea3'],
        ['bg' => '#0f4c5c', 'band' => '#fb8b24', 'ink' => '#f8f9fa', 'accent' => '#ffba08'],
    ];

    public function run(): void
    {
        // ================= 1. HỆ THỐNG DANH MỤC ĐA CẤP CHUẨN NHÀ SÁCH =================
        $categoryTree = [
            'Văn Học' => ['Tiểu Thuyết', 'Truyện Ngắn - Tản Văn', 'Trinh Thám - Kinh Dị', 'Văn Học Kinh Điển'],
            'Kinh Tế & Quản Trị' => ['Khởi Nghiệp - Làm Giàu', 'Quản Trị - Lãnh Đạo', 'Tài Chính - Đầu Tư', 'Marketing - Bán Hàng'],
            'Công Nghệ Thông Tin' => ['Lập Trình Phần Mềm', 'AI & Khoa Học Dữ Liệu', 'Kiến Trúc Hệ Thống & DevOps'],
            'Kỹ Năng Sống' => ['Phát Triển Bản Thân', 'Giao Tiếp - Thuyết Trình'],
            'Tâm Lý - Khoa Học' => ['Tâm Lý Học Ứng Dụng', 'Khoa Học Vũ Trụ & Tự Nhiên'],
            'Thiếu Nhi' => ['Truyện Tranh - Manga', 'Văn Học Thiếu Nhi'],
            'Lịch Sử - Văn Hóa' => ['Lịch Sử Việt Nam', 'Văn Hóa - Du Ký'],
            'Ngoại Ngữ & Học Thuật' => ['Luyện Thi IELTS - Tiếng Anh'],
        ];

        $cats = [];
        foreach ($categoryTree as $parentName => $children) {
            $parent = DanhMuc::firstOrCreate(['TenDanhMuc' => $parentName], ['ParentID' => null]);
            $cats[$parentName] = $parent;
            foreach ($children as $childName) {
                $cats[$childName] = DanhMuc::firstOrCreate(
                    ['TenDanhMuc' => $childName],
                    ['ParentID' => $parent->MaDanhMuc]
                );
            }
        }

        // ================= 2. TÁC GIẢ VIỆT NAM & QUỐC TẾ =================
        $authorsData = [
            ['TenTG' => 'Nguyễn Nhật Ánh', 'NamSinh' => 1955, 'QueQuan' => 'Quảng Nam', 'NamMat' => null],
            ['TenTG' => 'Tô Hoài', 'NamSinh' => 1920, 'QueQuan' => 'Hà Nội', 'NamMat' => 2014],
            ['TenTG' => 'Nam Cao', 'NamSinh' => 1917, 'QueQuan' => 'Hà Nam', 'NamMat' => 1951],
            ['TenTG' => 'Vũ Trọng Phụng', 'NamSinh' => 1912, 'QueQuan' => 'Hưng Yên', 'NamMat' => 1939],
            ['TenTG' => 'Nguyễn Ngọc Tư', 'NamSinh' => 1976, 'QueQuan' => 'Cà Mau', 'NamMat' => null],
            ['TenTG' => 'Bảo Ninh', 'NamSinh' => 1952, 'QueQuan' => 'Nghệ An', 'NamMat' => null],
            ['TenTG' => 'Đặng Hoàng Giang', 'NamSinh' => 1966, 'QueQuan' => 'Hà Nội', 'NamMat' => null],
            ['TenTG' => 'Giản Tư Trung', 'NamSinh' => 1965, 'QueQuan' => 'TP.HCM', 'NamMat' => null],
            ['TenTG' => 'Phan Văn Trường', 'NamSinh' => 1946, 'QueQuan' => 'Hà Nội', 'NamMat' => null],
            ['TenTG' => 'Rosie Nguyễn', 'NamSinh' => 1987, 'QueQuan' => 'TP.HCM', 'NamMat' => null],
            ['TenTG' => 'Trần Trọng Kim', 'NamSinh' => 1883, 'QueQuan' => 'Hà Tĩnh', 'NamMat' => 1953],
            ['TenTG' => 'Sơn Tùng', 'NamSinh' => 1928, 'QueQuan' => 'Nghệ An', 'NamMat' => 2021],
            ['TenTG' => 'Haruki Murakami', 'NamSinh' => 1949, 'QueQuan' => 'Nhật Bản', 'NamMat' => null],
            ['TenTG' => 'Higashino Keigo', 'NamSinh' => 1958, 'QueQuan' => 'Nhật Bản', 'NamMat' => null],
            ['TenTG' => 'José Mauro de Vasconcelos', 'NamSinh' => 1920, 'QueQuan' => 'Brazil', 'NamMat' => 1984],
            ['TenTG' => 'Antoine de Saint-Exupéry', 'NamSinh' => 1900, 'QueQuan' => 'Pháp', 'NamMat' => 1944],
            ['TenTG' => 'George Orwell', 'NamSinh' => 1903, 'QueQuan' => 'Anh', 'NamMat' => 1950],
            ['TenTG' => 'Gabriel García Márquez', 'NamSinh' => 1927, 'QueQuan' => 'Colombia', 'NamMat' => 2014],
            ['TenTG' => 'Morgan Housel', 'NamSinh' => 1984, 'QueQuan' => 'Hoa Kỳ', 'NamMat' => null],
            ['TenTG' => 'Daniel Kahneman', 'NamSinh' => 1934, 'QueQuan' => 'Israel', 'NamMat' => 2024],
            ['TenTG' => 'Jim Collins', 'NamSinh' => 1958, 'QueQuan' => 'Hoa Kỳ', 'NamMat' => null],
            ['TenTG' => 'Benjamin Graham', 'NamSinh' => 1894, 'QueQuan' => 'Hoa Kỳ', 'NamMat' => 1976],
            ['TenTG' => 'Philip Kotler', 'NamSinh' => 1931, 'QueQuan' => 'Hoa Kỳ', 'NamMat' => null],
            ['TenTG' => 'Stephen Hawking', 'NamSinh' => 1942, 'QueQuan' => 'Anh', 'NamMat' => 2018],
            ['TenTG' => 'Alex Xu', 'NamSinh' => 1985, 'QueQuan' => 'Hoa Kỳ', 'NamMat' => null],
            ['TenTG' => 'Martin Kleppmann', 'NamSinh' => 1983, 'QueQuan' => 'Anh', 'NamMat' => null],
            ['TenTG' => 'Eric Evans', 'NamSinh' => 1962, 'QueQuan' => 'Hoa Kỳ', 'NamMat' => null],
            ['TenTG' => 'Gosho Aoyama', 'NamSinh' => 1963, 'QueQuan' => 'Nhật Bản', 'NamMat' => null],
            ['TenTG' => 'Eiichiro Oda', 'NamSinh' => 1975, 'QueQuan' => 'Nhật Bản', 'NamMat' => null],
            ['TenTG' => 'Kishimi Ichiro', 'NamSinh' => 1956, 'QueQuan' => 'Nhật Bản', 'NamMat' => null],
        ];

        $authors = [];
        foreach ($authorsData as $a) {
            $authors[$a['TenTG']] = TacGia::firstOrCreate(
                ['TenTG' => $a['TenTG']],
                ['NamSinh' => $a['NamSinh'], 'QueQuan' => $a['QueQuan'], 'NamMat' => $a['NamMat']]
            );
        }

        // ================= 3. NHÀ XUẤT BẢN & LOẠI SÁCH =================
        $publishersData = [
            ['TenNXB' => 'NXB Trẻ', 'NamThanhLap' => 1981, 'DiaChi' => '161B Lý Chính Thắng, Q.3, TP.HCM'],
            ['TenNXB' => 'NXB Kim Đồng', 'NamThanhLap' => 1957, 'DiaChi' => '55 Quang Trung, Hai Bà Trưng, Hà Nội'],
            ['TenNXB' => 'NXB Nhã Nam', 'NamThanhLap' => 2005, 'DiaChi' => '59 Đỗ Quang, Cầu Giấy, Hà Nội'],
            ['TenNXB' => 'NXB Thế Giới', 'NamThanhLap' => 1957, 'DiaChi' => '46 Trần Hưng Đạo, Hoàn Kiếm, Hà Nội'],
            ['TenNXB' => 'NXB Tổng Hợp TP.HCM', 'NamThanhLap' => 1977, 'DiaChi' => '62 Nguyễn Thị Minh Khai, Q.1, TP.HCM'],
            ['TenNXB' => 'NXB Lao Động', 'NamThanhLap' => 1945, 'DiaChi' => '175 Giảng Võ, Đống Đa, Hà Nội'],
            ['TenNXB' => 'NXB Phụ Nữ Việt Nam', 'NamThanhLap' => 1957, 'DiaChi' => '39 Hàng Chuối, Hai Bà Trưng, Hà Nội'],
            ['TenNXB' => 'NXB Hội Nhà Văn', 'NamThanhLap' => 1957, 'DiaChi' => '65 Nguyễn Du, Hai Bà Trưng, Hà Nội'],
            ['TenNXB' => 'NXB Dân Trí', 'NamThanhLap' => 2010, 'DiaChi' => 'Số 9 Ngõ 26 Hoàng Cầu, Đống Đa, Hà Nội'],
            ['TenNXB' => 'NXB Thông Tin & Truyền Thông', 'NamThanhLap' => 1997, 'DiaChi' => 'Số 9 Ngõ 90 Ngụy Như Kon Tum, Thanh Xuân, Hà Nội'],
            ['TenNXB' => 'NXB Văn Học', 'NamThanhLap' => 1948, 'DiaChi' => '18 Nguyễn Trường Tộ, Ba Đình, Hà Nội'],
        ];

        $pubs = [];
        foreach ($publishersData as $p) {
            $pubs[$p['TenNXB']] = NhaXuatBan::firstOrCreate(
                ['TenNXB' => $p['TenNXB']],
                ['NamThanhLap' => $p['NamThanhLap'], 'DiaChi' => $p['DiaChi']]
            );
        }

        $bookTypes = [];
        foreach (['Sách Bìa Mềm', 'Sách Bìa Cứng Cao Cấp', 'Tái Bản Bổ Sung', 'Ấn Bản Giới Hạn (Boxset)', 'Sách Song Ngữ'] as $tName) {
            $bookTypes[$tName] = LoaiSach::firstOrCreate(['TenLoaiSach' => $tName]);
        }

        // ================= 4. BỔ SUNG ~46 ĐẦU SÁCH NỔI TIẾNG SÁT THỊ TRƯỜNG VIỆT NAM =================
        $realisticBooks = [
            // Văn học Việt Nam
            ['Tôi Thấy Hoa Vàng Trên Cỏ Xanh', 125000, 48, 20, 2024, 22, 'Nguyễn Nhật Ánh', 'NXB Trẻ', 'Sách Bìa Mềm', 'Truyện Ngắn - Tản Văn', 'Câu chuyện tuổi thơ miền quê nghèo miền Trung cuối thập niên 80 với tình anh em Thiều - Tường và cô bạn Mận trong trẻo, day dứt.'],
            ['Cô Gái Đến Từ Hôm Qua', 110000, 36, 15, 2023, 18, 'Nguyễn Nhật Ánh', 'NXB Trẻ', 'Sách Bìa Mềm', 'Tiểu Thuyết', 'Ký ức tuổi học trò mộng mơ của anh chàng Thư và cô bạn Tiểu Li năm xưa dưới lớp áo Việt An kiêu kỳ.'],
            ['Cánh Đồng Bất Tận', 95000, 32, 15, 2024, 19, 'Nguyễn Ngọc Tư', 'NXB Trẻ', 'Sách Bìa Mềm', 'Truyện Ngắn - Tản Văn', 'Tập truyện ngắn mang đậm hơi thở sông nước miền Tây Nam Bộ với phận người lênh đênh, khắc khoải mà giàu lòng trắc ẩn.'],
            ['Nỗi Buồn Chiến Tranh', 135000, 25, 10, 2023, 12, 'Bảo Ninh', 'NXB Trẻ', 'Sách Bìa Cứng Cao Cấp', 'Tiểu Thuyết', 'Kiệt tác văn học Việt Nam đương đại viết về ký ức hậu chiến của người lính Kiên và mối tình đầu Phương đầy ám ảnh.'],
            ['Số Đỏ (Ấn Bản Minh Họa)', 115000, 29, 20, 2024, 9, 'Vũ Trọng Phụng', 'NXB Văn Học', 'Sách Bìa Cứng Cao Cấp', 'Văn Học Kinh Điển', 'Tiểu thuyết trào phúng bậc thầy phác họa chân dung Xuân Tóc Đỏ và xã hội thành thị giao thời đầy bi hài.'],
            ['Chí Phèo & Tuyển Tập Truyện Ngắn Nam Cao', 86000, 44, 15, 2023, 15, 'Nam Cao', 'NXB Văn Học', 'Sách Bìa Mềm', 'Văn Học Kinh Điển', 'Tuyển tập những truyện ngắn hiện thực xuất sắc nhất của Nam Cao: Chí Phèo, Lão Hạc, Đời Thừa, Sống Mòn.'],
            ['Búp Sen Xanh', 98000, 55, 10, 2024, 26, 'Sơn Tùng', 'NXB Kim Đồng', 'Tái Bản Bổ Sung', 'Văn Học Thiếu Nhi', 'Tiểu thuyết lịch sử xúc động khắc họa quãng đời niên thiếu và tuổi trẻ tìm đường cứu nước của Chủ tịch Hồ Chí Minh.'],

            // Văn học nước ngoài & Trinh thám
            ['Cây Cam Ngọt Của Tôi', 108000, 92, 25, 2024, 16, 'José Mauro de Vasconcelos', 'NXB Hội Nhà Văn', 'Sách Bìa Mềm', 'Tiểu Thuyết', 'Cuốn sách lay động hàng triệu độc giả về cậu bé Zezé 5 tuổi tinh nghịch nhưng sớm chịu nhiều tổn thương và cây cam nhỏ nơi góc vườn.'],
            ['Phía Sau Nghi Can X', 139000, 41, 20, 2024, 11, 'Higashino Keigo', 'NXB Hội Nhà Văn', 'Sách Bìa Mềm', 'Trinh Thám - Kinh Dị', 'Màn đấu trí nghẹt thở giữa thiên tài toán học Ishigami và nhà vật lý Yukawa xoay quanh một chứng cứ ngoại phạm hoàn hảo.'],
            ['Điều Kỳ Diệu Của Tiệm Tạp Hóa Namiya', 128000, 64, 20, 2024, 17, 'Higashino Keigo', 'NXB Hội Nhà Văn', 'Sách Bìa Mềm', 'Tiểu Thuyết', 'Những lá thư xin lời khuyên xuyên thời gian gửi về tiệm tạp hóa cũ kỹ của ông lão Namiya kết nối những số phận kỳ lạ.'],
            ['Bạch Dạ Hành', 215000, 7, 15, 2023, 8, 'Higashino Keigo', 'NXB Hội Nhà Văn', 'Sách Bìa Cứng Cao Cấp', 'Trinh Thám - Kinh Dị', 'Hành trình 19 năm đằng đẵng bước đi trong bóng đêm của Ryoji và Yukiho sau một vụ án mạng bí ẩn tại Osaka.'],
            ['Hoàng Tử Bé (Song Ngữ Pháp - Việt)', 95000, 50, 15, 2024, 14, 'Antoine de Saint-Exupéry', 'NXB Nhã Nam', 'Sách Song Ngữ', 'Văn Học Kinh Điển', 'Ấn bản song ngữ kèm tranh màu nước nguyên bản của tác giả: "Người ta chỉ nhìn thấy thật rõ bằng trái tim."'],
            ['1984 (Ấn Bản Bìa Cứng)', 148000, 27, 15, 2023, 6, 'George Orwell', 'NXB Hội Nhà Văn', 'Sách Bìa Cứng Cao Cấp', 'Văn Học Kinh Điển', 'Tác phẩm phản địa đàng kinh điển của thế kỷ 20 về quyền lực, sự giám sát và tự do tư tưởng của con người.'],
            ['Trăm Năm Cô Đơn', 195000, 22, 10, 2023, 9, 'Gabriel García Márquez', 'NXB Văn Học', 'Sách Bìa Cứng Cao Cấp', 'Văn Học Kinh Điển', 'Biên niên sử huyền ảo kéo dài bảy thế hệ của dòng họ Buendía tại ngôi làng Macondo huyền thoại.'],
            ['Biên Niên Ký Chim Vặn Dây Cót', 220000, 19, 20, 2024, 5, 'Haruki Murakami', 'NXB Nhã Nam', 'Sách Bìa Mềm', 'Tiểu Thuyết', 'Cuộc tìm kiếm người vợ mất tích đưa Toru Okada bước vào mê cung siêu thực ẩn dưới lòng Tokyo hiện đại.'],

            // Tâm lý & Kỹ năng sống
            ['Tâm Lý Học Về Tiền (The Psychology of Money)', 189000, 76, 25, 2025, 12, 'Morgan Housel', 'NXB Dân Trí', 'Sách Bìa Mềm', 'Tài Chính - Đầu Tư', '19 câu chuyện ngắn sắc sảo chứng minh quản lý tiền bạc không chỉ nằm ở kiến thức tài chính mà nằm ở hành vi và cảm xúc của bạn.'],
            ['Đại Dương Đen: Những Câu Chuyện Từ Thế Giới Trầm Cảm', 168000, 34, 15, 2024, 9, 'Đặng Hoàng Giang', 'NXB Hội Nhà Văn', 'Sách Bìa Mềm', 'Tâm Lý Học Ứng Dụng', 'Công trình ghi chép chân thực, nhân văn giúp người đọc thấu hiểu căn bệnh trầm cảm tại Việt Nam và cách đồng hành cùng người thân.'],
            ['Tìm Mình Trong Thế Giới Hậu Tuổi Thơ', 155000, 28, 15, 2023, 8, 'Đặng Hoàng Giang', 'NXB Hội Nhà Văn', 'Sách Bìa Mềm', 'Tâm Lý Học Ứng Dụng', 'Lắng nghe tâm tư của thế hệ người trẻ Việt Nam trên hành trình trưởng thành, chữa lành tổn thương gia đình và định vị bản sắc.'],
            ['Đúng Việc: Một Góc Nhìn Về Câu Chuyện Khai Minh', 149000, 38, 10, 2024, 14, 'Giản Tư Trung', 'NXB Thế Giới', 'Sách Bìa Mềm', 'Phát Triển Bản Thân', 'Bàn về phẩm giá làm người, làm công dân, làm việc và làm giáo dục trong bối cảnh xã hội hiện đại.'],
            ['Một Đời Quản Trị', 175000, 31, 20, 2024, 16, 'Phan Văn Trường', 'NXB Trẻ', 'Sách Bìa Mềm', 'Quản Trị - Lãnh Đạo', 'Đúc kết kinh nghiệm thương trường quốc tế hơn 40 năm của Giáo sư Phan Văn Trường về văn hóa doanh nghiệp dựa trên sự tin cậy.'],
            ['Tuổi Trẻ Đáng Giá Bao Nhiêu', 90000, 68, 20, 2024, 25, 'Rosie Nguyễn', 'NXB Hội Nhà Văn', 'Sách Bìa Mềm', 'Phát Triển Bản Thân', 'Cuốn sách truyền cảm hứng tự học, đi trải nghiệm và dấn thân dành cho sinh viên và người trẻ Việt Nam.'],
            ['Dám Bị Ghét', 118000, 52, 20, 2024, 13, 'Kishimi Ichiro', 'NXB Thế Giới', 'Sách Bìa Mềm', 'Tâm Lý Học Ứng Dụng', 'Đối thoại triết học dựa trên tâm lý học Adler giúp bạn can đảm sống tự do, không bị trói buộc bởi ánh nhìn phán xét của người khác.'],
            ['Khéo Ăn Nói Sẽ Có Được Thiên Hạ', 135000, 46, 25, 2024, 20, 'Kishimi Ichiro', 'NXB Văn Học', 'Sách Bìa Mềm', 'Giao Tiếp - Thuyết Trình', 'Cẩm nang giao tiếp ứng xử thực tế nơi công sở, đàm phán khách hàng và xây dựng mối quan hệ bền vững.'],

            // Kinh tế - Quản trị - Đầu tư - Marketing
            ['Từ Tốt Đến Vĩ Đại (Good to Great)', 195000, 26, 20, 2023, 11, 'Jim Collins', 'NXB Trẻ', 'Tái Bản Bổ Sung', 'Quản Trị - Lãnh Đạo', 'Nghiên cứu kinh điển chỉ ra các nhân tố cốt lõi giúp một doanh nghiệp bình thường bứt phá trở thành tập đoàn vĩ đại trường tồn.'],
            ['Nhà Đầu Tư Thông Minh (The Intelligent Investor)', 269000, 23, 20, 2024, 9, 'Benjamin Graham', 'NXB Thế Giới', 'Sách Bìa Cứng Cao Cấp', 'Tài Chính - Đầu Tư', 'Kinh thánh về đầu tư giá trị được Warren Buffett ca ngợi là cuốn sách đầu tư hay nhất từng được viết ra.'],
            ['Quản Trị Marketing Hiện Đại (Marketing Management)', 340000, 14, 15, 2024, 5, 'Philip Kotler', 'NXB Lao Động', 'Sách Bìa Cứng Cao Cấp', 'Marketing - Bán Hàng', 'Giáo trình và tài liệu tham chiếu toàn diện về chiến lược thương hiệu, định vị thị trường và marketing số trong kỷ nguyên mới.'],
            ['Tiền Không Mua Được Gì & Nghệ Thuật Chi Tiêu', 142000, 33, 10, 2024, 4, 'Morgan Housel', 'NXB Dân Trí', 'Sách Bìa Mềm', 'Tài Chính - Đầu Tư', 'Khám phá ranh giới giữa tự do tài chính, sự đủ đầy và cách đồng tiền phục vụ hạnh phúc thực sự của gia đình.'],

            // Công nghệ thông tin - AI - System Design
            ['System Design Interview: Thiết Kế Hệ Thống Quy Mô Lớn (Tập 1)', 350000, 39, 15, 2025, 3, 'Alex Xu', 'NXB Thông Tin & Truyền Thông', 'Sách Bìa Cứng Cao Cấp', 'Kiến Trúc Hệ Thống & DevOps', 'Hướng dẫn thiết kế kiến trúc chịu tải hàng triệu người dùng: Rate Limiter, Consistent Hashing, News Feed, Chat System, Notification.'],
            ['System Design Interview Tập 2: Hệ Thống Phân Tán Thực Chiến', 380000, 4, 10, 2025, 2, 'Alex Xu', 'NXB Thông Tin & Truyền Thông', 'Sách Bìa Cứng Cao Cấp', 'Kiến Trúc Hệ Thống & DevOps', 'Đi sâu vào Proximity Service, Distributed Message Queue, Metrics Monitoring, Payment System và Digital Wallet chuẩn ngân hàng.'],
            ['Designing Data-Intensive Applications (Thiết Kế Ứng Dụng Dữ Liệu Lớn)', 420000, 16, 12, 2024, 4, 'Martin Kleppmann', 'NXB Thông Tin & Truyền Thông', 'Sách Bìa Cứng Cao Cấp', 'Kiến Trúc Hệ Thống & DevOps', 'Phân tích chuyên sâu cơ chế Replication, Partitioning, Transactions, Consensus và Stream Processing phía sau các hệ CSDL phân tán.'],
            ['Domain-Driven Design: Thiết Kế Hướng Miền Nghiệp Vụ', 390000, 12, 15, 2023, 2, 'Eric Evans', 'NXB Lao Động', 'Sách Bìa Cứng Cao Cấp', 'Lập Trình Phần Mềm', 'Phương pháp mô hình hóa phần mềm bám sát nghiệp vụ phức tạp thông qua Ubiquitous Language, Bounded Context, Entity và Aggregate.'],
            ['Docker, Kubernetes & CI/CD Thực Chiến Cho Kỹ Sư Backend', 265000, 21, 18, 2025, 1, 'Alex Xu', 'NXB Thông Tin & Truyền Thông', 'Sách Bìa Mềm', 'Kiến Trúc Hệ Thống & DevOps', 'Triển khai container hóa ứng dụng thực tế, viết GitHub Actions pipeline, giám sát Prometheus/Grafana và vận hành cụm K8s an toàn.'],
            ['Deep Learning & Large Language Models Từ Cơ Bản Đến Sản Phẩm', 310000, 29, 20, 2025, 1, 'Martin Kleppmann', 'NXB Thế Giới', 'Sách Bìa Mềm', 'AI & Khoa Học Dữ Liệu', 'Nắm vững kiến trúc Transformer, RAG, Vector Database, Fine-tuning và xây dựng ứng dụng AI thực tế có kiểm soát độ chính xác.'],

            // Khoa học - Lịch sử - Văn hóa
            ['Lược Sử Thời Gian (A Brief History of Time)', 135000, 43, 15, 2024, 18, 'Stephen Hawking', 'NXB Trẻ', 'Tái Bản Bổ Sung', 'Khoa Học Vũ Trụ & Tự Nhiên', 'Hành trình khám phá Big Bang, lỗ đen, bức xạ Hawking và bản chất của không - thời gian bằng ngôn ngữ đại chúng cuốn hút.'],
            ['Vũ Trụ Trong Vỏ Hạt Dẻ (Ấn Bản Màu Cao Cấp)', 240000, 5, 10, 2023, 7, 'Stephen Hawking', 'NXB Trẻ', 'Sách Bìa Cứng Cao Cấp', 'Khoa Học Vũ Trụ & Tự Nhiên', 'Ấn bản in màu trên giấy couche kèm hàng trăm hình minh họa giải thích thuyết tương đối rộng và cơ học lượng tử hiện đại.'],
            ['Việt Nam Sử Lược (Ấn Bản Kỷ Niệm Bìa Cứng)', 210000, 30, 15, 2024, 12, 'Trần Trọng Kim', 'NXB Nhã Nam', 'Sách Bìa Cứng Cao Cấp', 'Lịch Sử Việt Nam', 'Bộ thông sử tiếng Việt hiện đại đầu tiên hệ thống mạch lạc lịch sử dân tộc từ thời Hồng Bàng đến đầu thế kỷ XX.'],
            ['Bước Đường Cùng & Tuyển Tập Phóng Sự Hà Nội Xưa', 112000, 18, 10, 2023, 5, 'Vũ Trọng Phụng', 'NXB Phụ Nữ Việt Nam', 'Sách Bìa Mềm', 'Văn Hóa - Du Ký', 'Những trang phóng sự sắc sảo tái hiện bức tranh đời sống đô thị và làng quê Bắc Bộ nửa đầu thế kỷ XX.'],
            ['Ta Ba Lô Trên Đất Á', 105000, 0, 15, 2022, 10, 'Rosie Nguyễn', 'NXB Phụ Nữ Việt Nam', 'Sách Bìa Mềm', 'Văn Hóa - Du Ký', 'Cẩm nang du lịch bụi Đông Nam Á đầu tiên dành cho người Việt trẻ với những trải nghiệm văn hóa sống động.'],

            // Thiếu nhi - Manga & Ngoại ngữ IELTS
            ['Thám Tử Lừng Danh Conan - Tập 100 (Bản Đặc Biệt)', 35000, 110, 0, 2024, 5, 'Gosho Aoyama', 'NXB Kim Đồng', 'Ấn Bản Giới Hạn (Boxset)', 'Truyện Tranh - Manga', 'Cột mốc tập 100 lịch sử với cuộc chạm trán nghẹt thở giữa FBI, Akai Shuichi và Tổ chức Áo Đen.'],
            ['Thám Tử Lừng Danh Conan - Tập 104', 25000, 140, 0, 2025, 2, 'Gosho Aoyama', 'NXB Kim Đồng', 'Sách Bìa Mềm', 'Truyện Tranh - Manga', 'Bí ẩn vụ án cờ vua quốc tế và ký ức quá khứ của Rum cùng Amanda Hughes dần hé lộ.'],
            ['One Piece - Đảo Hải Tặc Tập 105: Giấc Mơ Của Luffy', 25000, 95, 0, 2025, 3, 'Eiichiro Oda', 'NXB Kim Đồng', 'Sách Bìa Mềm', 'Truyện Tranh - Manga', 'Tứ Hoàng mới chính thức lộ diện sau trận chiến Wano Quốc và băng Mũ Rơm đặt chân tới đảo tương lai Egghead.'],
            ['Boxset Kính Vạn Hoa (Bộ 9 Tập Chọn Lọc)', 495000, 9, 20, 2024, 4, 'Nguyễn Nhật Ánh', 'NXB Kim Đồng', 'Ấn Bản Giới Hạn (Boxset)', 'Văn Học Thiếu Nhi', 'Hộp sách quà tặng gồm 9 tập Kính Vạn Hoa được yêu thích nhất của bộ ba Quý Ròm - Tiểu Long - Nhỏ Hạnh.'],
            ['Cambridge IELTS 18 Academic (Kèm Đáp Án & Giải Thích Chi Tiết)', 185000, 58, 15, 2025, 3, 'Eric Evans', 'NXB Thế Giới', 'Sách Song Ngữ', 'Luyện Thi IELTS - Tiếng Anh', 'Bộ 4 đề thi IELTS Academic sát đề thi thật nhất kèm phân tích từ vựng học thuật và bài mẫu Writing Band 8.0+.'],
            ['Từ Vựng & Ngữ Pháp Tiếng Anh Học Thuật Cho IELTS 7.5+', 165000, 37, 20, 2025, 2, 'Eric Evans', 'NXB Tổng Hợp TP.HCM', 'Sách Song Ngữ', 'Luyện Thi IELTS - Tiếng Anh', 'Hệ thống 30 chủ điểm Collocations, Idioms và cấu trúc câu ăn điểm tiêu chí Lexical Resource & Grammatical Range.'],
        ];

        foreach ($realisticBooks as [$title, $price, $stock, $discountPct, $year, $edition, $authorName, $pubName, $typeName, $catName, $desc]) {
            if (! Sach::where('TenSach', $title)->exists()) {
                $author = $authors[$authorName] ?? TacGia::first();
                $pub = $pubs[$pubName] ?? ($pubs['NXB Thế Giới'] ?? NhaXuatBan::first());
                $type = $bookTypes[$typeName] ?? LoaiSach::first();
                $cat = $cats[$catName] ?? DanhMuc::first();

                $book = new Sach([
                    'TenSach' => $title,
                    'AnhBia' => null,
                    'GiaBan' => $price,
                    'SoLuongTon' => $stock,
                    'PhanTramGiamGia' => $discountPct,
                    'NamXuatBan' => $year,
                    'LanTaiBan' => $edition,
                    'MoTa' => $desc,
                    'MaTG' => $author?->MaTG,
                    'MaNXB' => $pub?->MaNXB,
                    'MaLoaiSach' => $type?->MaLoaiSach,
                    'MaDanhMuc' => $cat?->MaDanhMuc,
                ]);
                $book->tinhGiaSale();
                $book->save();
            }
        }

        // ================= 5. TẠO BÌA SÁCH EDITORIAL SVG CHO SÁCH CHƯA CÓ ẢNH RIÊNG =================
        $frontendCoversDir = base_path('../frontend/assets/covers');
        $publicCoversDir = public_path('assets/covers');
        File::ensureDirectoryExists($frontendCoversDir);
        File::ensureDirectoryExists($publicCoversDir);

        $allBooks = Sach::with(['tacGia', 'nhaXuatBan', 'danhMuc'])->orderBy('MaSach')->get();
        $fixedCovers = 0;

        foreach ($allBooks as $book) {
            $anhBia = (string) $book->AnhBia;
            $needsCover = empty($anhBia)
                || str_starts_with($anhBia, 'images/')
                || str_starts_with($anhBia, '/images/')
                || preg_match('~(?:^|/)assets/covers/book-\d+\.svg$~i', $anhBia);

            if ($needsCover) {
                $fileName = "book-{$book->MaSach}.svg";
                $svg = $this->generateEditorialCoverSvg($book);

                File::put("{$frontendCoversDir}/{$fileName}", $svg);
                File::put("{$publicCoversDir}/{$fileName}", $svg);

                $book->AnhBia = "/assets/covers/{$fileName}";
                $book->save();
                $fixedCovers++;
            }
        }

        // ================= 6. KHÁCH HÀNG VIỆT NAM TỰ NHIÊN (20 KHÁCH HÀNG MỚI -> TỔNG ~26 KHÁCH) =================
        $fakeCustomers = [
            ['Username' => 'minhanh_nd', 'HoTen' => 'Nguyễn Minh Anh', 'DiaChi' => 'Số 18 Ngõ 165 Cầu Giấy, P. Dịch Vọng, Q. Cầu Giấy, Hà Nội', 'SDienThoai' => '0914283910', 'Email' => 'minhanh.nguyen98@gmail.com'],
            ['Username' => 'hoangnam_sg', 'HoTen' => 'Trần Hoàng Nam', 'DiaChi' => '214 Võ Văn Tần, Phường 5, Quận 3, TP.HCM', 'SDienThoai' => '0908372615', 'Email' => 'hoangnam.tran@gmail.com'],
            ['Username' => 'thuytrang_dn', 'HoTen' => 'Lê Thùy Trang', 'DiaChi' => '72 Bạch Đằng, P. Hải Châu 1, Q. Hải Châu, Đà Nẵng', 'SDienThoai' => '0935619284', 'Email' => 'thuytrang.le@gmail.com'],
            ['Username' => 'ducanh_hp', 'HoTen' => 'Phạm Đức Anh', 'DiaChi' => '45 Lạch Tray, Q. Ngô Quyền, Hải Phòng', 'SDienThoai' => '0982746519', 'Email' => 'ducanh.pham@gmail.com'],
            ['Username' => 'lanhuong_hn', 'HoTen' => 'Vũ Lan Hương', 'DiaChi' => 'Tòa B Chung cư Sky City, 88 Láng Hạ, Q. Đống Đa, Hà Nội', 'SDienThoai' => '0973158246', 'Email' => 'lanhuong.vu@gmail.com'],
            ['Username' => 'quocbao_bt', 'HoTen' => 'Đặng Quốc Bảo', 'DiaChi' => '33 Phan Xích Long, Phường 2, Q. Phú Nhuận, TP.HCM', 'SDienThoai' => '0919827364', 'Email' => 'quocbao.dang@gmail.com'],
            ['Username' => 'phuongthao_hcm', 'HoTen' => 'Bùi Phương Thảo', 'DiaChi' => 'Căn hộ A1205 Sunrise City, 23 Nguyễn Hữu Thọ, Q.7, TP.HCM', 'SDienThoai' => '0903491827', 'Email' => 'phuongthao.bui@gmail.com'],
            ['Username' => 'trungkien_it', 'HoTen' => 'Hoàng Trung Kiên', 'DiaChi' => '55 Giải Phóng, P. Đồng Tâm, Q. Hai Bà Trưng, Hà Nội', 'SDienThoai' => '0965284713', 'Email' => 'trungkien.dev@gmail.com'],
            ['Username' => 'thanhha_hue', 'HoTen' => 'Nguyễn Phan Thanh Hà', 'DiaChi' => '16 Lê Lợi, P. Vĩnh Ninh, TP. Huế', 'SDienThoai' => '0916452839', 'Email' => 'thanhha.hue@gmail.com'],
            ['Username' => 'quanghuy_bkhn', 'HoTen' => 'Ngô Quang Huy', 'DiaChi' => 'Số 8 Tạ Quang Bửu, P. Bách Khoa, Q. Hai Bà Trưng, Hà Nội', 'SDienThoai' => '0389274615', 'Email' => 'quanghuy.hust@gmail.com'],
            ['Username' => 'khanhlinh_q1', 'HoTen' => 'Đinh Khánh Linh', 'DiaChi' => '129 Pasteur, P. Võ Thị Sáu, Quận 3, TP.HCM', 'SDienThoai' => '0932817465', 'Email' => 'khanhlinh.dinh@gmail.com'],
            ['Username' => 'tuankiet_ct', 'HoTen' => 'Lý Tuấn Kiệt', 'DiaChi' => '142 Đường 30 Tháng 4, Q. Ninh Kiều, Cần Thơ', 'SDienThoai' => '0947182936', 'Email' => 'tuankiet.cantho@gmail.com'],
            ['Username' => 'myduyen_nt', 'HoTen' => 'Trịnh Mỹ Duyên', 'DiaChi' => '58 Trần Phú, P. Lộc Thọ, TP. Nha Trang, Khánh Hòa', 'SDienThoai' => '0905837192', 'Email' => 'myduyen.nt@gmail.com'],
            ['Username' => 'vietanh_cg', 'HoTen' => 'Phan Việt Anh', 'DiaChi' => 'Tầng 12 Tòa Keangnam Landmark 72, Phạm Hùng, Nam Từ Liêm, Hà Nội', 'SDienThoai' => '0988364729', 'Email' => 'vietanh.phan@outlook.com'],
            ['Username' => 'ngocbich_td', 'HoTen' => 'Hồ Ngọc Bích', 'DiaChi' => '25 Võ Văn Ngân, P. Linh Chiểu, TP. Thủ Đức, TP.HCM', 'SDienThoai' => '0976293841', 'Email' => 'ngocbich.ho@gmail.com'],
            ['Username' => 'anhkhoa_dl', 'HoTen' => 'Võ Anh Khoa', 'DiaChi' => '19 Nguyễn Chí Thanh, Phường 1, TP. Đà Lạt, Lâm Đồng', 'SDienThoai' => '0912748395', 'Email' => 'anhkhoa.dalat@gmail.com'],
            ['Username' => 'thuylinh_hd', 'HoTen' => 'ương Thùy Linh', 'DiaChi' => 'KĐT Văn Quán, P. Phúc La, Q. Hà Đông, Hà Nội', 'SDienThoai' => '0368192745', 'Email' => 'thuylinh.duong@gmail.com'],
            ['Username' => 'minhtriet_bh', 'HoTen' => 'Lương Minh Triết', 'DiaChi' => '104 Phạm Văn Thuận, P. Tân Tiến, TP. Biên Hòa, Đồng Nai', 'SDienThoai' => '0909472816', 'Email' => 'minhtriet.luong@gmail.com'],
            ['Username' => 'baotram_gv', 'HoTen' => 'Mai Bảo Trâm', 'DiaChi' => '312 Phan Văn Trị, Phường 5, Q. Gò Vấp, TP.HCM', 'SDienThoai' => '0937618294', 'Email' => 'baotram.mai@gmail.com'],
            ['Username' => 'thanhson_qn', 'HoTen' => 'Đỗ Thanh Sơn', 'DiaChi' => '66 Nguyễn Văn Cừ, P. Hồng Hải, TP. Hạ Long, Quảng Ninh', 'SDienThoai' => '0984519273', 'Email' => 'thanhson.halong@gmail.com'],
        ];
        // Sửa họ tên Dương Thùy Linh
        $fakeCustomers[16]['HoTen'] = 'Dương Thùy Linh';

        $sharedPasswordHash = Hash::make('123456');
        foreach ($fakeCustomers as $c) {
            if (! User::where('Username', $c['Username'])->exists()) {
                User::create([
                    'Username' => $c['Username'],
                    'PassWord' => $sharedPasswordHash,
                    'VaiTro' => 'customer',
                ]);
                KhachHang::create($c);
            }
        }

        // ================= 7. MÃ GIẢM GIÁ (VOUCHER) ĐA DẠNG & SÁT THỰC TẾ =================
        $coupons = [
            [
                'Code' => 'BOOK2026',
                'MoTa' => 'Tuần Lễ Tri Thức - Giảm 30.000đ cho đơn từ 299.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 30000,
                'GiamToiDa' => null,
                'DonToiThieu' => 299000,
                'SoLuong' => 200,
                'GioiHanMoiKhach' => null, // Giữ không giới hạn để tương thích các test tự động
                'DaSuDung' => 18,
                'NgayBatDau' => Carbon::now()->subMonths(2),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ],
            [
                'Code' => 'WELCOME10',
                'MoTa' => 'Ưu đãi bạn đọc - Giảm 10% (tối đa 50.000đ) cho đơn từ 150.000đ',
                'LoaiGiam' => 'percent',
                'GiaTriGiam' => 10,
                'GiamToiDa' => 50000,
                'DonToiThieu' => 150000,
                'SoLuong' => 500,
                'GioiHanMoiKhach' => null,
                'DaSuDung' => 34,
                'NgayBatDau' => Carbon::now()->subMonths(2),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ],
            [
                'Code' => 'SVIT20',
                'MoTa' => 'Đồng hành Sinh viên & Kỹ sư - Giảm 20.000đ cho đơn từ 120.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 20000,
                'GiamToiDa' => null,
                'DonToiThieu' => 120000,
                'SoLuong' => 300,
                'GioiHanMoiKhach' => null,
                'DaSuDung' => 22,
                'NgayBatDau' => Carbon::now()->subMonths(2),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ],
            [
                'Code' => 'VIP50K',
                'MoTa' => 'Tri ân Độc giả Thân thiết - Giảm 50.000đ cho đơn từ 500.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 50000,
                'GiamToiDa' => null,
                'DonToiThieu' => 500000,
                'SoLuong' => 120,
                'GioiHanMoiKhach' => 2,
                'DaSuDung' => 11,
                'NgayBatDau' => Carbon::now()->subMonth(),
                'NgayKetThuc' => Carbon::now()->addMonths(8),
                'TrangThai' => true,
            ],
            [
                'Code' => 'FLASH15',
                'MoTa' => 'Flash Sale Cuối Tuần - Giảm 15% (tối đa 80.000đ) đơn từ 350.000đ',
                'LoaiGiam' => 'percent',
                'GiaTriGiam' => 15,
                'GiamToiDa' => 80000,
                'DonToiThieu' => 350000,
                'SoLuong' => 150,
                'GioiHanMoiKhach' => 2,
                'DaSuDung' => 9,
                'NgayBatDau' => Carbon::now()->subWeeks(2),
                'NgayKetThuc' => Carbon::now()->addMonths(6),
                'TrangThai' => true,
            ],
            [
                'Code' => 'NEWMEMBER25',
                'MoTa' => 'Quà chào bạn mới - Giảm 25.000đ đơn đầu tiên từ 180.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 25000,
                'GiamToiDa' => null,
                'DonToiThieu' => 180000,
                'SoLuong' => 250,
                'GioiHanMoiKhach' => 1,
                'DaSuDung' => 15,
                'NgayBatDau' => Carbon::now()->subMonth(),
                'NgayKetThuc' => Carbon::now()->addYear(),
                'TrangThai' => true,
            ],
            [
                'Code' => 'MEGA100K',
                'MoTa' => 'Đại Tiệc Tủ Sách Gia Đình - Giảm 100.000đ cho đơn từ 850.000đ',
                'LoaiGiam' => 'fixed',
                'GiaTriGiam' => 100000,
                'GiamToiDa' => null,
                'DonToiThieu' => 850000,
                'SoLuong' => 60,
                'GioiHanMoiKhach' => 1,
                'DaSuDung' => 4,
                'NgayBatDau' => Carbon::now()->subWeeks(3),
                'NgayKetThuc' => Carbon::now()->addMonths(6),
                'TrangThai' => true,
            ],
            [
                'Code' => 'SUMMER2025',
                'MoTa' => 'Hội Sách Mùa Hè (Chiến dịch đã kết thúc)',
                'LoaiGiam' => 'percent',
                'GiaTriGiam' => 20,
                'GiamToiDa' => 60000,
                'DonToiThieu' => 250000,
                'SoLuong' => 100,
                'GioiHanMoiKhach' => 1,
                'DaSuDung' => 100,
                'NgayBatDau' => Carbon::now()->subMonths(8),
                'NgayKetThuc' => Carbon::now()->subMonths(5),
                'TrangThai' => false,
            ],
        ];

        $couponMap = [];
        foreach ($coupons as $cp) {
            $code = $cp['Code'];
            $attrs = $cp;
            unset($attrs['Code']);
            $couponMap[$code] = MaGiamGia::updateOrCreate(['Code' => $code], $attrs);
        }

        // ================= 8. TẠO 42 ĐƠN HÀNG THỰC TẾ (ĐỦ CÁC TRẠNG THÁI, HOÀN TIỀN & SNAPSHOT VOUCHER) =================
        // Tránh chạy trùng nếu đã có bộ đơn hàng mở rộng (marker theo ghi chú đặc trưng)
        $alreadySeededRichOrders = DonHang::where('GhiChuGiaoHang', 'like', '%Keangnam Landmark%')->exists();
        $buyerPool = KhachHang::where('Username', '!=', 'khachhang1')->orderBy('MaKH')->get();
        $sellableBooks = Sach::where('SoLuongTon', '>', 0)->orderBy('MaSach')->get();

        if (! $alreadySeededRichOrders && $buyerPool->count() >= 5 && $sellableBooks->count() >= 20) {
            $orderSpecs = [
                // Các tuần trước trong tháng (để doanh thu tháng & hạng VIP của khách hàng đầy đặn)
                [24, 'Đã giao', 'COD', 'DaThanhToan', [[25, 1], [27, 1], [28, 1]], 'MEGA100K', 'Giao tại quầy lễ tân tầng 12 Keangnam Landmark 72 giờ hành chính'],
                [21, 'Đã giao', 'COD', 'DaThanhToan', [[19, 2], [20, 1]], 'BOOK2026', 'Gọi điện trước 15 phút giúp mình'],
                [19, 'Đã giao', 'COD', 'DaThanhToan', [[26, 1], [29, 1]], 'VIP50K', 'Bọc chống sốc kỹ vì sách bìa cứng nặng'],
                [17, 'Đã giao', 'COD', 'DaThanhToan', [[7, 1], [8, 1], [34, 1]], 'WELCOME10', null],
                [15, 'Đã giao', 'COD', 'DaThanhToan', [[23, 1], [24, 1]], 'FLASH15', 'Giao buổi chiều sau 14h'],
                [13, 'Đã giao', 'COD', 'DaThanhToan', [[12, 1], [15, 1], [21, 1]], 'BOOK2026', 'Để ở phòng bảo vệ chung cư nếu mình đang họp'],
                [11, 'Đã hủy', 'COD', 'DaHoanTien', [[27, 1], [30, 1]], null, 'Khách đặt trùng 2 đơn, cửa hàng đã hoàn tiền'],
                [10, 'Đã giao', 'COD', 'DaThanhToan', [[37, 1], [41, 1]], 'VIP50K', 'Mua làm quà sinh nhật cho cháu, nhờ shop chọn cuốn không trầy góc'],
                [9, 'Đã giao', 'COD', 'DaThanhToan', [[3, 1], [6, 1]], 'BOOK2026', null],
                [8, 'Đã giao', 'COD', 'DaThanhToan', [[10, 1], [22, 1], [33, 1]], 'FLASH15', 'Giao trong giờ làm việc từ thứ 2 đến thứ 6'],

                // 7 ngày gần nhất (làm biểu đồ Doanh thu 7 ngày trên Dashboard lên sóng tự nhiên mỗi ngày)
                // Ngày -6
                [6, 'Đã giao', 'COD', 'DaThanhToan', [[25, 1], [30, 1]], 'VIP50K', 'Đã thanh toán khi nhận hàng, giao giờ hành chính'],
                [6, 'Đã giao', 'COD', 'DaThanhToan', [[19, 1], [21, 1]], 'WELCOME10', null],
                [6, 'Đã giao', 'COD', 'DaThanhToan', [[38, 2], [39, 2], [40, 2]], 'SVIT20', 'Truyện tranh nhớ lót bìa carton cứng giúp em'],

                // Ngày -5
                [5, 'Đã giao', 'COD', 'DaThanhToan', [[27, 1], [28, 1]], 'FLASH15', 'Sách chuyên ngành IT cho team kỹ thuật'],
                [5, 'Đã giao', 'COD', 'DaThanhToan', [[15, 1], [16, 1]], 'BOOK2026', 'Giao ngoài giờ hành chính sau 18h'],
                [5, 'Đã hủy', 'COD', 'ChuaThanhToan', [[11, 1]], null, 'Đặt nhầm địa chỉ cũ, mình hủy để tạo đơn mới'],

                // Ngày -4
                [4, 'Đã giao', 'COD', 'DaThanhToan', [[26, 1], [3, 1], [9, 1]], 'MEGA100K', 'Đơn mua cho tủ sách công ty, xuất phiếu giao hàng kèm hộp'],
                [4, 'Đã giao', 'COD', 'DaThanhToan', [[20, 1], [22, 1]], 'WELCOME10', null],
                [4, 'Đã giao', 'COD', 'DaThanhToan', [[42, 1], [43, 1]], 'BOOK2026', 'Sách ôn IELTS cần gấp trong tuần này'],

                // Ngày -3
                [3, 'Đã giao', 'COD', 'DaThanhToan', [[12, 2], [5, 1]], 'BOOK2026', 'Nhà trong ngõ 165 Cầu Giấy, tới đầu ngõ gọi mình ra nhận'],
                [3, 'Đã giao', 'COD', 'DaThanhToan', [[35, 1], [32, 1]], 'WELCOME10', null],
                [3, 'Đã hủy', 'COD', 'CanHoanTien', [[24, 1], [31, 1]], null, 'Khách trả hàng — chờ kế toán hoàn tiền'],

                // Ngày -2
                [2, 'Đã giao', 'COD', 'DaThanhToan', [[25, 1], [26, 1], [30, 1]], 'MEGA100K', 'Giao tại sảnh tòa nhà văn phòng Quận 3'],
                [2, 'Đã giao', 'COD', 'DaThanhToan', [[1, 1], [19, 1], [20, 1]], 'BOOK2026', null],
                [2, 'Đã giao', 'COD', 'DaThanhToan', [[29, 1], [31, 1]], 'VIP50K', 'Bọc màng co kỹ giúp mình nhé'],
                [2, 'Đã giao', 'COD', 'DaThanhToan', [[17, 1], [18, 1]], 'SVIT20', null],

                // Ngày -1 (hôm qua)
                [1, 'Đã giao', 'COD', 'DaThanhToan', [[27, 1], [3, 1]], 'VIP50K', 'Giao nhanh nội thành rất ưng ý'],
                [1, 'Đã giao', 'COD', 'DaThanhToan', [[10, 1], [12, 1], [34, 1]], 'FLASH15', 'Gửi lễ tân chung cư Sunrise City Q.7'],
                [1, 'Đã giao', 'COD', 'DaThanhToan', [[33, 1], [35, 1]], 'BOOK2026', null],
                [1, 'Đang giao', 'COD', 'ChuaThanhToan', [[28, 1], [31, 1]], 'FLASH15', 'Thu tiền mặt khi giao hàng'],
                [1, 'Đang giao', 'COD', 'ChuaThanhToan', [[21, 1], [22, 1]], 'WELCOME10', 'Giao trước 17h chiều giúp mình'],

                // Hôm nay (Ngày 0) — Có đủ Đã giao sáng nay, Đang giao, Đang xử lý và Chờ duyệt mới tinh
                [0, 'Đã giao', 'COD', 'DaThanhToan', [[25, 1], [12, 1]], 'FLASH15', 'Khách quen nhận hàng buổi sáng'],
                [0, 'Đã giao', 'COD', 'DaThanhToan', [[19, 1], [34, 1]], 'WELCOME10', null],
                [0, 'Đang giao', 'COD', 'ChuaThanhToan', [[23, 1], [24, 1]], 'BOOK2026', 'Shipper gọi trước 10 phút'],
                [0, 'Đang xử lý', 'COD', 'ChuaThanhToan', [[26, 1], [29, 1]], 'VIP50K', 'Thu tiền mặt khi giao hàng'],
                [0, 'Đang xử lý', 'COD', 'ChuaThanhToan', [[41, 1], [38, 1]], 'BOOK2026', 'Thu tiền mặt khi giao hàng'],
                [0, 'Đang xử lý', 'COD', 'ChuaThanhToan', [[15, 1], [17, 1]], 'WELCOME10', null],
                [0, 'ChoDuyet', 'COD', 'ChuaThanhToan', [[27, 1], [30, 1]], 'VIP50K', 'Kiểm tra ngoại quan sách trước khi thanh toán cho bưu tá'],
                [0, 'ChoDuyet', 'COD', 'ChuaThanhToan', [[42, 1], [43, 1]], 'BOOK2026', 'Nhờ shop duyệt sớm để mình kịp học tuần tới'],
                [0, 'ChoDuyet', 'COD', 'ChuaThanhToan', [[19, 1], [20, 1], [21, 1]], 'BOOK2026', 'Giao giờ hành chính tại văn phòng Đà Nẵng'],
                [0, 'ChoDuyet', 'COD', 'ChuaThanhToan', [[0, 1], [2, 1]], 'SVIT20', null],
            ];

            $deliveredPurchasePairs = [];

            foreach ($orderSpecs as $idx => [$daysAgo, $status, $method, $payStatus, $itemDefs, $couponCode, $note]) {
                $payStatus = [
                    'DaThanhToan' => DonHang::TT_PAID,
                    'ChuaThanhToan' => DonHang::TT_PENDING,
                ][$payStatus] ?? $payStatus;
                $kh = $buyerPool[$idx % $buyerPool->count()];
                $subtotal = 0;
                $lineItems = [];

                foreach ($itemDefs as [$bOffset, $qty]) {
                    $book = $sellableBooks[$bOffset % $sellableBooks->count()];
                    $unitPrice = $book->gia_hien_hanh;
                    $subtotal += $unitPrice * $qty;
                    $lineItems[$book->MaSach] = [
                        'MaSach' => $book->MaSach,
                        'SoLuong' => ($lineItems[$book->MaSach]['SoLuong'] ?? 0) + $qty,
                        'DonGia' => $unitPrice,
                    ];
                }

                $discount = 0;
                $appliedCode = null;
                $snapshot = null;

                if ($couponCode && isset($couponMap[$couponCode])) {
                    $cp = $couponMap[$couponCode];
                    $calc = MaGiamGia::tinhGiamTheoQuyTac($cp->snapshot(), $subtotal);
                    if ($calc !== null && $calc > 0) {
                        $discount = $calc;
                        $appliedCode = $cp->Code;
                        $snapshot = $cp->snapshot();
                    }
                }

                $shipping = DonHang::tinhPhiVanChuyen($subtotal);
                $total = max(0, $subtotal - $discount) + $shipping;

                $hour = $daysAgo === 0 ? min((int) Carbon::now()->format('H'), 9) : rand(8, 21);
                $orderTime = Carbon::now()->subDays($daysAgo)->setTime(max(7, $hour), rand(5, 55));

                $order = DonHang::create([
                    'MaKH' => $kh->MaKH,
                    'NgayDat' => $orderTime,
                    'TongTien' => $total,
                    'PhiVanChuyen' => $shipping,
                    'MaGiamGia' => $appliedCode,
                    'SoTienGiam' => $discount,
                    'ThongTinGiamGia' => $snapshot,
                    'PhuongThucThanhToan' => $method,
                    'TrangThaiThanhToan' => $payStatus,
                    'paid_at' => in_array($payStatus, [DonHang::TT_PAID, DonHang::TT_CAN_HOAN_TIEN], true) ? $orderTime : null,
                    'payment_reported_at' => $payStatus === DonHang::TT_PENDING_VERIFY ? $orderTime : null,
                    'DiaChiGiaoHang' => "{$kh->HoTen} ({$kh->SDienThoai}) - {$kh->DiaChi}",
                    'GhiChuGiaoHang' => $note,
                    'TrangThai' => $status,
                ]);

                foreach ($lineItems as $li) {
                    ChiTietDonHang::create([
                        'MaDH' => $order->MaDH,
                        'MaSach' => $li['MaSach'],
                        'SoLuong' => $li['SoLuong'],
                        'DonGia' => $li['DonGia'],
                    ]);

                    if ($status === 'Đã giao') {
                        $deliveredPurchasePairs[] = [$kh->MaKH, $li['MaSach']];
                    }
                }
            }

            // Đồng bộ bộ đếm DaSuDung thực tế (luôn nhỏ hơn SoLuong để các mã đang bật vẫn khả dụng)
            foreach ($couponMap as $code => $cp) {
                if (! $cp->TrangThai) {
                    continue;
                }
                $actualCount = DonHang::where('MaGiamGia', $code)
                    ->whereNotIn('TrangThai', [DonHang::DA_HUY, 'DaHuy'])
                    ->count();
                $cp->DaSuDung = min($cp->SoLuong - 5, max((int) $cp->DaSuDung, $actualCount));
                $cp->save();
            }

            // ================= 9. ĐÁNH GIÁ CHÂN THỰC GẮN NHÃN "ĐÃ MUA HÀNG" =================
            $naturalReviewTexts = [
                [5, 'Sách đóng gói 2 lớp xốp hơi rất chỉn chu, không bị móp góc nào. Giấy ngà chống lóa đọc buổi tối rất êm mắt.'],
                [5, 'Nội dung cực kỳ sâu sắc, mình đọc một mạch hết nửa cuốn trong ngày cuối tuần. Rất đáng có trên kệ sách gia đình!'],
                [5, 'Áp mã giảm giá lại còn được Freeship đơn trên 250k nên giá rẻ hơn mua trực tiếp ngoài tiệm khá nhiều. Giao nội thành siêu nhanh.'],
                [5, 'Bản dịch mượt mà, chú thích rõ ràng. Gáy sách khâu chỉ chắc chắn, mở phẳng 180 độ không lo bung trang.'],
                [4, 'Nội dung sách rất giá trị và thực tế. Trừ nhẹ 1 sao do đơn vị vận chuyển giao trễ mất nửa ngày vì mưa lớn, còn shop hỗ trợ rất nhiệt tình.'],
                [5, 'Mua tặng sinh nhật bạn thân mà bạn khen mãi. Bìa ngoài nhìn sang và tinh tế hơn trên ảnh rất nhiều.'],
                [5, 'Kiến thức hệ thống bài bản, ví dụ minh họa sát thực tế đi làm. Dân kỹ thuật hay quản lý đọc đều rút ra được nhiều bài học hay.'],
                [4, 'Chữ in sắc nét, giấy thơm mùi sách mới. Một vài chương đầu hơi nặng lý thuyết nhưng càng đọc về cuối càng cuốn.'],
                [5, 'Đã mua lần thứ 3 tại Bookstore, lần nào cũng hài lòng từ khâu đóng gói tới tốc độ giao hàng. Sẽ ủng hộ dài lâu!'],
                [5, 'Cuốn sách giúp mình thay đổi hẳn góc nhìn về quản lý tài chính và thói quen hàng ngày. Đáng đồng tiền bát gạo.'],
                [5, 'Truyện lôi cuốn nghẹt thở tới tận trang cuối cùng, cú twist thực sự không đoán trước được. Fan trinh thám không thể bỏ qua!'],
                [4, 'Sách chuẩn NXB có tem đầy đủ. Hộp carton hơi cấn nhẹ bên ngoài nhưng sách bên trong nguyên vẹn 100%.'],
            ];

            $seenReviewKeys = [];
            foreach (array_slice($deliveredPurchasePairs, 0, 32) as $rIdx => [$maKH, $maSach]) {
                $key = "{$maKH}-{$maSach}";
                if (isset($seenReviewKeys[$key])) {
                    continue;
                }
                $seenReviewKeys[$key] = true;

                if (! BinhLuan::where('MaKH', $maKH)->where('MaSach', $maSach)->exists()) {
                    [$stars, $content] = $naturalReviewTexts[$rIdx % count($naturalReviewTexts)];
                    BinhLuan::create([
                        'MaKH' => $maKH,
                        'MaSach' => $maSach,
                        'SoSao' => $stars,
                        'NoiDung' => $content,
                        'NgayBinhLuan' => Carbon::now()->subDays(rand(0, 14))->setTime(rand(8, 22), rand(0, 59)),
                        'TrangThai' => $rIdx < 27 ? 'approved' : 'pending',
                    ]);
                }
            }
        }

        // ================= 10. TỦ SÁCH YÊU THÍCH & GIỎ HÀNG ĐANG CHỌN DỞ (TRỪ khachhang1 ĐỂ AN TOÀN TEST) =================
        $allCustomers = KhachHang::orderBy('MaKH')->get();
        if ($allCustomers->count() >= 6 && $sellableBooks->count() >= 15) {
            foreach ($allCustomers->take(12) as $cIdx => $kh) {
                for ($w = 0; $w < 3; $w++) {
                    $b = $sellableBooks[($cIdx * 3 + $w) % $sellableBooks->count()];
                    YeuThich::firstOrCreate(['MaKH' => $kh->MaKH, 'MaSach' => $b->MaSach]);
                }

                // Tạo giỏ hàng mẫu cho một số khách (bỏ qua khachhang1 để không ảnh hưởng PHPUnit cart test)
                if ($kh->Username !== 'khachhang1' && $cIdx >= 2 && $cIdx <= 6) {
                    $cart = GioHang::firstOrCreate(['MaKH' => $kh->MaKH], ['NgayTao' => Carbon::now()->subHours(rand(1, 36))]);
                    $b1 = $sellableBooks[($cIdx * 2) % $sellableBooks->count()];
                    $b2 = $sellableBooks[($cIdx * 2 + 5) % $sellableBooks->count()];
                    ChiTietGioHang::firstOrCreate(['MaGioHang' => $cart->MaGioHang, 'MaSach' => $b1->MaSach], ['SoLuong' => 1]);
                    ChiTietGioHang::firstOrCreate(['MaGioHang' => $cart->MaGioHang, 'MaSach' => $b2->MaSach], ['SoLuong' => 2]);
                }
            }
        }

        $this->command?->info(sprintf(
            'Hoan tat nap du lieu thuc te: %d sach (%d bia SVG moi), %d khach hang, %d don hang, %d danh gia, %d voucher!',
            Sach::count(),
            $fixedCovers,
            KhachHang::count(),
            DonHang::count(),
            BinhLuan::count(),
            MaGiamGia::count()
        ));
    }

    /**
     * Sinh bìa sách SVG phong cách xuất bản cổ điển (Nhã Nam / Penguin / Bloomsbury)
     */
    private function generateEditorialCoverSvg(Sach $book): string
    {
        $palette = $this->palettes[$book->MaSach % count($this->palettes)];
        $bg = $palette['bg'];
        $band = $palette['band'];
        $ink = $palette['ink'];
        $accent = $palette['accent'];

        $titleLines = $this->wrapText((string) $book->TenSach, 18, 4);
        $author = htmlspecialchars($book->tacGia ? $book->tacGia->TenTG : 'Nhiều tác giả', ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $publisher = htmlspecialchars($book->nhaXuatBan ? $book->nhaXuatBan->TenNXB : 'BOOKSTORE', ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $categoryName = $book->danhMuc?->TenDanhMuc ?? 'SÁCH CHỌN LỌC';
        $category = htmlspecialchars(mb_strtoupper($categoryName, 'UTF-8'), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $titleYStart = count($titleLines) <= 2 ? 284 : (count($titleLines) === 3 ? 267 : 250);
        $fontSize = count($titleLines) <= 2 ? 21 : (count($titleLines) === 3 ? 19 : 18);
        $lineHeight = 22;

        $titleTspans = '';
        foreach ($titleLines as $i => $line) {
            $safeLine = htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $y = $titleYStart + ($i * $lineHeight);
            $titleTspans .= "<text x=\"160\" y=\"{$y}\" text-anchor=\"middle\" font-family=\"Georgia, 'Times New Roman', serif\" font-size=\"{$fontSize}\" font-weight=\"700\" fill=\"{$ink}\">{$safeLine}</text>\n";
        }

        $styleVariant = $book->MaSach % 3;
        if ($styleVariant === 0) {
            $decor = <<<SVG
  <rect x="0" y="340" width="300" height="80" fill="{$band}" />
  <rect x="20" y="20" width="260" height="304" fill="none" stroke="{$accent}" stroke-opacity="0.55" stroke-width="1.2" />
  <line x1="115" y1="108" x2="205" y2="108" stroke="{$accent}" stroke-width="2" />
  <text x="160" y="374" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="700" letter-spacing="1.4" fill="{$bg}">{$publisher}</text>
  <text x="160" y="394" text-anchor="middle" font-family="Georgia, serif" font-size="11" font-style="italic" fill="{$bg}" opacity="0.75">Ấn bản tuyển chọn</text>
SVG;
        } elseif ($styleVariant === 1) {
            $decor = <<<SVG
  <rect x="18" y="18" width="264" height="384" fill="none" stroke="{$accent}" stroke-opacity="0.45" stroke-width="1" />
  <rect x="24" y="24" width="252" height="372" fill="none" stroke="{$band}" stroke-opacity="0.35" stroke-width="1" />
  <circle cx="160" cy="336" r="24" fill="none" stroke="{$accent}" stroke-width="1.5" opacity="0.7" />
  <circle cx="160" cy="336" r="10" fill="{$accent}" opacity="0.55" />
  <text x="160" y="384" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="700" letter-spacing="1.6" fill="{$ink}" opacity="0.75">{$publisher}</text>
SVG;
        } else {
            $decor = <<<SVG
  <rect x="276" y="0" width="24" height="420" fill="{$band}" opacity="0.88" />
  <line x1="48" y1="108" x2="108" y2="108" stroke="{$accent}" stroke-width="3" />
  <line x1="48" y1="348" x2="250" y2="348" stroke="{$accent}" stroke-width="1" opacity="0.5" />
  <text x="150" y="380" text-anchor="middle" font-family="Arial, sans-serif" font-size="10.5" font-weight="700" letter-spacing="1.5" fill="{$ink}" opacity="0.75">{$publisher}</text>
SVG;
        }

        $illustration = $this->generateCoverIllustration($categoryName, $accent, $band, $ink);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="300" height="420" viewBox="0 0 300 420">
  <rect width="300" height="420" fill="{$bg}" />
  <rect x="0" y="0" width="16" height="420" fill="#000000" fill-opacity="0.18" />
  <line x1="16" y1="0" x2="16" y2="420" stroke="#ffffff" stroke-opacity="0.14" stroke-width="1" />
  <text x="160" y="64" text-anchor="middle" font-family="Arial, sans-serif" font-size="9.5" font-weight="700" letter-spacing="1.8" fill="{$accent}">{$category}</text>
  <text x="160" y="88" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-size="12.5" font-style="italic" fill="{$ink}" opacity="0.82">{$author}</text>
  {$illustration}
  {$titleTspans}
  {$decor}
</svg>
SVG;
    }

    private function generateCoverIllustration(string $category, string $accent, string $band, string $ink): string
    {
        $category = mb_strtolower($category, 'UTF-8');

        if (str_contains($category, 'thiếu nhi') || str_contains($category, 'manga')) {
            return <<<SVG
  <g stroke="{$ink}" stroke-opacity=".8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="218" cy="116" r="20" fill="{$accent}" stroke="none"/>
    <path d="M53 210 Q104 154 151 207 T249 199 V226 H53Z" fill="{$band}" stroke="none"/>
    <path d="M90 187 Q100 160 110 187 M101 173 V207 M188 183 Q198 151 208 183 M198 168 V202" fill="none"/>
    <path d="M128 153 Q150 137 172 153 V189 Q150 177 128 189Z" fill="{$ink}" fill-opacity=".92"/>
    <path d="M150 151 V182" fill="none" stroke="{$accent}"/>
    <circle cx="76" cy="126" r="3" fill="{$accent}" stroke="none"/>
    <path d="M92 119 l4 -8 4 8 8 4 -8 4 -4 8 -4 -8 -8 -4Z" fill="{$accent}" stroke="none"/>
  </g>
SVG;
        }

        if (str_contains($category, 'lịch sử') || str_contains($category, 'du ký') || str_contains($category, 'văn hóa')) {
            return <<<SVG
  <g stroke="{$ink}" stroke-opacity=".82" stroke-width="2" stroke-linejoin="round">
    <circle cx="213" cy="119" r="22" fill="{$accent}" stroke="none"/>
    <path d="M48 211 L106 143 L135 176 L165 129 L250 211Z" fill="{$band}" fill-opacity=".88"/>
    <path d="M90 163 L106 143 L121 161 M149 151 L165 129 L183 158" fill="none"/>
    <path d="M128 208 V177 L150 159 L172 177 V208 M120 208 H180 M145 208 V186 H155 V208" fill="{$accent}"/>
    <path d="M62 205 V178 M56 187 L62 175 L68 187 M230 204 V174 M224 183 L230 171 L236 183" fill="none"/>
  </g>
SVG;
        }

        if (str_contains($category, 'khoa học') || str_contains($category, 'ai &') || str_contains($category, 'tâm lý') || str_contains($category, 'vũ trụ')) {
            return <<<SVG
  <g stroke="{$ink}" stroke-opacity=".84" stroke-width="2">
    <circle cx="150" cy="166" r="42" fill="{$band}" fill-opacity=".88"/>
    <circle cx="150" cy="166" r="19" fill="{$accent}" stroke="none"/>
    <ellipse cx="150" cy="166" rx="76" ry="28" fill="none" stroke="{$accent}" stroke-width="3" transform="rotate(-22 150 166)"/>
    <circle cx="219" cy="138" r="7" fill="{$ink}" stroke="none"/>
    <circle cx="82" cy="187" r="4" fill="{$accent}" stroke="none"/>
    <path d="M62 119 l4 -8 4 8 8 4 -8 4 -4 8 -4 -8 -8 -4Z M227 194 l3 -6 3 6 6 3 -6 3 -3 6 -3 -6 -6 -3Z" fill="{$ink}" stroke="none"/>
  </g>
SVG;
        }

        if (str_contains($category, 'lập trình') || str_contains($category, 'công nghệ') || str_contains($category, 'devops')) {
            return <<<SVG
  <g stroke="{$ink}" stroke-opacity=".86" stroke-width="2" stroke-linejoin="round">
    <rect x="77" y="119" width="146" height="91" rx="8" fill="{$band}" fill-opacity=".9"/>
    <rect x="87" y="129" width="126" height="68" rx="3" fill="{$ink}" fill-opacity=".9" stroke="none"/>
    <path d="M111 153 L99 163 L111 173 M135 153 L147 163 L135 173 M166 175 L181 151" fill="none" stroke="{$accent}" stroke-width="4" stroke-linecap="round"/>
    <path d="M128 210 H172 M139 200 V210 M161 200 V210" fill="none" stroke-width="4"/>
    <circle cx="60" cy="143" r="5" fill="{$accent}" stroke="none"/>
    <circle cx="240" cy="180" r="5" fill="{$accent}" stroke="none"/>
    <path d="M60 148 V171 H76 M224 145 H240 V175" fill="none" stroke="{$accent}"/>
  </g>
SVG;
        }

        if (str_contains($category, 'kinh tế') || str_contains($category, 'tài chính') || str_contains($category, 'khởi nghiệp') || str_contains($category, 'marketing')) {
            return <<<SVG
  <g stroke="{$ink}" stroke-opacity=".84" stroke-width="2" stroke-linejoin="round">
    <path d="M69 210 H235" fill="none"/>
    <rect x="83" y="177" width="27" height="33" rx="3" fill="{$band}"/>
    <rect x="125" y="155" width="27" height="55" rx="3" fill="{$accent}"/>
    <rect x="167" y="132" width="27" height="78" rx="3" fill="{$band}"/>
    <path d="M79 157 L121 141 L151 148 L202 116 M183 115 H203 V135" fill="none" stroke="{$accent}" stroke-width="4" stroke-linecap="round"/>
    <circle cx="218" cy="178" r="19" fill="{$ink}" fill-opacity=".92"/>
    <path d="M218 164 V192 M224 169 Q218 162 212 169 Q207 176 219 179 Q231 182 224 189 Q218 195 211 189" fill="none" stroke="{$accent}" stroke-width="2"/>
  </g>
SVG;
        }

        return <<<SVG
  <g stroke="{$ink}" stroke-opacity=".84" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M67 212 Q73 172 105 145 M80 212 Q91 180 119 165 M233 212 Q226 177 198 148 M220 212 Q212 182 188 166" fill="none" stroke="{$accent}" stroke-width="3"/>
    <path d="M87 177 Q67 178 65 159 Q84 158 93 171 M105 158 Q101 137 119 128 Q128 147 114 161 M215 178 Q236 178 238 158 Q219 158 209 173 M194 158 Q198 137 180 128 Q171 147 185 161" fill="{$band}"/>
    <path d="M126 202 V166 Q150 151 174 166 V202 Q150 189 126 202Z" fill="{$ink}" fill-opacity=".94"/>
    <path d="M150 164 V194" fill="none" stroke="{$accent}"/>
    <path d="M150 122 V111 M143 116 H157" fill="none" stroke="{$accent}" stroke-width="3"/>
  </g>
SVG;
    }

    private function wrapText(string $text, int $maxCharsPerLine, int $maxLines): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";
            if (mb_strlen($candidate, 'UTF-8') <= $maxCharsPerLine) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                }
                if (count($lines) >= $maxLines - 1) {
                    $current = $word;
                    break;
                }
                $current = $word;
            }
        }

        if ($current !== '' && count($lines) < $maxLines) {
            $lines[] = $current;
        }

        if (count($lines) === $maxLines) {
            $last = $lines[$maxLines - 1];
            if (mb_strlen($last, 'UTF-8') > $maxCharsPerLine) {
                $lines[$maxLines - 1] = mb_substr($last, 0, $maxCharsPerLine - 1, 'UTF-8').'…';
            }
        }

        return empty($lines) ? ['Sách Chọn Lọc'] : $lines;
    }
}
