<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Allergen;

class MenuController extends Controller
{
    // 1. MENAMPILKAN SEMUA DATA MENU
    // Dipanggil oleh: Route [GET] /admin/menus (name: admin.menus.index)
    // Tujuan: Mengambil seluruh daftar menu + relasi bahan/alergen + statistik penjualan, lalu dikirim ke Vue.
    public function index()
    {
        // Blok Query Model Menu -> Database (tabel 'menus', 'allergens', 'order_items', 'orders'):
        // - with('allergens'): eager loading relasi many-to-many ke tabel allergens (via menu_allergens) agar hemat query
        // - withCount / withSum: menghitung jumlah transaksi ('orders_count') & total porsi ('total_portions')
        //   khusus dari order yang status pembayarannya sudah 'paid'
        // - orderBy('created_at', 'desc')->get(): urutkan dari menu terbaru lalu eksekusi SQL SELECT
        $menus = Menu::with('allergens')
            ->withCount([
                'orderItems as orders_count' => function ($query) {
                    $query->whereHas('order', function ($q) {
                        $q->where('payment_status', 'paid');
                    });
                }
            ])
            ->withSum([
                'orderItems as total_portions' => function ($query) {
                    $query->whereHas('order', function ($q) {
                        $q->where('payment_status', 'paid');
                    });
                }
            ], 'portion_quantity')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Mengirimkan data $menus sebagai props ke frontend Vue: resources/js/Pages/Admin/Menus/Index.vue
        return Inertia::render('Admin/Menus/Index', [
            'menus' => $menus
        ]);
    }

    // 2. MENAMPILKAN HALAMAN FORM TAMBAH MENU BARU
    // Dipanggil oleh: Route [GET] /admin/menus/create (name: admin.menus.create)
    public function create()
    {   
        // Mengambil semua data dari Model Allergen (tabel 'allergens') lalu dikirim ke Vue:
        // resources/js/Pages/Admin/Menus/Create.vue agar bisa dipilih di komponen MenuIngredientsSelector.vue
        return Inertia::render('Admin/Menus/Create', [
            'allergens' => Allergen::all()
        ]);
    }

    // 3. MENYIMPAN DATA MENU BARU KE DATABASE
    // Dipanggil oleh: Route [POST] /admin/menus (name: admin.menus.store) dari form submit di Menus/Create.vue
    public function store(Request $request)
    {
        // Blok Validasi Input: mengecek field dari form Create.vue sebelum masuk ke database.
        // Jika gagal, Laravel otomatis mengembalikan error validasi ke form.errors di Vue.
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'photo' => 'nullable|image|max:2048', // Foto harus berupa gambar maksimal 2MB
            'is_active' => 'boolean',
            'allergen_ids' => 'nullable|array', // Harus berupa array (kumpulan ID alergi)
            'allergen_ids.*' => 'exists:allergens,id', // Setiap ID harus ada di tabel allergens
        ]);

        // Blok Upload Foto: jika admin memilih file gambar, simpan ke disk 'public/menus'
        // dan catat URL publiknya ke kolom 'photo_path'
        if ($request->hasFile('photo')) {
            // Menyimpan file foto ke dalam folder 'storage/app/public/menus'
            $path = $request->file('photo')->store('menus', 'public');
            // Menambahkan path foto hasil unggahan ke dalam array data yang tervalidasi
            $validated['photo_path'] = '/storage/' . $path;
        }
        // Menghapus key 'photo' dari array karena kolom di tabelnya adalah 'photo_path'
        unset($validated['photo']);

        // Blok Simpan ke Tabel 'menus': Model Menu menjalankan SQL INSERT
        $menu = Menu::create($validated);
        
        // Blok Simpan Relasi Many-to-Many: jika ada bahan/alergen dipilih,
        // sync() menulis pasangan (menu_id, allergen_id) ke tabel pivot 'menu_allergens'
        if (isset($validated['allergen_ids'])) {
            $menu->allergens()->sync($validated['allergen_ids']);
        }

        // Redirect kembali ke halaman daftar menu ([GET] /admin/menus) dengan flash message sukses
        return redirect()->route('admin.menus.index')->with('success', 'Menu created successfully.');
    }

    // 4. MENAMPILKAN HALAMAN FORM EDIT MENU
    // Dipanggil oleh: Route [GET] /admin/menus/{menu}/edit (name: admin.menus.edit)
    // Parameter (Menu $menu) menggunakan Route Model Binding: Laravel otomatis mencari data Menu berdasarkan ID di URL.
    public function edit(Menu $menu)
    {
        // Memuat data relasi 'allergens' milik menu ini agar bahan baku yang sudah tersimpan otomatis tercentang di form edit
        $menu->load('allergens');
        
        // Merender halaman Vue: resources/js/Pages/Admin/Menus/Edit.vue
        // dengan mengirim 2 props: data 'menu' terkait dan daftar seluruh 'allergens'
        return Inertia::render('Admin/Menus/Edit', [
            'menu' => $menu,
            'allergens' => Allergen::all()
        ]);
    }

    // 5. MEMPERBARUI DATA MENU YANG SUDAH ADA DI DATABASE
    // Dipanggil oleh: Route [PUT] /admin/menus/{menu} (name: admin.menus.update) dari form submit di Menus/Edit.vue
    public function update(Request $request, Menu $menu)
    {
        // Blok Validasi Input: aturan sama dengan store() untuk memastikan data perubahan valid
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'photo' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
            'allergen_ids' => 'nullable|array',
            'allergen_ids.*' => 'exists:allergens,id',
        ]);

        // Blok Upload Foto Baru (Opsional): hanya mengganti 'photo_path' jika admin mengunggah file gambar baru
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('menus', 'public');
            $validated['photo_path'] = '/storage/' . $path;
        }
        unset($validated['photo']);

        // Blok Update Tabel 'menus': Model Menu menjalankan SQL UPDATE untuk record $menu terkait
        $menu->update($validated);
        
        // Blok Sinkronisasi Relasi Pivot 'menu_allergens':
        // sync() mencocokkan daftar ID terbaru (menambah yang baru dicentang, menghapus yang di-uncheck).
        // Jika 'allergen_ids' kosong, dipakai [] agar semua relasi lama ikut terhapus.
        $menu->allergens()->sync($validated['allergen_ids'] ?? []);

        // Redirect kembali ke [GET] /admin/menus dengan pesan sukses
        return redirect()->route('admin.menus.index')->with('success', 'Menu updated successfully.');
    }

    // 6. MENGHAPUS DATA MENU DARI DATABASE
    // Dipanggil oleh: Route [DELETE] /admin/menus/{menu} (name: admin.menus.destroy) dari tombol hapus di Menus/Index.vue
    public function destroy(Menu $menu)
    {
        // Blok Hapus Data: Model Menu menjalankan SQL DELETE pada tabel 'menus' untuk record terkait
        $menu->delete();
        
        // Redirect kembali ke [GET] /admin/menus dengan pesan bahwa menu berhasil dihapus
        return redirect()->route('admin.menus.index')->with('success', 'Menu deleted successfully.');
    }
}
