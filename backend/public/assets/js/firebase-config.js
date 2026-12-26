/**
 * Cấu hình Firebase Authentication cho Bookstore
 * Hỗ trợ Đăng nhập bằng Google qua Firebase
 */

// Cấu hình Firebase Project
// (Bạn có thể thay đổi cấu hình này bằng project Firebase của bạn nếu muốn)
const firebaseConfig = {
    projectId: "petcare-4759b",
    appId: "1:668771715108:web:d244f448d81c7ace3330b1",
    storageBucket: "petcare-4759b.firebasestorage.app",
    apiKey: "AIzaSyBR0nT77BWgPvgDTso42Ts3nOEsJIng7BY",
    authDomain: "petcare-4759b.firebaseapp.com",
    messagingSenderId: "668771715108",
    measurementId: "G-ME96495RCQ"
};

// Khởi tạo Firebase
if (typeof firebase !== 'undefined' && !firebase.apps.length) {
    try {
        firebase.initializeApp(firebaseConfig);
    } catch (e) {
        console.error("Firebase init error:", e);
    }
}

/**
 * Xử lý đăng nhập tài khoản Google qua Firebase Popup
 */
async function loginWithGoogle() {
    if (typeof firebase === 'undefined' || !firebase.auth) {
        showToast('Chưa nạp được thư viện Firebase SDK. Vui lòng thử lại!', 'error');
        return;
    }

    const auth = firebase.auth();
    const provider = new firebase.auth.GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });

    // Cập nhật trạng thái các nút Google trên giao diện
    const googleBtns = document.querySelectorAll('.btn-google-auth');
    googleBtns.forEach(btn => {
        btn.disabled = true;
        btn.dataset.originalHtml = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Đang mở cửa sổ Google...`;
    });

    try {
        const result = await auth.signInWithPopup(provider);
        const user = result.user;
        const idToken = await user.getIdToken();

        // Cập nhật text trạng thái
        googleBtns.forEach(btn => {
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Đang đồng bộ tài khoản...`;
        });

        // Gửi thông tin sang Laravel Backend API
        const res = await api.post('/auth/google-firebase', {
            idToken: idToken,
            email: user.email,
            name: user.displayName,
            uid: user.uid,
            photoURL: user.photoURL
        });

        if (res.success) {
            api.setAuth(res.data.user, res.data.token, res.data.role);

            Swal.fire({
                icon: 'success',
                title: 'Đăng nhập Google thành công!',
                text: `Xin chào ${res.data.khachHang ? res.data.khachHang.HoTen : res.data.user.Username}!`,
                timer: 1500,
                showConfirmButton: false
            });

            setTimeout(() => {
                if ((res.data.role || '').toLowerCase() === 'admin') {
                    window.location.href = '/admin/index.html';
                } else {
                    window.location.href = '/index.html';
                }
            }, 1200);
        } else {
            throw new Error(res.message || 'Không thể xác thực với máy chủ.');
        }
    } catch (error) {
        console.error("Lỗi đăng nhập Google Firebase:", error);

        if (error.code === 'auth/popup-closed-by-user') {
            showToast('Bạn đã đóng cửa sổ đăng nhập Google.', 'info');
        } else if (error.code === 'auth/cancelled-popup-request') {
            // popup cũ bị hủy khi mở popup mới
        } else if (error.code === 'auth/popup-blocked') {
            showToast('Trình duyệt đã chặn cửa sổ bật lên. Vui lòng cho phép popup cho trang này rồi thử lại.', 'warning');
        } else if (error.code === 'auth/operation-not-allowed') {
            showToast('Đăng nhập Google chưa được bật trên Firebase Console.', 'error');
        } else if (error.code === 'auth/network-request-failed') {
            showToast('Lỗi kết nối mạng khi đăng nhập Google. Vui lòng kiểm tra internet và thử lại.', 'error');
        } else if (error.code === 'auth/unauthorized-domain') {
            const currentHost = location.hostname;
            if (currentHost === '127.0.0.1') {
                const localhostUrl = `${location.protocol}//localhost${location.port ? ':' + location.port : ''}${location.pathname}${location.search}`;
                Swal.fire({
                    icon: 'warning',
                    title: 'Đang mở bằng 127.0.0.1',
                    html: `Firebase chưa cấp quyền cho <strong>127.0.0.1</strong>, nhưng đã cấp quyền cho <strong>localhost</strong>.<br><br>Hãy mở lại trang bằng <code>${localhostUrl}</code> để đăng nhập Google.`,
                    confirmButtonText: 'Chuyển sang localhost',
                    showCancelButton: true,
                    cancelButtonText: 'Đóng'
                }).then((r) => {
                    if (r.isConfirmed) {
                        window.location.href = localhostUrl;
                    }
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tên miền chưa được xác thực',
                    html: `Tên miền hiện tại (<strong>${currentHost}</strong>) chưa có trong danh sách <em>Authorized domains</em> của Firebase project <code>${firebaseConfig.projectId}</code>.<br><br>Hãy thêm <code>${currentHost}</code> vào <strong>Firebase Console &rarr; Authentication &rarr; Settings &rarr; Authorized domains</strong>.`
                });
            }
        } else {
            showToast(error.message || 'Đăng nhập Google thất bại.', 'error');
        }
    } finally {
        googleBtns.forEach(btn => {
            btn.disabled = false;
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        });
    }
}
