/**
 * Bookstore Common Utilities, XSS Sanitizer, Wishlist & Global Auth Helpers
 */

window.wishlistSet = new Set();

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatMoney(amount) {
    const num = Number(amount);
    if (amount === null || amount === undefined || isNaN(num)) return '0 đ';
    return new Intl.NumberFormat('vi-VN').format(Math.round(num)) + ' đ';
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    if (isNaN(d.getTime())) return String(dateStr);
    return d.toLocaleString('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function renderStarsHtml(rating) {
    const val = Math.max(0, Math.min(5, Number(rating) || 0));
    if (val === 0) {
        return '<span class="text-warning">★★★★★</span>';
    }
    const full = Math.floor(val);
    const half = (val - full) >= 0.5 ? 1 : 0;
    const empty = 5 - full - half;
    let html = '';
    for (let i = 0; i < full; i++) html += '<i class="bi bi-star-fill text-warning"></i>';
    if (half) html += '<i class="bi bi-star-half text-warning"></i>';
    for (let i = 0; i < empty; i++) html += '<i class="bi bi-star text-warning"></i>';
    return html;
}

function showToast(message, type = 'success') {
    if (typeof Swal !== 'undefined') {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });
        Toast.fire({
            icon: type,
            title: message
        });
    } else {
        alert(message);
    }
}

// Cập nhật số lượng giỏ hàng trên header badge
async function updateCartCount() {
    const badge = document.getElementById('cartBadge');
    if (!badge) return;

    if (!api.getToken()) {
        badge.textContent = '0';
        return;
    }

    try {
        const res = await api.get('/cart');
        if (res.success && res.data) {
            badge.textContent = res.data.total_items || 0;
        }
    } catch (e) {
        badge.textContent = '0';
    }
}

// Đồng bộ danh sách Yêu thích (Wishlist)
async function syncWishlistState() {
    const badge = document.getElementById('wishlistBadge');
    if (!api.getToken()) {
        window.wishlistSet = new Set();
        if (badge) badge.textContent = '0';
        refreshWishlistButtons();
        return;
    }

    try {
        const res = await api.get('/wishlist');
        if (res.success && res.data && Array.isArray(res.data.ids)) {
            window.wishlistSet = new Set(res.data.ids.map(Number));
            if (badge) badge.textContent = window.wishlistSet.size;
            refreshWishlistButtons();
        }
    } catch (e) {
        if (badge) badge.textContent = '0';
    }
}

function refreshWishlistButtons() {
    document.querySelectorAll('.btn-wishlist-heart[data-book-id]').forEach(btn => {
        const id = Number(btn.getAttribute('data-book-id'));
        const liked = window.wishlistSet.has(id);
        btn.classList.toggle('active', liked);
        btn.innerHTML = `<i class="bi ${liked ? 'bi-heart-fill' : 'bi-heart'}"></i>`;
        btn.title = liked ? 'Bỏ khỏi yêu thích' : 'Lưu vào yêu thích';
    });
}

async function toggleWishlistBook(maSach, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }

    if (!api.getToken()) {
        Swal.fire({
            icon: 'info',
            title: 'Đăng nhập để lưu sách yêu thích',
            text: 'Tủ sách yêu thích sẽ được lưu trữ theo tài khoản của bạn.',
            confirmButtonText: 'Đăng nhập ngay',
            showCancelButton: true,
            cancelButtonText: 'Để sau',
            confirmButtonColor: '#2563eb'
        }).then(r => {
            if (r.isConfirmed) window.location.href = '/login.html';
        });
        return;
    }

    try {
        const res = await api.post('/wishlist/toggle', { MaSach: Number(maSach) });
        if (res.success && res.data) {
            window.wishlistSet = new Set((res.data.ids || []).map(Number));
            const badge = document.getElementById('wishlistBadge');
            if (badge) badge.textContent = window.wishlistSet.size;
            refreshWishlistButtons();
            showToast(res.message, res.data.liked ? 'success' : 'info');
            if (typeof window.onWishlistChanged === 'function') {
                window.onWishlistChanged();
            }
        }
    } catch (err) {
        showToast(err.message || 'Không thể cập nhật yêu thích', 'error');
    }
}

