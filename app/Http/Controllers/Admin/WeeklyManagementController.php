<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\DailyMenu;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WeeklyManagementController extends Controller
{
    // 1. MENAMPILKAN HALAMAN MANAJEMEN MINGGUAN (JADWAL MENU)
    // Dipanggil oleh: Route [GET] /admin/weekly-management (name: admin.weekly-management.index)
    // Tujuan: Menampilkan jadwal menu Senin-Jumat per minggu ke Admin/WeeklyManagement/Index.vue
    public function index(Request $request)
    {
        // Mendapatkan tanggal hari ini dalam timezone Asia/Jakarta
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        // Mendapatkan tanggal dari parameter URL 'date'. Jika kosong, gunakan tanggal hari ini.
        $dateParam = $request->query('date', $todayStr);
        
        // Menentukan hari Senin (awal minggu) dari tanggal yang didapat
        $startOfWeek = Carbon::parse($dateParam, 'Asia/Jakarta')->startOfWeek(); 
        // Menentukan hari Jumat (akhir minggu) dengan menambahkan 4 hari ke hari Senin
        $endOfWeek = $startOfWeek->copy()->addDays(4); 

        // Mengambil data jadwal harian beserta relasi menu-nya dari hari Senin hingga Jumat
        $dailyMenus = DailyMenu::with('menu')
            ->whereDate('service_date', '>=', $startOfWeek->toDateString())
            ->whereDate('service_date', '<=', $endOfWeek->toDateString())
            ->get();

        // Mengambil semua menu yang statusnya aktif ('is_active' = true) untuk ditampilkan sebagai pilihan jadwal
        $availableMenus = Menu::where('is_active', true)->orderBy('name')->get();

        $weekDates = [];
        // Looping 5 kali (untuk hari Senin sampai Jumat)
        for ($i = 0; $i < 5; $i++) {
            // Menghitung tanggal yang spesifik untuk hari ke-$i
            $date = $startOfWeek->copy()->addDays($i);
            $dateStr = $date->toDateString();
            
            // Menyaring (filter) jadwal menu harian khusus untuk tanggal iterasi saat ini
            $menusForDay = $dailyMenus->filter(function($dm) use ($dateStr) {
                return $dm->service_date->toDateString() === $dateStr;
            })->map(function($dm) {
                // Mengambil objek menu dari jadwal tersebut
                return $dm->menu;
            })->values()->toArray(); // Mengurutkan ulang indeks array

            // Memasukkan tanggal, nama hari, status hari lewat, dan daftar menu ke dalam array utama
            $weekDates[] = [
                'date' => $dateStr,
                'day_name' => $date->format('l'), // Mengambil nama hari bahasa Inggris (e.g., "Monday")
                'is_past' => $dateStr < $todayStr,
                'menus' => $menusForDay,
            ];
        }

        // Mengirimkan data jadwal mingguan, pilihan menu aktif, dan tanggal awal minggu ke frontend (Vue.js)
        return Inertia::render('Admin/WeeklyManagement/Index', [
            'weekDates' => $weekDates,
            'availableMenus' => $availableMenus,
            'currentWeekStart' => $startOfWeek->toDateString(),
            'today' => $todayStr,
        ]);
    }

    // 2. MEMPERBARUI JADWAL MENU UNTUK SUATU HARI
    // Dipanggil oleh: Route [POST] /admin/weekly-management (name: admin.weekly-management.update) dari WeeklyManagement/Index.vue
    // Tujuan: Mengganti isi tabel 'daily_menus' pada tanggal terpilih (Senin-Jumat, tidak boleh hari lewat)
    public function update(Request $request)
    {
        // Validasi data masukan dari admin
        $validated = $request->validate([
            'date' => 'required|date', // Tanggal wajib ada dan berformat tanggal
            'menu_ids' => 'array', // ID menu yang dipilih harus berupa array (bisa lebih dari satu)
            'menu_ids.*' => 'exists:menus,id', // Setiap ID menu harus benar-benar ada di tabel menus
        ]);

        $date = $validated['date'];
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();

        if ($date < $todayStr) {
            return redirect()->back()->with('error', 'Tidak dapat mengubah jadwal menu untuk hari yang sudah lewat.');
        }

        $dateCarbon = Carbon::parse($date, 'Asia/Jakarta');
        if ($dateCarbon->isWeekend()) {
            return redirect()->back()->with('error', 'Jadwal menu hanya dapat diatur untuk hari Senin sampai Jumat.');
        }

        $menuIds = $validated['menu_ids'] ?? []; // Jika tidak ada menu yang dipilih, gunakan array kosong

        // Menghapus semua jadwal menu yang sudah ada pada tanggal tersebut (reset jadwal hari itu)
        DailyMenu::where('service_date', $date)->delete();

        // Menyiapkan array kosong untuk menampung data jadwal baru yang akan disimpan
        $inserts = [];
        $now = Carbon::now();
        // Looping melalui setiap ID menu yang dipilih admin
        foreach ($menuIds as $menuId) {
            // Memasukkan struktur data ke dalam array $inserts
            $inserts[] = [
                'menu_id' => $menuId,
                'service_date' => $date,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Jika array $inserts tidak kosong (ada menu yang dijadwalkan)
        if (!empty($inserts)) {
            // Melakukan proses insert banyak data sekaligus (bulk insert) ke tabel daily_menus
            DailyMenu::insert($inserts);
        }

        // Mengembalikan pengguna ke halaman sebelumnya dengan pesan sukses
        return redirect()->back()->with('success', 'Schedule updated successfully.');
    }
}
