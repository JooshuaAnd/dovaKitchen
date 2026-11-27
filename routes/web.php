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

// Public Landing Page
Route::get('/', LandingPageController::class)->name('home');

// Customer access link
Route::get('/order/start', [CustomerAccessController::class, 'start'])->name('customer-access.start');
Route::get('/order/access/register', [CustomerAccessController::class, 'registerForm'])->name('customer-access.register.form');
Route::post('/order/access/register', [CustomerAccessController::class, 'register'])->name('customer-access.register');
Route::post('/order/access', [CustomerAccessController::class, 'identify'])->name('customer-access.identify');
Route::get('/access/magic-login', [CustomerAccessController::class, 'magicLogin'])->name('customer-access.magic-login');

// Admin auth route. Customer registration uses the WhatsApp access link above.
Route::get('/login', function () { return Inertia::render('Auth/Login'); })->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::redirect('/register', '/order/start')->name('register');

Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Customer Routes (Protected)
Route::middleware(['auth'])->group(function () {
    Route::get('/dietary-setup', function () {
        return Inertia::render('Customer/Onboarding/DietarySetup', [
            'allergens' => Allergen::all(),
            'userAllergens' => request()->user() ? request()->user()->allergens : []
        ]);
    })->name('dietary-setup');

    Route::post('/dietary-profile', [DietaryProfileController::class, 'update'])->name('dietary-profile.update');

    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog');
    Route::post('/birthday-reward/claim', [\App\Http\Controllers\Customer\BirthdayRewardController::class, 'claim'])->name('birthday-reward.claim');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/history', [OrderHistoryController::class, 'index'])->name('history.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/orders/{order}', function (\Illuminate\Http\Request $request, \App\Models\Order $order) {
        abort_unless($order->user_id === $request->user()->id, 403);

        $now = now('Asia/Jakarta');
        $user = $request->user();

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

    Route::put('/orders/{order}/voucher', [CheckoutController::class, 'applyVoucher'])->name('orders.voucher.apply');
    Route::post('/orders/{order}/payment-proof', [PaymentProofController::class, 'store'])->name('payment-proof.store');
});

  // Admin Routes
Route::prefix('admin')->name('admin.')->middleware(['auth', 'is_admin'])->group(function () {
    // Dashboard Admin
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Menus CRUD
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

    // Weekly Management
    Route::get('/weekly-management', [WeeklyManagementController::class, 'index'])->name('weekly-management.index');
    Route::post('/weekly-management', [WeeklyManagementController::class, 'update'])->name('weekly-management.update');

    // Users Management
    Route::get('/users/export', [\App\Http\Controllers\Admin\UserController::class, 'export'])->name('users.export');
    Route::get('/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
    Route::delete('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/vouchers', [\App\Http\Controllers\Admin\VoucherController::class, 'store'])->name('users.vouchers.store');
    Route::post('/users/{user}/vouchers/{voucherTemplate}', [\App\Http\Controllers\Admin\VoucherController::class, 'assignTemplate'])->name('users.vouchers.assign');
    Route::get('/vouchers', [\App\Http\Controllers\Admin\VoucherController::class, 'index'])->name('vouchers.index');
    Route::post('/vouchers', [\App\Http\Controllers\Admin\VoucherController::class, 'storeSegment'])->name('vouchers.store');
    Route::put('/vouchers/criteria/{criterion}', [\App\Http\Controllers\Admin\VoucherController::class, 'updateCriteria'])->name('vouchers.criteria.update');
    Route::delete('/vouchers/{voucher}', [\App\Http\Controllers\Admin\VoucherController::class, 'destroy'])->name('vouchers.destroy');
    Route::delete('/voucher-templates/{voucherTemplate}', [\App\Http\Controllers\Admin\VoucherController::class, 'destroyTemplate'])->name('voucher-templates.destroy');

    // Kampanye CRM & Pesan Segmen
    Route::get('/crm-campaigns', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'index'])->name('crm-campaigns.index');
    Route::put('/crm-campaigns/{id}', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'update'])->name('crm-campaigns.update');
    Route::post('/crm-campaigns/{id}/broadcast', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'broadcast'])->name('crm-campaigns.broadcast');
    Route::post('/crm-campaigns/broadcast-all', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'broadcastAll'])->name('crm-campaigns.broadcast-all');
    Route::post('/crm-campaigns/{id}/attach-voucher', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'attachVoucher'])->name('crm-campaigns.attach-voucher');
    Route::post('/crm-campaigns/{voucherTemplate}/detach-voucher', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'detachVoucher'])->name('crm-campaigns.detach-voucher');
    Route::post('/crm-campaigns/{id}/send-user/{user}', [\App\Http\Controllers\Admin\CrmCampaignController::class, 'sendToUser'])->name('crm-campaigns.send-user');

    // Orders Verification
    Route::get('/orders', [OrderVerificationController::class, 'index'])->name('orders.index');
    Route::put('/orders/{order}/verify', [OrderVerificationController::class, 'update'])->name('orders.verify');

    // Kitchen Report
    Route::get('/kitchen-report', [KitchenReportController::class, 'index'])->name('kitchen-report.index');

    // Allergens / Bahan Baku API
    Route::get('/allergens', [\App\Http\Controllers\Admin\AllergenController::class, 'index'])->name('allergens.index');
    Route::post('/allergens', [\App\Http\Controllers\Admin\AllergenController::class, 'store'])->name('allergens.store');
});
