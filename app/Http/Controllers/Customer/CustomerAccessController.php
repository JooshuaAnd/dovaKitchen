<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

// Controller alur masuk pelanggan tanpa password (via nomor WhatsApp atau Magic Link email CRM).
class CustomerAccessController extends Controller
{
    // [GET] /order/start (customer-access.start): tampilkan halaman input nomor WhatsApp -> Customer/Access/Start.vue
    public function start(Request $request)
    {
        return Inertia::render('Customer/Access/Start');
    }

    // [POST] /order/access (customer-access.identify): cek apakah nomor WhatsApp sudah terdaftar di tabel 'users'.
    // - Jika sudah ada -> langsung login otomatis dan masuk ke [GET] /catalog
    // - Jika belum ada -> simpan nomor di session, lalu arahkan ke form pendaftaran (/order/access/register)
    public function identify(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = User::normalizePhone($validated['phone']);

        if (!$phone || strlen($phone) < 10 || strlen($phone) > 15) {
            return back()->withErrors([
                'phone' => 'Masukkan nomor WhatsApp yang valid.',
            ]);
        }

        $user = User::where('phone', $phone)->where('is_admin', false)->first();

        if (!$user && str_starts_with($phone, '62')) {
            $user = User::where('phone', '0' . substr($phone, 2))->where('is_admin', false)->first();
        }

        if ($user) {
            return $this->loginCustomer($request, $user, 'catalog');
        }

        $request->session()->put('customer_access_phone', $phone);

        return redirect()->route('customer-access.register');
    }

    // [GET] /order/access/register (customer-access.register.form):
    // Menampilkan form lengkapi profil (nama, tanggal lahir, email) -> Customer/Access/Register.vue
    public function registerForm(Request $request)
    {
        if (!$request->session()->has('customer_access_phone')) {
            return redirect()->route('customer-access.start');
        }

        return Inertia::render('Customer/Access/Register', [
            'phone' => $request->session()->get('customer_access_phone'),
        ]);
    }

    // [POST] /order/access/register (customer-access.register):
    // Menyimpan akun pelanggan baru ke tabel 'users', mengirim email welcome campaign (RfmService),
    // lalu login otomatis dan mengarahkan ke halaman onboarding alergi (/dietary-setup).
    public function register(Request $request)
    {
        $phone = $request->session()->get('customer_access_phone');

        if (!$phone) {
            return redirect()->route('customer-access.start');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'date_of_birth.required' => 'Tanggal lahir wajib diisi.',
            'date_of_birth.before' => 'Tanggal lahir harus sebelum hari ini.',
            'email.required' => 'Alamat email wajib diisi untuk pendaftaran pelanggan baru.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar. Silakan gunakan email lain.',
        ]);

        if (User::where('phone', $phone)->exists()) {
            $request->session()->forget('customer_access_phone');

            return redirect()->route('customer-access.start')->withErrors([
                'phone' => 'Nomor WhatsApp sudah terdaftar. Silakan ulangi dari portal umum.',
            ]);
        }

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $phone,
            'date_of_birth' => $validated['date_of_birth'],
            'email' => $validated['email'],
            'password' => null,
        ]);

        if (!empty($user->email)) {
            app(\App\Services\RfmService::class)->sendAutomatedWelcomeCampaign($user);
        }

        return $this->loginCustomer($request, $user, 'dietary-setup');
    }

    // [GET] /access/magic-login (customer-access.magic-login):
    // Login instan via tautan bertanda tangan digital (signed URL) dari email kampanye CRM,
    // sekaligus otomatis menyimpan kode voucher promo (jika ada di query ?voucher=...) ke session.
    public function magicLogin(Request $request)
    {
        $isValid = $request->hasValidSignature();

        // Fallback: periksa validitas signature terhadap APP_URL atau quicktunnel jika proxy/tunnel mengubah scheme/host
        if (!$isValid) {
            $candidateUrls = array_filter([
                rtrim(config('app.url'), '/'),
            ]);

            try {
                $ctx = stream_context_create(['http' => ['timeout' => 0.4]]);
                $tunnelJson = @file_get_contents('http://127.0.0.1:20241/quicktunnel', false, $ctx);
                if ($tunnelJson) {
                    $tunnelData = json_decode($tunnelJson, true);
                    if (!empty($tunnelData['hostname'])) {
                        $candidateUrls[] = 'https://' . $tunnelData['hostname'];
                    }
                }
            } catch (\Throwable $e) {}

            foreach ($candidateUrls as $baseUrl) {
                $altRequest = Request::create($baseUrl . $request->getRequestUri(), 'GET', [], [], [], $request->server->all());
                if ($altRequest->hasValidSignature()) {
                    $isValid = true;
                    break;
                }
            }
        }

        if (!$isValid) {
            return redirect()->route('customer-access.start')->withErrors([
                'phone' => 'Tautan masuk otomatis tidak valid atau telah kedaluwarsa. Silakan masuk dengan nomor WhatsApp Anda.'
            ]);
        }

        $userId = $request->query('user');
        $user = User::where('id', $userId)->where('is_admin', false)->first();

        if (!$user) {
            return redirect()->route('customer-access.start')->withErrors([
                'phone' => 'Akun pelanggan tidak ditemukan.'
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('customer_access_phone');

        $voucher = $request->query('voucher');
        if ($voucher) {
            $request->session()->put('auto_claimed_voucher', $voucher);
        }

        return redirect()->route('catalog')->with('success', "Halo {$user->name}, Anda berhasil masuk otomatis dari email!");
    }

    // Helper internal: login-kan user ke sesi Laravel, regenerasi session ID, dan redirect ke route tujuan
    private function loginCustomer(Request $request, User $user, string $route)
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('customer_access_phone');

        return redirect()->route($route);
    }
}
