<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class CustomerAccessController extends Controller
{
    public function start(Request $request)
    {
        return Inertia::render('Customer/Access/Start');
    }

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

    public function registerForm(Request $request)
    {
        if (!$request->session()->has('customer_access_phone')) {
            return redirect()->route('customer-access.start');
        }

        return Inertia::render('Customer/Access/Register', [
            'phone' => $request->session()->get('customer_access_phone'),
        ]);
    }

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

    public function magicLogin(Request $request)
    {
        $isValid = $request->hasValidSignature();

        // Fallback: periksa validitas signature terhadap APP_URL jika proxy/tunnel mengubah scheme/host
        if (!$isValid) {
            $configuredAppUrl = rtrim(config('app.url'), '/');
            if ($configuredAppUrl) {
                $altRequest = Request::create($configuredAppUrl . $request->getRequestUri(), 'GET', [], [], [], $request->server->all());
                if ($altRequest->hasValidSignature()) {
                    $isValid = true;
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

    private function loginCustomer(Request $request, User $user, string $route)
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('customer_access_phone');

        return redirect()->route($route);
    }
}
