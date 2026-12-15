<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Public\LandingPageController;
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\DietaryProfileController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\PaymentProofController;
use App\Http\Controllers\Customer\OrderHistoryController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\CustomerAccessController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\WeeklyManagementController;
use App\Http\Controllers\Admin\OrderVerificationController;
use App\Http\Controllers\Admin\KitchenReportController;
use App\Http\Controllers\Auth\AuthController;
use Inertia\Inertia;
use App\Models\Allergen;

// =========================================================================
// 1. HALAMAN PUBLIK & AKSES PELANGGAN (Tanpa Login Wajib)
// =========================================================================

// [GET] Halaman landing page utama -> invokable LandingPageController -> Public/Landing.vue
Route::get('/', LandingPageController::class)->name('home');

// Alur masuk pelanggan via tautan/WhatsApp (cek no HP atau daftar baru) -> CustomerAccessController
Route::get('/order/start', [CustomerAccessController::class, 'start'])->name('customer-access.start'); // Form input nomor HP
Route::get('/order/access/register', [CustomerAccessController::class, 'registerForm'])->name('customer-access.register.form'); // Form daftar akun baru
Route::post('/order/access/register', [CustomerAccessController::class, 'register'])->name('customer-access.register'); // Simpan user baru & login otomatis
Route::post('/order/access', [CustomerAccessController::class, 'identify'])->name('customer-access.identify'); // Cek nomor HP -> login otomatis atau arahkan daftar
Route::get('/access/magic-login', [CustomerAccessController::class, 'magicLogin'])->name('customer-access.magic-login'); // Login instan via signed URL di email CRM

// =========================================================================
// 2. AUTENTIKASI ADMIN & LOGOUT
// =========================================================================
// Halaman login standar (dipakai Admin). Pelanggan memakai jalur WhatsApp access di atas.
Route::get('/login', function () { return Inertia::render('Auth/Login'); })->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post'); // Proses verifikasi email/password -> AuthController@login
Route::redirect('/register', '/order/start')->name('register'); // Redirect '/register' ke jalur masuk pelanggan

