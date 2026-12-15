<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProfileController extends Controller
{
    // 1. MENAMPILKAN HALAMAN PROFIL KUSTOMER
    // Dipanggil oleh: Route [GET] /profile (name: profile.edit) -> merender Customer/Profile/Edit.vue
    public function edit(Request $request)
    {
        // Membuka halaman Vue (Customer/Profile/Edit) 
        // Mengirimkan data profil customer yang sedang login.
        return Inertia::render('Customer/Profile/Edit', [
            'user' => $request->user(),
        ]);
    }

    // 2. MEMPERBARUI DATA INFORMASI PROFIL
    // Dipanggil oleh: Route [PUT] /profile (name: profile.update) dari form di Customer/Profile/Edit.vue
    // Jika user baru mengisi email untuk pertama kali, otomatis memicu Welcome Campaign via RfmService.
    public function update(Request $request)
    {
        // Mengambil objek model pengguna yang sedang aktif (login)
        $user = $request->user();

        // Melakukan validasi input dari formulir edit profil
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
        ]);

        $hadNoEmail = empty($user->email);

        // Mengisi objek pengguna dengan data baru yang sudah divalidasi
        $user->fill($validated);
        // Menyimpan pembaruan tersebut secara permanen ke database
        $user->save();

        if ($hadNoEmail && !empty($user->email)) {
            app(\App\Services\RfmService::class)->sendAutomatedWelcomeCampaign($user);
        }

        // Mengembalikan pengguna ke halaman profil lagi dengan membawa pesan berhasil
        return back()->with('success', 'Profile updated successfully.');
    }

}
