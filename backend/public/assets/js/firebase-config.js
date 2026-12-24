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
                if (res.data.role === 'admin') {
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
        } else if (error.code === 'auth/unauthorized-domain') {
            Swal.fire({
                icon: 'warning',
                title: 'Tên miền chưa được xác thực',
                html: `Tên miền hiện tại (<strong>${location.hostname}</strong>) cần được thêm vào danh sách <em>Authorized Domains</em> trong Firebase Console.<br><br>💡 Gợi ý: Hãy mở qua <code>http://localhost:3000</code> hoặc thêm <code>${location.hostname}</code> vào Firebase Authentication > Settings.`
            });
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
