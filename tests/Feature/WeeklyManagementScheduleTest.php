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

    public function test_admin_can_view_weekly_management_with_all_7_days_including_weekend(): void
    {
        Carbon::setTestNow('2026-11-23 09:00:00'); // Monday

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
                ->has('weekDates', 7)
                ->where('weekDates.0.day_name', 'Monday')
                ->where('weekDates.4.day_name', 'Friday')
                ->where('weekDates.5.day_name', 'Saturday')
                ->where('weekDates.5.date', '2026-11-28')
                ->where('weekDates.6.day_name', 'Sunday')
                ->where('weekDates.6.date', '2026-11-29')
            );

        Carbon::setTestNow();
    }

    public function test_admin_can_schedule_menu_for_saturday_and_sunday(): void
    {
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

        $this->actingAs($admin)
            ->post(route('admin.weekly-management.update'), [
                'date' => $saturday,
                'menu_ids' => [$menu->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('daily_menus', [
            'menu_id' => $menu->id,
            'service_date' => $saturday,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.weekly-management.update'), [
                'date' => $sunday,
                'menu_ids' => [$menu->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('daily_menus', [
            'menu_id' => $menu->id,
            'service_date' => $sunday,
        ]);
    }

    public function test_customer_catalog_displays_weekend_menus(): void
    {
        Carbon::setTestNow('2026-11-23 09:00:00'); // Monday

        $customer = User::create([
            'name' => 'Customer Weekend',
            'email' => 'customer@dovakitchen.com',
            'password' => bcrypt('password'),
            'is_admin' => false,
        ]);

        $menu = Menu::create([
            'name' => 'Sop Iga Spesial Minggu',
            'price' => 45000,
            'is_active' => true,
        ]);

        $sunday = '2026-11-29';
        DailyMenu::create([
            'menu_id' => $menu->id,
            'service_date' => $sunday,
        ]);

        $this->actingAs($customer)
            ->get(route('catalog'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Catalog/Index')
                ->has('menus', 1)
                ->where('menus.0.service_date', $sunday)
                ->where('menus.0.service_day', 'sunday')
                ->where('menus.0.name', 'Sop Iga Spesial Minggu')
            );

        Carbon::setTestNow();
    }
}
