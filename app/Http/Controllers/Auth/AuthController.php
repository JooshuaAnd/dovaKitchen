<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // 1. PROSES LOGIN ADMIN
    // Dipanggil oleh: Route [POST] /login (name: login.post) dari form di Auth/Login.vue
    // Tujuan: Mencocokkan email & password, lalu memastikan user berstatus admin (is_admin = true)
    public function login(Request $request)
    {
        // Memvalidasi input email dan password yang dikirim dari form login
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // Mencoba mencocokkan kredensial dengan data di tabel 'users' (proses otentikasi)
        if (Auth::attempt($credentials)) {
            // Cek hak akses: hanya akun dengan is_admin = true yang boleh masuk ke Dashboard Admin
            if (auth()->user()->is_admin) {
                // Jika berhasil, buat ulang session untuk mencegah serangan Session Fixation
                $request->session()->regenerate();

                // Redirect ke [GET] /admin (admin.dashboard -> DashboardController@index)
                return redirect()->route('admin.dashboard');
            }

            // Jika ternyata akun pelanggan mencoba login di form admin, langsung logout & tolak
            Auth::logout();

            session()->flash('error', 'Akun ini tidak memiliki akses administrator.');

            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak memiliki akses administrator.',
            ]);
        }

        session()->flash('error', 'Email atau kata sandi yang Anda masukkan salah. Silakan periksa kembali.');

        // Jika kredensial salah (email tidak ditemukan atau password tidak cocok), lemparkan error validasi
        throw ValidationException::withMessages([
            'email' => 'Email atau kata sandi yang Anda masukkan salah. Silakan periksa kembali.',
        ]);
    }

    // 2. PROSES KELUAR (LOGOUT) DARI SISTEM
    // Dipanggil oleh: Route [GET/POST] /logout (name: logout) dari AdminLayout.vue atau CustomerLayout.vue
    public function logout(Request $request)
    {
        // Menghapus sesi otentikasi pengguna saat ini
        Auth::logout();

        // Mengosongkan data sesi sepenuhnya untuk memastikan keamanan
        $request->session()->invalidate();
        
        // Memperbarui token CSRF (mencegah eksploitasi pada token sesi yang sudah tidak aktif)
        $request->session()->regenerateToken();

        // Mengembalikan pengguna ke halaman utama (Landing Page)
        return redirect()->route('home');
    }
}
