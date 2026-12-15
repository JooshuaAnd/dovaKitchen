<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    // Dijalankan sebelum masuk ke Controller pada semua route yang memakai middleware 'is_admin' (lihat routes/web.php).
    // Tujuannya memastikan hanya user yang sudah login DAN punya kolom is_admin = true yang boleh lanjut.
    public function handle(Request $request, Closure $next): Response
    {
        // Blok pengecekan hak akses: jika belum login atau bukan admin, request langsung dihentikan dengan error 403
        if (!auth()->check() || !auth()->user()->is_admin) {
            abort(403, 'Unauthorized access.');
        }

        // Jika lolos verifikasi admin, teruskan request ke middleware berikutnya / Controller tujuan
        return $next($request);
    }
}
