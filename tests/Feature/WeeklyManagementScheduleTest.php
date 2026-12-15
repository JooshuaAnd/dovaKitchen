<?php

namespace Tests\Feature;

use App\Models\DailyMenu;
use App\Models\Menu;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeeklyManagementScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_weekly_management_with_5_days_monday_to_friday(): void
    {
        Carbon::setTestNow('2026-11-25 09:00:00'); // Wednesday

        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.weekly-management.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/WeeklyManagement/Index')
                ->has('weekDates', 5)
                ->where('weekDates.0.day_name', 'Monday')
                ->where('weekDates.0.is_past', true)
                ->where('weekDates.1.day_name', 'Tuesday')
                ->where('weekDates.1.is_past', true)
                ->where('weekDates.2.day_name', 'Wednesday')
                ->where('weekDates.2.is_past', false)
                ->where('weekDates.3.day_name', 'Thursday')
                ->where('weekDates.3.is_past', false)
                ->where('weekDates.4.day_name', 'Friday')
                ->where('weekDates.4.is_past', false)
            );

        Carbon::setTestNow();
    }

    public function test_admin_cannot_schedule_menu_for_saturday_and_sunday(): void
    {
        Carbon::setTestNow('2026-11-23 09:00:00'); // Monday

        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin2@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $menu = Menu::create([
            'name' => 'Ayam Bakar Madu Weekend',
            'price' => 35000,
            'description' => 'Menu spesial akhir pekan',
            'is_active' => true,
        ]);

        $saturday = '2026-11-28';
        $sunday = '2026-11-29';

        $responseSat = $this->actingAs($admin)
            ->post(route('admin.weekly-management.update'), [
                'date' => $saturday,
                'menu_ids' => [$menu->id],
            ]);

        $responseSat->assertRedirect();
        $responseSat->assertSessionHas('error', 'Jadwal menu hanya dapat diatur untuk hari Senin sampai Jumat.');

        $this->assertDatabaseMissing('daily_menus', [
            'menu_id' => $menu->id,
            'service_date' => $saturday,
        ]);

        $responseSun = $this->actingAs($admin)
            ->post(route('admin.weekly-management.update'), [
                'date' => $sunday,
                'menu_ids' => [$menu->id],
            ]);

        $responseSun->assertRedirect();
        $responseSun->assertSessionHas('error', 'Jadwal menu hanya dapat diatur untuk hari Senin sampai Jumat.');

        $this->assertDatabaseMissing('daily_menus', [
            'menu_id' => $menu->id,
            'service_date' => $sunday,
        ]);

        Carbon::setTestNow();
    }

    public function test_admin_cannot_update_schedule_for_past_date(): void
    {
        Carbon::setTestNow('2026-11-25 09:00:00'); // Wednesday

        $admin = User::create([
            'name' => 'Admin Dova Past',
            'email' => 'adminpast@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        $menu = Menu::create([
            'name' => 'Menu Past Test',
            'price' => 30000,
            'is_active' => true,
        ]);

        $pastTuesday = '2026-11-24'; // Tuesday (already passed)

        $response = $this->actingAs($admin)
            ->post(route('admin.weekly-management.update'), [
                'date' => $pastTuesday,
                'menu_ids' => [$menu->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('daily_menus', [
            'menu_id' => $menu->id,
            'service_date' => $pastTuesday,
        ]);

        Carbon::setTestNow();
    }

    public function test_customer_catalog_only_displays_weekday_menus_and_excludes_weekend(): void
    {
        Carbon::setTestNow('2026-11-23 09:00:00'); // Monday

        $customer = User::create([
            'name' => 'Customer Weekend',
            'email' => 'customer@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        $menuMon = Menu::create([
            'name' => 'Ayam Goreng Senin',
            'price' => 30000,
            'is_active' => true,
        ]);

        $menuSun = Menu::create([
            'name' => 'Sop Iga Spesial Minggu',
            'price' => 45000,
            'is_active' => true,
        ]);

        DailyMenu::create([
            'menu_id' => $menuMon->id,
            'service_date' => '2026-11-23', // Monday
        ]);

        DailyMenu::create([
            'menu_id' => $menuSun->id,
            'service_date' => '2026-11-29', // Sunday
        ]);

        $this->actingAs($customer)
            ->get(route('catalog'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Catalog/Index')
                ->has('menus', 1)
                ->where('menus.0.service_date', '2026-11-23')
                ->where('menus.0.service_day', 'monday')
                ->where('menus.0.name', 'Ayam Goreng Senin')
            );

        Carbon::setTestNow();
    }

    public function test_customer_cannot_checkout_menu_for_weekend_dates(): void
    {
        Carbon::setTestNow('2026-11-23 09:00:00'); // Monday

        $customer = User::create([
            'name' => 'Customer Checkout',
            'email' => 'customer-checkout@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        $menu = Menu::create([
            'name' => 'Menu Weekend Test',
            'price' => 25000,
            'is_active' => true,
        ]);

        $saturday = '2026-11-28';

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'items' => [
                    [
                        'menu_id' => $menu->id,
                        'service_date' => $saturday,
                        'portion_quantity' => 2,
                    ]
                ]
            ]);

        $response->assertSessionHasErrors(['items']);
        $this->assertDatabaseMissing('orders', ['user_id' => $customer->id]);

        Carbon::setTestNow();
    }

    public function test_customer_can_checkout_menu_for_weekday(): void
    {
        Carbon::setTestNow('2026-11-23 09:00:00'); // Monday

        $customer = User::create([
            'name' => 'Customer Valid',
            'email' => 'customer-valid@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        $menu = Menu::create([
            'name' => 'Menu Weekday Test',
            'price' => 25000,
            'is_active' => true,
        ]);

        $friday = '2026-11-27';

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'items' => [
                    [
                        'menu_id' => $menu->id,
                        'service_date' => $friday,
                        'portion_quantity' => 1,
                    ]
                ]
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', ['user_id' => $customer->id]);

        Carbon::setTestNow();
    }

    public function test_customer_on_sunday_can_view_and_order_next_week_monday_and_other_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 17:35:00', 'Asia/Jakarta')); // Sunday afternoon (Jakarta time)

        $customer = User::create([
            'name' => 'Customer Sunday',
            'email' => 'customer-sunday@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        $menuMon = Menu::create([
            'name' => 'Menu Senin Depan',
            'price' => 30000,
            'is_active' => true,
        ]);

        $menuTue = Menu::create([
            'name' => 'Menu Selasa Depan',
            'price' => 35000,
            'is_active' => true,
        ]);

        $nextMonday = '2026-11-30';
        $nextTuesday = '2026-12-01';

        DailyMenu::create([
            'menu_id' => $menuMon->id,
            'service_date' => $nextMonday,
        ]);

        DailyMenu::create([
            'menu_id' => $menuTue->id,
            'service_date' => $nextTuesday,
        ]);

        $this->actingAs($customer)
            ->get(route('catalog'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Catalog/Index')
                ->where('currentWeekStart', $nextMonday)
                ->where('isNextWeek', true)
                ->has('menus', 2)
                ->where('menus.0.service_date', $nextMonday)
                ->where('menus.0.is_orderable', true)
                ->where('menus.1.service_date', $nextTuesday)
                ->where('menus.1.is_orderable', true)
            );

        Carbon::setTestNow();
    }
}
