<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use App\Models\User;
use App\Models\VoucherTemplate;
use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    protected RfmService $rfmService;

    public function __construct(RfmService $rfmService)
    {
        $this->rfmService = $rfmService;
    }

    // 1. MENAMPILKAN DAFTAR SEMUA PENGGUNA (KUSTOMER) BESERTA ANALISIS RFM & PREFERENSI BAHAN BAKU
    // Dipanggil oleh: Route [GET] /admin/users (name: admin.users.index) -> Admin/Users/Index.vue
    public function index()
    {
        // Mengambil seluruh user non-admin (kustomer) beserta relasi pantangan dan riwayat pesanannya
        $users = User::where('is_admin', false)
            ->with([
                'allergens',
                'vouchers' => function ($query) {
                    $query->orderBy('created_at', 'desc');
                },
                'orders' => function ($query) {
                    $query->with(['orderItems.menu.allergens'])
                          ->orderBy('created_at', 'desc');
                }
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        $analysisDate = request('date') ? Carbon::parse(request('date'))->endOfDay() : Carbon::now('Asia/Jakarta');

        // Pendelegasian perhitungan RFM, scoring, segmentasi, dan agregasi KPI ke RfmService
        $analysisResult = $this->rfmService->analyzeUsers($users, $analysisDate);

        // Mengirimkan sekumpulan data user tersebut ke halaman frontend (Vue.js) menggunakan Inertia
        return Inertia::render('Admin/Users/Index', [
            'users' => $analysisResult['users'],
            'summary' => $analysisResult['summary'],
            'voucherTemplates' => VoucherTemplate::orderBy('title')->get(),
            'allergens' => Allergen::orderBy('category')->orderBy('name')->get(),
        ]);
    }

    // 2. EXPORT DATA REKAPAN PELANGGAN RFM KE EXCEL / CSV
    // Dipanggil oleh: Route [GET] /admin/users/export (name: admin.users.export) -> mengunduh file .csv
    public function export(Request $request)
    {
        $users = User::where('is_admin', false)
            ->with([
                'allergens',
                'orders' => function ($query) {
                    $query->with(['orderItems.menu.allergens'])
                          ->orderBy('created_at', 'desc');
                }
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        $analysisDate = $request->query('date') ? Carbon::parse($request->query('date'))->endOfDay() : Carbon::now('Asia/Jakarta');
        $analysisResult = $this->rfmService->analyzeUsers($users, $analysisDate);

        $filename = 'rekapan_pelanggan_rfm_' . $analysisDate->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = [
            'No',
            'Nama Pelanggan',
            'No. Telepon',
            'Email',
            'Tanggal Bergabung',
            'Pantangan Alergi',
            'Total Pesanan',
            'Frekuensi Belanja Lunas (F)',
            'Skor F',
            'Terakhir Belanja (Hari)',
            'Keterangan Recency (R)',
            'Skor R',
            'Total Belanja Lunas (M)',
            'Rata-rata Belanja',
            'Skor M',
            'Kode RFM',
            'Total Skor RFM',
            'Segmentasi RFM',
            'Rekomendasi CRM',
        ];

        $callback = function () use ($analysisResult, $columns) {
            $output = fopen('php://output', 'w');
            // Menulis UTF-8 BOM agar Microsoft Excel mengenali karakter dengan benar
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns);

            $no = 1;
            foreach ($analysisResult['users'] as $user) {
                $rfm = $user['rfm'] ?? [];
                $allergens = !empty($user['allergens'])
                    ? collect($user['allergens'])->pluck('name')->implode(', ')
                    : '-';

                $phone = $user['phone'] ?? '';
                $phoneFormatted = $phone !== '' ? '="' . $phone . '"' : '-';
                $rfmCode = $rfm['rfm_code'] ?? null;
                $rfmCodeFormatted = $rfmCode ? '="' . $rfmCode . '"' : '-';

                fputcsv($output, [
                    $no++,
                    $user['name'] ?? '-',
                    $phoneFormatted,
                    $user['email'] ?? '-',
                    isset($user['created_at']) ? Carbon::parse($user['created_at'])->format('d/m/Y H:i') : '-',
                    $allergens,
                    $rfm['total_orders'] ?? 0,
                    $rfm['frequency_paid_orders'] ?? 0,
                    $rfm['score_f'] ?? '-',
                    $rfm['recency_days'] !== null ? $rfm['recency_days'] : '-',
                    $rfm['recency_label'] ?? 'Belum pernah beli',
                    $rfm['score_r'] ?? '-',
                    $rfm['monetary_total_spent'] ?? 0,
                    $rfm['monetary_avg_order'] ?? 0,
                    $rfm['score_m'] ?? '-',
                    $rfmCodeFormatted,
                    $rfm['rfm_total_score'] ?? '-',
                    $rfm['segment'] ?? '-',
                    $rfm['crm_recommendation'] ?? '-',
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    // 3. MEMPERBARUI DATA PROFIL PENGGUNA (KUSTOMER)
    // Dipanggil oleh: Route [PUT] /admin/users/{user} (name: admin.users.update) dari UserEditModal.vue
    public function update(Request $request, User $user)
    {
        if ($user->is_admin) {
            abort(403, 'Tidak dapat mengedit profil akun administrator di sini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'allergen_ids' => ['nullable', 'array'],
            'allergen_ids.*' => ['exists:allergens,id'],
        ], [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'phone.required' => 'Nomor telepon/WhatsApp wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar untuk pengguna lain.',
            'date_of_birth.before' => 'Tanggal lahir harus sebelum hari ini.',
        ]);

        $normalizedPhone = User::normalizePhone($validated['phone']);
        if (!$normalizedPhone || strlen($normalizedPhone) < 10 || strlen($normalizedPhone) > 15) {
            return back()->withErrors(['phone' => 'Masukkan nomor WhatsApp yang valid (10-15 digit).']);
        }

        $existingPhoneUser = User::where('phone', $normalizedPhone)
            ->where('id', '!=', $user->id)
            ->first();
        if ($existingPhoneUser) {
            return back()->withErrors(['phone' => 'Nomor WhatsApp sudah digunakan oleh pelanggan lain.']);
        }

        $hadNoEmail = empty($user->email);

        $user->name = $validated['name'];
        $user->phone = $normalizedPhone;
        $user->email = $validated['email'];
        $user->date_of_birth = $validated['date_of_birth'] ?? null;
        $user->save();

        if (array_key_exists('allergen_ids', $validated)) {
            $user->allergens()->sync($validated['allergen_ids'] ?? []);
        }

        if ($hadNoEmail && !empty($user->email)) {
            app(\App\Services\RfmService::class)->sendAutomatedWelcomeCampaign($user);
        }

        return back()->with('success', "Profil pelanggan {$user->name} berhasil diperbarui.");
    }

    // 4. MENGHAPUS DATA PENGGUNA (KUSTOMER)
    // Dipanggil oleh: Route [DELETE] /admin/users/{user} (name: admin.users.destroy) dari Admin/Users/Index.vue
    public function destroy(User $user)
    {
        // Mengeksekusi perintah hapus record user dari database
        $user->delete();

        // Mengembalikan pengguna (admin) ke halaman sebelumnya dengan membawa pesan sukses
        return redirect()->back()->with('success', 'User has been deleted successfully.');
    }
}
