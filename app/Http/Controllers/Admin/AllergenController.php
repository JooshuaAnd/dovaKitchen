<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use Illuminate\Http\Request;

class AllergenController extends Controller
{
    /**
     * Get all allergens/ingredients.
     */
    // Dipanggil oleh: Route [GET] /admin/allergens (name: admin.allergens.index)
    // Tujuan: Mengembalikan daftar seluruh bahan baku/alergen dalam format JSON terurut nama.
    public function index()
    {
        return response()->json(Allergen::orderBy('name')->get());
    }

    /**
     * Store a new allergen/ingredient.
     */
    // Dipanggil oleh: Route [POST] /admin/allergens (name: admin.allergens.store)
    // Sumber request: Modal "Tambah Bahan Baku Baru" di MenuIngredientsSelector.vue (via Axios) saat membuat/mengedit menu.
    public function store(Request $request)
    {
        // Blok Validasi Input: memastikan nama bahan unik di tabel 'allergens' dan kategorinya terisi
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:allergens,name',
            'category' => 'required|string|max:50',
        ], [
            'name.required' => 'Nama bahan baku wajib diisi.',
            'name.unique' => 'Bahan baku dengan nama ini sudah terdaftar.',
            'category.required' => 'Kategori bahan baku wajib dipilih.',
        ]);

        // Blok Simpan ke Tabel 'allergens': Model Allergen menjalankan SQL INSERT
        $allergen = Allergen::create($validated);

        // Mengembalikan response JSON (HTTP 201 Created) agar frontend langsung menambahkan chip bahan baru tanpa reload
        return response()->json([
            'success' => true,
            'message' => 'Bahan baku baru berhasil ditambahkan.',
            'allergen' => $allergen,
        ], 201);
    }
}