// [GET/POST] Keluar dari sesi login -> AuthController@logout
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// =========================================================================
// 3. ROUTE PELANGGAN (Wajib Login / Middleware 'auth')
// =========================================================================
Route::middleware(['auth'])->group(function () {
    // [GET] Halaman onboarding pilih alergi/pantangan makan -> mengirim semua Allergen & pilihan user -> Customer/Onboarding/DietarySetup.vue
    Route::get('/dietary-setup', function () {
        return Inertia::render('Customer/Onboarding/DietarySetup', [
            'allergens' => Allergen::all(),
            'userAllergens' => request()->user() ? request()->user()->allergens : []
        ]);
    })->name('dietary-setup');

    // [POST] Simpan pilihan alergi/pantangan ke tabel pivot 'user_allergens' -> DietaryProfileController@update
    Route::post('/dietary-profile', [DietaryProfileController::class, 'update'])->name('dietary-profile.update');

    // [GET] Halaman katalog menu mingguan + rekomendasi aman alergi -> CatalogController@index -> Customer/Catalog/Index.vue
    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog');
    // [POST] Klaim voucher hadiah ulang tahun -> BirthdayRewardController@claim
    Route::post('/birthday-reward/claim', [\App\Http\Controllers\Customer\BirthdayRewardController::class, 'claim'])->name('birthday-reward.claim');
    // [POST] Membuat pesanan baru dari keranjang -> CheckoutController@store -> redirect ke orders.show
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    // [GET] Riwayat pesanan & daftar voucher pelanggan -> OrderHistoryController@index -> Customer/History/Index.vue
    Route::get('/history', [OrderHistoryController::class, 'index'])->name('history.index');

    // [GET/PUT] Edit profil pelanggan (nama, email, tanggal lahir, no HP) -> ProfileController
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // [GET] Halaman detail pembayaran & pemilihan voucher untuk 1 pesanan -> Customer/Checkout/Payment.vue
    Route::get('/orders/{order}', function (\Illuminate\Http\Request $request, \App\Models\Order $order) {
        // Proteksi kepemilikan: pastikan pesanan ini benar-benar milik user yang sedang login
        abort_unless($order->user_id === $request->user()->id, 403);

        $now = now('Asia/Jakarta');
        $user = $request->user();

        // Cek apakah hari ini ulang tahun user & belum klaim reward di tahun ini
        $dob = $user->date_of_birth ? \Carbon\Carbon::parse($user->date_of_birth, 'Asia/Jakarta') : null;
        $isBirthday = $dob && ($dob->month === $now->month && $dob->day === $now->day);
        $canUseBirthdayReward = $isBirthday && ($user->birthday_reward_claimed_year !== $now->year);

        return Inertia::render('Customer/Checkout/Payment', [
            'order' => $order->load('orderItems.menu'),
            'customerEmail' => $user->email,
            'vouchers' => $user->vouchers()
                ->where('is_used', false)
                ->where('valid_until', '>=', $now)
                ->orderBy('valid_until')
                ->get(),
            'canUseBirthdayReward' => $canUseBirthdayReward,
        ]);
    })->name('orders.show');

    // [PUT] Terapkan voucher atau diskon ulang tahun ke pesanan -> CheckoutController@applyVoucher
    Route::put('/orders/{order}/voucher', [CheckoutController::class, 'applyVoucher'])->name('orders.voucher.apply');
    // [POST] Upload bukti transfer pembayaran -> PaymentProofController@store
    Route::post('/orders/{order}/payment-proof', [PaymentProofController::class, 'store'])->name('payment-proof.store');
});

  // =========================================================================
  // ADMIN ROUTES (Gerbang Routing Khusus Admin)
  // Semua route di dalam grup ini otomatis:
  // 1. Punya awalan URL '/admin' dan awalan nama route 'admin.'
  // 2. Melewati middleware 'auth' (wajib login) & 'is_admin' (cek IsAdmin.php)
  //    sebelum masuk ke Controller mana pun.
  // =========================================================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'is_admin'])->group(function () {
    // Dashboard Admin
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ---------------------------------------------------------------------
    // MANAJEMEN MENU (CRUD Lengkap) -> Mengarah ke MenuController
    // ---------------------------------------------------------------------
    // [GET] Dipanggil saat klik sidebar 'Manajemen Menu' (AdminLayout.vue) -> MenuController@index -> Menus/Index.vue
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    // [GET] Dipanggil dari tombol 'Tambah Menu' di Menus/Index.vue -> MenuController@create -> Menus/Create.vue
    Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
    // [POST] Menerima submit form dari Menus/Create.vue -> MenuController@store -> simpan ke tabel menus & menu_allergens -> redirect ke admin.menus.index
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    // [GET] Dipanggil dari tombol Edit di Menus/Index.vue ({menu} otomatis di-bind ke Model Menu) -> MenuController@edit -> Menus/Edit.vue
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    // [PUT] Menerima submit form dari Menus/Edit.vue (via POST + _method:'put') -> MenuController@update -> update tabel menus & sync menu_allergens
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    // [DELETE] Dipanggil dari tombol Hapus (SweetAlert) di Menus/Index.vue -> MenuController@destroy -> hapus data di tabel menus
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

    // ---------------------------------------------------------------------
    // JADWAL MENU MINGGUAN -> WeeklyManagementController
    // ---------------------------------------------------------------------
    Route::get('/weekly-management', [WeeklyManagementController::class, 'index'])->name('weekly-management.index'); // Tampil jadwal Senin-Sabtu minggu ini & depan
    Route::post('/weekly-management', [WeeklyManagementController::class, 'update'])->name('weekly-management.update'); // Simpan/sync daftar menu harian ke tabel 'daily_menus'

    // ---------------------------------------------------------------------
    // MANAJEMEN PENGGUNA & VOUCHER RFM -> UserController & VoucherController
    // ---------------------------------------------------------------------
    Route::get('/users/export', [\App\Http\Controllers\Admin\UserController::class, 'export'])->name('users.export'); // Export data pelanggan ke CSV
    Route::get('/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index'); // Daftar pelanggan + skor RFM & segmen
    Route::put('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'update'])->name('users.update'); // Edit data pelanggan
    Route::delete('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('users.destroy'); // Hapus akun pelanggan
    Route::post('/users/{user}/vouchers', [\App\Http\Controllers\Admin\VoucherController::class, 'store'])->name('users.vouchers.store'); // Kirim voucher custom ke 1 user
    Route::post('/users/{user}/vouchers/{voucherTemplate}', [\App\Http\Controllers\Admin\VoucherController::class, 'assignTemplate'])->name('users.vouchers.assign'); // Terapkan template voucher ke 1 user
    Route::get('/vouchers', [\App\Http\Controllers\Admin\VoucherController::class, 'index'])->name('vouchers.index'); // Halaman manajemen voucher, template & aturan RFM
    Route::post('/vouchers', [\App\Http\Controllers\Admin\VoucherController::class, 'storeSegment'])->name('vouchers.store'); // Terbitkan voucher massal berdasarkan segmen RFM
    Route::put('/vouchers/criteria/{criterion}', [\App\Http\Controllers\Admin\VoucherController::class, 'updateCriteria'])->name('vouchers.criteria.update'); // Ubah aturan ambang batas segmen RFM
    Route::delete('/vouchers/{voucher}', [\App\Http\Controllers\Admin\VoucherController::class, 'destroy'])->name('vouchers.destroy'); // Hapus voucher milik pelanggan
    Route::delete('/voucher-templates/{voucherTemplate}', [\App\Http\Controllers\Admin\VoucherController::class, 'destroyTemplate'])->name('voucher-templates.destroy'); // Hapus template voucher

    // ---------------------------------------------------------------------
    // KAMPANYE CRM & EMAIL SEGMEN -> CrmCampaignController
    // ---------------------------------------------------------------------
    Route::get('/crm-campaigns', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'index'])->name('crm-campaigns.index'); // Daftar template kampanye email per segmen
    Route::put('/crm-campaigns/{id}', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'update'])->name('crm-campaigns.update'); // Simpan edit template pesan CRM
    Route::post('/crm-campaigns/{id}/broadcast', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'broadcast'])->name('crm-campaigns.broadcast'); // Kirim email massal ke 1 segmen (via Queue Job)
    Route::post('/crm-campaigns/broadcast-all', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'broadcastAll'])->name('crm-campaigns.broadcast-all'); // Kirim email ke semua segmen
    Route::post('/crm-campaigns/{id}/attach-voucher', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'attachVoucher'])->name('crm-campaigns.attach-voucher'); // Lampirkan voucher ke kampanye
    Route::post('/crm-campaigns/{voucherTemplate}/detach-voucher', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'detachVoucher'])->name('crm-campaigns.detach-voucher'); // Lepas voucher dari kampanye
    Route::post('/crm-campaigns/{id}/send-user/{user}', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'sendToUser'])->name('crm-campaigns.send-user'); // Kirim email CRM ke 1 pelanggan spesifik

    // ---------------------------------------------------------------------
    // VERIFIKASI PESANAN & LAPORAN DAPUR
    // ---------------------------------------------------------------------
    Route::get('/orders', [OrderVerificationController::class, 'index'])->name('orders.index'); // Daftar pesanan & bukti bayar untuk diverifikasi admin
    Route::put('/orders/{order}/verify', [OrderVerificationController::class, 'update'])->name('orders.verify'); // Terima ('paid') atau tolak ('rejected') pembayaran

    Route::get('/kitchen-report', [KitchenReportController::class, 'index'])->name('kitchen-report.index'); // Rekap total porsi per menu per tanggal untuk tim dapur

    // ---------------------------------------------------------------------
    // ALLERGENS / BAHAN BAKU API (Dipakai oleh form Manajemen Menu)
    // ---------------------------------------------------------------------
    // [GET] Mengambil daftar bahan baku JSON -> AllergenController@index
    Route::get('/allergens', [\App\Http\Controllers\Admin\AllergenController::class, 'index'])->name('allergens.index');
    // [POST] Dipanggil via Axios dari modal tambah bahan di MenuIngredientsSelector.vue -> AllergenController@store -> tabel 'allergens'
    Route::post('/allergens', [\App\Http\Controllers\Admin\AllergenController::class, 'store'])->name('allergens.store');
});