/**
 * Render thẻ sách chuẩn Thương Mại Điện Tử (XSS-safe, tồn kho thật, sao thật, nút Yêu thích)
 */
function buildBookCardHtml(book, options = {}) {
    const isFlashSale = Boolean(options.isFlashSale);
    const colClass = options.colClass || 'col-6 col-md-4 col-lg-3';

    const hasSale = Boolean(book.IsSale && book.GiaSale !== null && Number(book.GiaSale) > 0);
    const currentPrice = hasSale ? Number(book.GiaSale) : Number(book.GiaBan);
    const originalPrice = hasSale ? `<span class="price-original">${formatMoney(book.GiaBan)}</span>` : '';
    const discountPercent = Number(book.PhanTramGiamGia) || (hasSale && Number(book.GiaBan) > 0 ? Math.round((1 - currentPrice / Number(book.GiaBan)) * 100) : 0);
    const saleBadge = (discountPercent > 0) ? `<div class="badge-discount-tag">-${discountPercent}%</div>` : '';
    const freeshipBadge = (currentPrice >= 250000) ? `<div class="badge-freeship-tag" style="right: 52px;"><i class="bi bi-truck me-1"></i>Freeship</div>` : '';

    const stock = Number(book.SoLuongTon) || 0;
    const inStock = stock > 0;
    const outOfStockOverlay = !inStock
        ? `<span class="badge bg-dark bg-opacity-75 position-absolute bottom-0 start-50 translate-middle-x mb-2 px-3 py-1 rounded-pill" style="z-index:2; font-size:0.75rem;">Tạm hết hàng</span>`
        : '';

    const authorName = escapeHtml((book.tac_gia && book.tac_gia.TenTG) ? book.tac_gia.TenTG : 'Tác giả tuyển chọn');
    const categoryName = escapeHtml((book.danh_muc && book.danh_muc.TenDanhMuc) ? book.danh_muc.TenDanhMuc : 'Sách Chọn Lọc');
    const safeTitle = escapeHtml(book.TenSach || 'Sách');
    const imgUrl = escapeHtml(book.AnhBia || 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=500&q=80');

    const reviewsCount = Number(book.reviews_count) || 0;
    const avgRating = reviewsCount > 0 ? Number(book.avg_rating || 5).toFixed(1) : null;
    const totalSold = Number(book.total_sold) || 0;

    let ratingRowHtml = '';
    if (reviewsCount > 0 || totalSold > 0) {
        const starPart = reviewsCount > 0
            ? `<span class="d-inline-flex align-items-center gap-1">${renderStarsHtml(avgRating)} <strong class="text-dark">${avgRating}</strong> (${reviewsCount})</span>`
            : '';
        const soldPart = totalSold > 0 ? `<span class="book-sold-count">${reviewsCount > 0 ? '· ' : ''}Đã bán ${totalSold}</span>` : '';
        ratingRowHtml = `<div class="book-rating-wrap flex-wrap">${starPart} ${soldPart}</div>`;
    } else {
        ratingRowHtml = `<div class="book-rating-wrap"><span class="text-muted">Chưa có đánh giá</span></div>`;
    }

    let flashStockHtml = '';
    if (isFlashSale) {
        const totalQty = totalSold + stock;
        const percent = !inStock ? 100 : (totalQty > 0 ? Math.min(95, Math.max(12, Math.round((totalSold / totalQty) * 100))) : 15);
        flashStockHtml = `
            <div class="flash-stock-progress">
                <div class="flash-progress-bar-bg">
                    <div class="flash-progress-bar-fill" style="width: ${percent}%;"></div>
                </div>
                <div class="flash-stock-text">
                    <span>Đã bán ${totalSold}</span>
                    <span>${inStock ? `Còn ${stock} cuốn` : 'Hết hàng'}</span>
                </div>
            </div>
        `;
    }

    const isLiked = window.wishlistSet.has(Number(book.MaSach));
    const heartBtn = `
        <button type="button" class="btn-wishlist-heart ${isLiked ? 'active' : ''}" data-book-id="${book.MaSach}" onclick="toggleWishlistBook(${book.MaSach}, event)" title="${isLiked ? 'Bỏ khỏi yêu thích' : 'Lưu vào yêu thích'}">
            <i class="bi ${isLiked ? 'bi-heart-fill' : 'bi-heart'}"></i>
        </button>
    `;

    const actionBtn = inStock
        ? `<button class="btn-quick-add" onclick="quickAddToCart(${book.MaSach})">
               <i class="bi bi-cart-plus"></i> Thêm vào giỏ
           </button>`
        : `<button class="btn-quick-add disabled opacity-50" disabled style="cursor: not-allowed; background: #f1f5f9;">
               <i class="bi bi-slash-circle"></i> Tạm hết hàng
           </button>`;

    return `
        <div class="${colClass}">
            <div class="book-card">
                <div class="book-img-wrapper">
                    ${saleBadge}
                    ${freeshipBadge}
                    ${heartBtn}
                    ${outOfStockOverlay}
                    <a href="/book-detail.html?id=${book.MaSach}" class="d-flex align-items-center justify-content-center h-100 w-100">
                        <img src="${imgUrl}" alt="${safeTitle}" onerror="this.src='https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=500&q=80'">
                    </a>
                </div>
                <div class="book-card-body">
                    <div>
                        <span class="book-category-label">${categoryName}</span>
                        <h6 class="mb-1">
                            <a href="/book-detail.html?id=${book.MaSach}" class="book-title" title="${safeTitle}">
                                ${safeTitle}
                            </a>
                        </h6>
                        <div class="book-author">${authorName}</div>
                        ${ratingRowHtml}
                    </div>
                    <div>
                        ${flashStockHtml}
                        <div class="book-price-row">
                            <span class="price-current">${formatMoney(currentPrice)}</span>
                            ${originalPrice}
                        </div>
                        ${actionBtn}
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Cập nhật trạng thái người dùng đăng nhập trên Navbar
function updateNavbarAuth() {
    const navAuth = document.getElementById('navbarAuth');
    if (!navAuth) return;

    const user = api.getUser();
    const token = api.getToken();

    if (token && user) {
        const role = (localStorage.getItem('bookstore_role') || 'customer').toLowerCase();
        const isAdmin = (role === 'admin');
        const safeUsername = escapeHtml(user.Username || 'U');
        const adminItem = isAdmin
            ? `<li><a class="dropdown-item text-danger fw-bold" href="/admin/index.html"><i class="bi bi-speedometer2 me-2"></i>Trang Quản Trị Admin</a></li><li><hr class="dropdown-divider"></li>`
            : '';

        navAuth.innerHTML = `
            <div class="dropdown">
                <button class="btn btn-outline-light dropdown-toggle d-flex align-items-center gap-2 px-3 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.86rem; font-weight: 600;">
                    <div style="width: 24px; height: 24px; border-radius: 50%; background: #1b4332; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 0.72rem; font-weight: 700;">
                        ${safeUsername.charAt(0).toUpperCase()}
                    </div>
                    <span>${safeUsername}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3 mt-2" style="min-width: 220px; font-size: 0.9rem;">
                    <li class="px-3 py-2 border-bottom bg-light rounded-top">
                        <small class="text-muted d-block" style="font-size: 0.75rem;">Xin chào,</small>
                        <strong class="text-dark">${safeUsername}</strong>
                        ${isAdmin ? '<span class="badge bg-danger ms-1" style="font-size: 0.65rem;">ADMIN</span>' : ''}
                    </li>
                    ${adminItem}
                    <li><a class="dropdown-item py-2" href="/profile.html"><i class="bi bi-person me-2 text-primary"></i>Hồ sơ & Đổi mật khẩu</a></li>
                    <li><a class="dropdown-item py-2" href="/wishlist.html"><i class="bi bi-heart me-2 text-danger"></i>Tủ sách yêu thích</a></li>
                    <li><a class="dropdown-item py-2" href="/orders.html"><i class="bi bi-bag-check me-2 text-success"></i>Lịch sử đơn hàng</a></li>
                    <li><a class="dropdown-item py-2" href="/cart.html"><i class="bi bi-cart3 me-2 text-warning"></i>Giỏ hàng của tôi</a></li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><button class="dropdown-item py-2 text-danger fw-semibold" onclick="logout()"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</button></li>
                </ul>
            </div>
        `;
    } else {
        navAuth.innerHTML = `
            <div class="d-flex align-items-center gap-2">
                <a href="/login.html" class="btn btn-outline-light btn-sm rounded-pill px-3 py-2 fw-semibold text-nowrap" style="font-size: 0.85rem;">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập
                </a>
                <a href="/login.html?tab=register" class="btn btn-warning btn-sm text-dark fw-bold rounded-pill px-3 py-2 text-nowrap" style="font-size: 0.85rem;">
                    <i class="bi bi-person-plus me-1"></i>Đăng ký
                </a>
            </div>
        `;
    }
}

/**
 * Bảo vệ toàn bộ các trang /admin/*.html & đồng bộ Sidebar + Topbar
 */
function ensureAdminPageSecurity() {
    if (!window.location.pathname.includes('/admin/')) return true;

    const role = (localStorage.getItem('bookstore_role') || '').toLowerCase();
    if (!api.getToken() || role !== 'admin') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Quyền truy cập bị từ chối',
                text: 'Khu vực này chỉ dành cho Quản trị viên (Admin). Vui lòng đăng nhập bằng tài khoản Admin.',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                window.location.href = '/login.html';
            });
        } else {
            window.location.href = '/login.html';
        }
        return false;
    }

    const user = api.getUser();
    const adminNameEl = document.getElementById('adminUsername');
    if (adminNameEl && user) {
        adminNameEl.textContent = user.Username;
    }

    // Tự động bổ sung khối Xin chào Admin + Đăng xuất vào .admin-topbar nếu trang chưa có
    const topbar = document.querySelector('.admin-topbar');
    if (topbar && !topbar.querySelector('[onclick*="logout"]')) {
        const rightWrap = document.createElement('div');
        rightWrap.className = 'd-flex align-items-center gap-2 ms-2';
        rightWrap.innerHTML = `
            <span class="text-secondary small d-none d-md-inline">Admin: <strong class="text-dark">${escapeHtml(user ? user.Username : 'admin')}</strong></span>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="logout()" title="Đăng xuất">
                <i class="bi bi-box-arrow-right"></i>
            </button>
        `;
        // Gộp các nút bên phải topbar lại cho gọn
        const existingBtns = Array.from(topbar.children).slice(1);
        if (existingBtns.length === 1 && existingBtns[0].tagName === 'BUTTON') {
            const group = document.createElement('div');
            group.className = 'd-flex align-items-center gap-2';
            topbar.appendChild(group);
            group.appendChild(existingBtns[0]);
            group.appendChild(rightWrap);
        } else {
            topbar.appendChild(rightWrap);
        }
    }

    return true;
}

async function logout() {
    try {
        await api.post('/auth/logout', {});
    } catch (e) {
        // bỏ qua nếu lỗi kết nối
    }
    if (typeof firebase !== 'undefined' && firebase.auth) {
        try {
            firebase.auth().signOut().catch(() => {});
        } catch (e) {}
    }
    api.clearAuth();
    showToast('Đã đăng xuất tài khoản thành công!', 'info');
    setTimeout(() => {
        window.location.href = '/index.html';
    }, 500);
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.location.pathname.includes('/admin/')) {
        ensureAdminPageSecurity();
    } else {
        updateNavbarAuth();
        updateCartCount();
        syncWishlistState();
    }
});
