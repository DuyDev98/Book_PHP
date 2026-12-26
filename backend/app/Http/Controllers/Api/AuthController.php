<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KhachHang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Đăng ký tài khoản khách hàng mới
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'Username' => 'required|string|min:3|max:50|unique:user,Username',
            'PassWord' => 'required|string|min:6',
            'HoTen' => 'required|string|max:100',
            'Email' => 'nullable|email|max:100',
            'SDienThoai' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-\s]{9,15}$/'],
            'DiaChi' => 'nullable|string|max:255',
        ], [
            'Username.required' => 'Vui lòng nhập tên đăng nhập.',
            'Username.min' => 'Tên đăng nhập phải có ít nhất 3 ký tự.',
            'Username.unique' => 'Tên đăng nhập đã tồn tại trong hệ thống.',
            'PassWord.required' => 'Vui lòng nhập mật khẩu.',
            'PassWord.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'HoTen.required' => 'Vui lòng nhập họ và tên.',
            'SDienThoai.regex' => 'Số điện thoại không đúng định dạng.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request) {
                $user = User::create([
                    'Username' => trim($request->Username),
                    'PassWord' => Hash::make($request->PassWord),
                    'VaiTro' => 'customer',
                ]);

                $khachHang = KhachHang::create([
                    'Username' => $user->Username,
                    'HoTen' => trim($request->HoTen),
                    'Email' => $request->Email ? strtolower(trim($request->Email)) : null,
                    'SDienThoai' => $request->SDienThoai ? trim($request->SDienThoai) : null,
                    'DiaChi' => $request->DiaChi ? trim($request->DiaChi) : null,
                ]);

                $token = $user->createToken('auth_token')->plainTextToken;

                return response()->json([
                    'success' => true,
                    'message' => 'Đăng ký tài khoản thành công!',
                    'data' => [
                        'user' => $user,
                        'khachHang' => $khachHang,
                        'token' => $token,
                        'role' => $user->VaiTro,
                    ],
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi đăng ký tài khoản: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Đăng nhập hệ thống (User / Admin)
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'Username' => 'required|string',
            'PassWord' => 'required|string',
        ], [
            'Username.required' => 'Vui lòng nhập tên đăng nhập.',
            'PassWord.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng điền đầy đủ thông tin đăng nhập.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::with('khachHang')->where('Username', $request->Username)->first();

        if (! $user || ! Hash::check($request->PassWord, $user->PassWord)) {
            return response()->json([
                'success' => false,
                'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác.',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Đăng nhập thành công!',
            'data' => [
                'user' => $user,
                'khachHang' => $user->khachHang,
                'token' => $token,
                'role' => $user->VaiTro,
            ],
        ], 200);
    }

    /**
     * Đăng nhập / Đăng ký tự động qua Google (Firebase Authentication)
     * Bắt buộc xác thực idToken thật với Firebase Identity Toolkit hoặc Google OAuth2
     */
    public function googleLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'idToken' => 'required|string',
            'email' => 'nullable|email',
            'name' => 'nullable|string',
        ], [
            'idToken.required' => 'Thiếu mã xác thực bảo mật (idToken) từ Google Firebase.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu xác thực Google không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $verifiedEmail = null;
        $verifiedName = null;

        // 1. Xác thực chuẩn Firebase ID Token qua Google Identity Toolkit API
        $firebaseApiKey = config('services.firebase.api_key');

        if ($firebaseApiKey) {
            try {
                $firebaseRes = Http::timeout(8)->post(
                    "https://identitytoolkit.googleapis.com/v1/accounts:lookup?key={$firebaseApiKey}",
                    ['idToken' => $request->idToken]
                );

                if ($firebaseRes->successful()) {
                    $users = $firebaseRes->json('users');
                    if (! empty($users[0]['email'])) {
                        $verifiedEmail = strtolower(trim($users[0]['email']));
                        $verifiedName = $users[0]['displayName'] ?? null;
                    }
                } else {
                    Log::warning('Firebase accounts:lookup failed', [
                        'status' => $firebaseRes->status(),
                        'error' => $firebaseRes->json('error.message') ?? $firebaseRes->body(),
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Firebase accounts:lookup error: '.$e->getMessage());
            }
        }

        // 2. Fallback kiểm tra nếu client gửi Google OAuth2 ID Token thuần
        if (! $verifiedEmail) {
            try {
                $oauthRes = Http::timeout(5)->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $request->idToken,
                ]);
                if ($oauthRes->successful() && ! empty($oauthRes->json('email'))) {
                    $verifiedEmail = strtolower(trim($oauthRes->json('email')));
                    $verifiedName = $oauthRes->json('name') ?? null;
                } else {
                    Log::warning('Google oauth2 tokeninfo failed', [
                        'status' => $oauthRes->status(),
                        'error' => $oauthRes->json('error_description') ?? $oauthRes->json('error'),
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Google oauth2 tokeninfo error: '.$e->getMessage());
            }
        }

        if (! $verifiedEmail) {
            return response()->json([
                'success' => false,
                'message' => 'Token đăng nhập Google không hợp lệ hoặc đã hết hạn. Vui lòng đăng nhập lại.',
            ], 401);
        }

        $name = mb_substr(trim($verifiedName ?: $request->name ?: explode('@', $verifiedEmail)[0]), 0, 100);

        try {
            return DB::transaction(function () use ($verifiedEmail, $name) {
                $khachHang = KhachHang::where('Email', $verifiedEmail)->first();
                $user = null;

                if ($khachHang) {
                    $user = User::where('Username', $khachHang->Username)->first();
                }

                if (! $user) {
                    $baseUsername = preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $verifiedEmail)[0]);
                    if (empty($baseUsername)) {
                        $baseUsername = 'google_user';
                    }
                    $baseUsername = substr($baseUsername, 0, 35);
                    $username = $baseUsername;
                    $counter = 1;

                    while (User::where('Username', $username)->exists()) {
                        $username = $baseUsername.'_'.$counter;
                        $counter++;
                    }

                    $user = User::create([
                        'Username' => $username,
                        'PassWord' => Hash::make(Str::random(32)),
                        'VaiTro' => 'customer',
                    ]);

                    if (! $khachHang) {
                        $khachHang = KhachHang::create([
                            'Username' => $user->Username,
                            'HoTen' => $name,
                            'Email' => $verifiedEmail,
                            'SDienThoai' => null,
                            'DiaChi' => null,
                        ]);
                    } else {
                        $khachHang->Username = $user->Username;
                        $khachHang->save();
                    }
                }

                $token = $user->createToken('auth_token')->plainTextToken;

                return response()->json([
                    'success' => true,
                    'message' => 'Đăng nhập Google thành công!',
                    'data' => [
                        'user' => $user,
                        'khachHang' => $khachHang ?: $user->khachHang,
                        'token' => $token,
                        'role' => $user->VaiTro,
                    ],
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi xử lý đăng nhập Google: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy thông tin user hiện tại qua Token
     */
    public function me(Request $request)
    {
        $user = $request->user()->load('khachHang');

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'khachHang' => $user->khachHang,
            ],
        ]);
    }

    /**
     * Cập nhật thông tin cá nhân khách hàng
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'HoTen' => 'required|string|max:100',
            'Email' => 'nullable|email|max:100',
            'SDienThoai' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-\s]{9,15}$/'],
            'DiaChi' => 'nullable|string|max:255',
        ], [
            'HoTen.required' => 'Vui lòng nhập họ và tên.',
            'Email.email' => 'Địa chỉ email không đúng định dạng.',
            'SDienThoai.regex' => 'Số điện thoại không đúng định dạng (9-15 chữ số).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $khachHang = $user->khachHang;
        if (! $khachHang) {
            $khachHang = KhachHang::create([
                'Username' => $user->Username,
                'HoTen' => trim($request->HoTen),
                'Email' => $request->Email ? strtolower(trim($request->Email)) : null,
                'SDienThoai' => $request->SDienThoai ? trim($request->SDienThoai) : null,
                'DiaChi' => $request->DiaChi ? trim($request->DiaChi) : null,
            ]);
        } else {
            $khachHang->update([
                'HoTen' => trim($request->HoTen),
                'Email' => $request->Email ? strtolower(trim($request->Email)) : null,
                'SDienThoai' => $request->SDienThoai ? trim($request->SDienThoai) : null,
                'DiaChi' => $request->DiaChi ? trim($request->DiaChi) : null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thông tin thành công!',
            'data' => $khachHang,
        ]);
    }

    /**
     * Đổi mật khẩu tài khoản đang đăng nhập
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'new_password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        if (! Hash::check($request->current_password, $user->PassWord)) {
            return response()->json([
                'success' => false,
                'message' => 'Mật khẩu hiện tại không chính xác.',
            ], 400);
        }

        if (Hash::check($request->new_password, $user->PassWord)) {
            return response()->json([
                'success' => false,
                'message' => 'Mật khẩu mới không được trùng với mật khẩu hiện tại.',
            ], 400);
        }

        $user->PassWord = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Đổi mật khẩu thành công!',
        ]);
    }

    /**
     * Đăng xuất & hủy token
     */
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Đăng xuất thành công!',
        ]);
    }
}
