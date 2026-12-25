@extends('layouts.admin')

@section('title', 'Sửa Sách: ' . $book->TenSach . ' - Bookstore Admin')
@section('page_title', 'Chỉnh Sửa Thông Tin Sách')

@section('content')
<div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
        <h5 class="fw-bold text-primary mb-0">
            <i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Chỉnh Sửa: {{ $book->TenSach }}
        </h5>
        <a href="{{ route('admin.books.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill">
            <i class="fa-solid fa-arrow-left me-1"></i>Quay lại danh sách
        </a>
    </div>

    <form action="{{ route('admin.books.update', $book->MaSach) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- Cột trái -->
            <div class="col-lg-8">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tên sách <span class="text-danger">*</span></label>
                    <input id="bookTitleInput" type="text" name="ten_sach" class="form-control @error('ten_sach') is-invalid @enderror" value="{{ old('ten_sach', $book->TenSach) }}" required>
                    @error('ten_sach')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Giá bìa (VNĐ) <span class="text-danger">*</span></label>
                        <input type="number" name="gia_ban" class="form-control @error('gia_ban') is-invalid @enderror" value="{{ old('gia_ban', (int) $book->GiaBan) }}" min="0" required>
                        @error('gia_ban')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Số lượng tồn kho <span class="text-danger">*</span></label>
                        <input type="number" name="so_luong_ton" class="form-control @error('so_luong_ton') is-invalid @enderror" value="{{ old('so_luong_ton', $book->SoLuongTon) }}" min="0" required>
                        @error('so_luong_ton')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Phần trăm giảm (%)</label>
                        <input type="number" name="phan_tram_giam_gia" class="form-control @error('phan_tram_giam_gia') is-invalid @enderror" value="{{ old('phan_tram_giam_gia', $book->PhanTramGiamGia) }}" min="0" max="100">
                        @error('phan_tram_giam_gia')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Danh mục sách <span class="text-danger">*</span></label>
                        <select name="ma_danhmuc" class="form-select @error('ma_danhmuc') is-invalid @enderror" required>
                            <option value="">-- Chọn danh mục --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->MaDanhMuc }}" {{ old('ma_danhmuc', $book->MaDanhMuc) == $cat->MaDanhMuc ? 'selected' : '' }}>
                                    {{ $cat->TenDanhMuc }}
                                </option>
                            @endforeach
                        </select>
                        @error('ma_danhmuc')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tác giả <span class="text-danger">*</span></label>
                        <select id="bookAuthorSelect" name="ma_tg" class="form-select @error('ma_tg') is-invalid @enderror" required>
                            <option value="">-- Chọn tác giả --</option>
                            @foreach($authors as $author)
                                <option value="{{ $author->MaTG }}" {{ old('ma_tg', $book->MaTG) == $author->MaTG ? 'selected' : '' }}>
                                    {{ $author->TenTG }}
                                </option>
                            @endforeach
                        </select>
                        @error('ma_tg')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nhà xuất bản</label>
                        <select name="ma_nxb" class="form-select">
                            <option value="">-- Chọn NXB --</option>
                            @foreach($publishers as $pub)
                                <option value="{{ $pub->MaNXB }}" {{ old('ma_nxb', $book->MaNXB) == $pub->MaNXB ? 'selected' : '' }}>
                                    {{ $pub->TenNXB }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Hình thức</label>
                        <select name="ma_loaisach" class="form-select">
                            <option value="">-- Chọn hình thức --</option>
                            @foreach($types as $t)
                                <option value="{{ $t->MaLoaiSach }}" {{ old('ma_loaisach', $book->MaLoaiSach) == $t->MaLoaiSach ? 'selected' : '' }}>
                                    {{ $t->TenLoaiSach }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Năm xuất bản</label>
                        <input type="number" name="nam_xuat_ban" class="form-control" value="{{ old('nam_xuat_ban', $book->NamXuatBan) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Lần tái bản</label>
                        <input type="number" name="lan_tai_ban" class="form-control" value="{{ old('lan_tai_ban', $book->LanTaiBan ?? 1) }}" min="1">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Mô tả tóm tắt</label>
                    <textarea name="mo_ta" class="form-control" rows="5">{{ old('mo_ta', $book->MoTa) }}</textarea>
                </div>
            </div>

            <!-- Cột phải: Ảnh bìa -->
            <div class="col-lg-4">
                <div class="p-3 bg-light rounded-4 border">
                    <h6 class="fw-bold text-dark mb-3">Hình Ảnh Bìa Sách</h6>

                    <div class="mb-3 text-center">
                        <img id="imagePreview" src="{{ $book->anh_bia_url }}" alt="Preview" class="img-fluid rounded shadow-sm" style="max-height: 250px; object-fit: cover;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Thay ảnh từ máy tính (Upload):</label>
                        <input type="file" name="anh_bia_file" class="form-control form-control-sm @error('anh_bia_file') is-invalid @enderror" accept="image/*" onchange="previewFile(this)">
                        @error('anh_bia_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Hoặc đổi URL ảnh:</label>
                        <input id="bookCoverUrlInput" type="url" name="anh_bia_url" class="form-control form-control-sm" placeholder="https://..." value="{{ old('anh_bia_url', $book->AnhBia) }}" oninput="previewUrl(this.value)">
                    </div>

                    <button id="googleBooksSearchButton" type="button" class="btn btn-outline-primary w-100">
                        <i class="fa-brands fa-google me-1"></i>Tìm ảnh và thông tin trên Google Books
                    </button>
                    <p class="form-text mb-2">Kết quả chỉ điền vào biểu mẫu khi bạn chọn; cần bấm “Lưu Cập Nhật” để lưu sách.</p>
                    <div id="googleBooksSearchStatus" class="small mb-2" role="status" aria-live="polite"></div>
                    <div id="googleBooksSearchResults" class="d-grid gap-2"></div>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold shadow-sm">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Lưu Cập Nhật
                    </button>
                    <a href="{{ route('admin.books.index') }}" class="btn btn-outline-secondary rounded-pill">Hủy bỏ</a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    const bookTitleInput = document.getElementById('bookTitleInput');
    const bookAuthorSelect = document.getElementById('bookAuthorSelect');
    const bookCoverUrlInput = document.getElementById('bookCoverUrlInput');
    const googleBooksSearchButton = document.getElementById('googleBooksSearchButton');
    const googleBooksSearchStatus = document.getElementById('googleBooksSearchStatus');
    const googleBooksSearchResults = document.getElementById('googleBooksSearchResults');
    const googleBooksSearchUrl = @json(route('admin.books.googleBooks', $book->MaSach));

    function previewFile(input) {
        if (input.files && input.files[0]) {
            let reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('imagePreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    function previewUrl(url) {
        if (url && url.startsWith('http')) {
            document.getElementById('imagePreview').src = url;
        }
    }

    googleBooksSearchButton.addEventListener('click', async function() {
        const title = bookTitleInput.value.trim();
        const author = bookAuthorSelect.value
            ? bookAuthorSelect.selectedOptions[0].textContent.trim()
            : '';
        googleBooksSearchResults.replaceChildren();

        if (title.length < 2) {
            googleBooksSearchStatus.textContent = 'Nhập tên sách trước khi tìm.';
            return;
        }

        googleBooksSearchButton.disabled = true;
        googleBooksSearchStatus.textContent = 'Đang tìm trên Google Books...';

        try {
            const params = new URLSearchParams({ q: title, author: author });
            const response = await fetch(`${googleBooksSearchUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' }
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Không thể tìm sách trên Google Books.');
            }
            if (!Array.isArray(payload.results)) {
                throw new Error('Google Books trả về dữ liệu không hợp lệ.');
            }
            if (payload.results.length === 0) {
                googleBooksSearchStatus.textContent = 'Không tìm thấy kết quả phù hợp.';
                return;
            }

            googleBooksSearchStatus.textContent = `Tìm thấy ${payload.results.length} kết quả. Hãy kiểm tra kỹ trước khi chọn.`;
            payload.results.forEach(function(result) {
                const card = document.createElement('div');
                card.className = 'card';

                const body = document.createElement('div');
                body.className = 'card-body p-2 d-flex gap-2';

                if (result.thumbnail_url) {
                    const image = document.createElement('img');
                    image.src = result.thumbnail_url;
                    image.alt = `Bìa sách ${result.title}`;
                    image.loading = 'lazy';
                    image.className = 'rounded border';
                    image.style.width = '56px';
                    image.style.height = '78px';
                    image.style.objectFit = 'cover';
                    body.appendChild(image);
                }

                const details = document.createElement('div');
                details.className = 'small flex-grow-1';

                const titleElement = document.createElement('strong');
                titleElement.className = 'd-block';
                titleElement.textContent = result.title;
                details.appendChild(titleElement);

                const metadata = [
                    result.authors?.join(', '),
                    result.publisher,
                    result.published_date,
                    result.isbn_13 ? `ISBN-13: ${result.isbn_13}` : ''
                ].filter(Boolean).join(' · ');
                const metadataElement = document.createElement('div');
                metadataElement.className = 'text-muted mt-1';
                metadataElement.textContent = metadata || 'Google Books không có thêm thông tin.';
                details.appendChild(metadataElement);

                if (result.preview_url) {
                    const previewLink = document.createElement('a');
                    previewLink.href = result.preview_url;
                    previewLink.target = '_blank';
                    previewLink.rel = 'noopener noreferrer';
                    previewLink.textContent = 'Xem trên Google Books';
                    previewLink.className = 'd-inline-block mt-1';
                    details.appendChild(previewLink);
                }

                const selectButton = document.createElement('button');
                selectButton.type = 'button';
                selectButton.className = 'btn btn-sm btn-outline-success align-self-start text-nowrap';
                selectButton.textContent = 'Chọn';
                selectButton.addEventListener('click', function() {
                    bookTitleInput.value = result.title;
                    if (result.thumbnail_url) {
                        document.querySelector('input[name="anh_bia_file"]').value = '';
                        bookCoverUrlInput.value = result.thumbnail_url;
                        previewUrl(result.thumbnail_url);
                    }
                    googleBooksSearchStatus.textContent = 'Đã điền kết quả vào biểu mẫu. Bấm “Lưu Cập Nhật” để lưu.';
                });
                details.appendChild(selectButton);

                body.appendChild(details);
                card.appendChild(body);
                googleBooksSearchResults.appendChild(card);
            });
        } catch (error) {
            googleBooksSearchStatus.textContent = error instanceof Error
                ? error.message
                : 'Không thể tìm sách trên Google Books.';
        } finally {
            googleBooksSearchButton.disabled = false;
        }
    });
</script>
@endsection
