<?php

namespace Database\Seeders;

use App\Models\Menu\Menu;
use App\Models\Spatie\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class SuperadminMenuSeeder extends Seeder
{
    public $role;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->role = Role::where('name', 'superadmin')->first();
        Menu::where('role_id', $this->role->id)->delete();

        // Clear cache
        Cache::forget('menus:role:'.$this->role->id);

        // Create menu
        $this->dashboardMenu();
        $this->supportMenu();
        $this->orderMenu();
        $this->ppobMenu();
        $this->webMenu();
        $this->settingMenu();
        $this->managementMenu();
    }

    public function dashboardMenu()
    {
        Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Dasbor',
            'url' => '/cms/dashboard',
            'icon' => 'LayoutGrid',
            'order' => 1,
            'active_pattern' => '/cms/dashboard',
            'status' => 1,
        ]);
    }

    public function supportMenu()
    {
        Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Live Chat CS',
            'url' => '/cms/support/chats',
            'icon' => 'Headphones',
            'order' => 4,
            'active_pattern' => '/cms/support',
            'status' => 1,
        ]);
    }

    public function orderMenu()
    {
        Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Pesanan Top Up',
            'url' => '/cms/order/topup-orders',
            'icon' => 'ShoppingCart',
            'order' => 5,
            'active_pattern' => '/cms/order/topup-orders',
            'status' => 1,
        ]);
        Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Pesanan Hadiah',
            'url' => '/cms/order/gift-orders',
            'icon' => 'Gift',
            'order' => 6,
            'active_pattern' => '/cms/order/gift-orders',
            'status' => 1,
        ]);
        Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Pesanan Top Up Manual',
            'url' => '/cms/order/manual-topup-orders',
            'icon' => 'CreditCard',
            'order' => 7,
            'active_pattern' => '/cms/order/manual-topup-orders',
            'status' => 1,
        ]);
        Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Arsip Pesanan',
            'url' => '/cms/order/archives',
            'icon' => 'Archive',
            'order' => 8,
            'active_pattern' => '/cms/order/archives',
            'status' => 1,
        ]);
    }

    public function ppobMenu()
    {
        $ppob = Menu::create([
            'role_id' => $this->role->id,
            'name' => 'PPOB',
            'url' => '#',
            'icon' => 'Box',
            'order' => 10,
            'active_pattern' => '/cms/ppob',
            'status' => 1,
        ]);
        $ppob->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Kategori',
            'url' => '/cms/ppob/categories',
            'order' => 1,
            'active_pattern' => '/cms/ppob/categories',
            'status' => 1,
        ]);
        $ppob->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Merek',
            'url' => '/cms/ppob/brands',
            'order' => 2,
            'active_pattern' => '/cms/ppob/brands',
            'status' => 1,
        ]);
        $ppob->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Produk',
            'url' => '/cms/ppob/products',
            'order' => 3,
            'active_pattern' => '/cms/ppob/products',
            'status' => 1,
        ]);
        $ppob->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Migrasi Produk',
            'url' => '/cms/ppob/import-digiflazz',
            'order' => 4,
            'active_pattern' => '/cms/ppob/import-digiflazz',
            'status' => 1,
        ]);
    }

    public function webMenu()
    {
        $web = Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Web',
            'url' => '#',
            'icon' => 'Globe',
            'order' => 20,
            'active_pattern' => '/cms/web',
            'status' => 1,
        ]);
        $web->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Banner',
            'url' => '/cms/web/sliders',
            'order' => 1,
            'active_pattern' => '/cms/web/sliders',
            'status' => 1,
        ]);
        $web->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'FAQ',
            'url' => '/cms/web/faqs',
            'order' => 2,
            'active_pattern' => '/cms/web/faqs',
            'status' => 1,
        ]);
        $web->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Voucher',
            'url' => '/cms/web/vouchers',
            'order' => 3,
            'active_pattern' => '/cms/web/vouchers',
            'status' => 1,
        ]);
    }

    public function settingMenu()
    {
        Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Pengaturan',
            'url' => '/cms/setting/settings',
            'icon' => 'Settings',
            'order' => 30,
            'active_pattern' => '/cms/setting/settings',
            'status' => 1,
        ]);
    }

    public function managementMenu()
    {
        $management = Menu::create([
            'role_id' => $this->role->id,
            'name' => 'Manajemen',
            'url' => '#',
            'icon' => 'Folder',
            'order' => 999,
            'active_pattern' => '/cms/management',
            'status' => 1,
        ]);
        $management->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Hak Akses',
            'url' => '/cms/management/permissions',
            'order' => 1,
            'active_pattern' => '/cms/management/permissions',
            'status' => 1,
        ]);
        $management->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Peran',
            'url' => '/cms/management/roles',
            'order' => 2,
            'active_pattern' => '/cms/management/roles',
            'status' => 1,
        ]);
        $management->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Menu',
            'url' => '/cms/management/menus',
            'order' => 3,
            'active_pattern' => '/cms/management/menus',
            'status' => 1,
        ]);
        $management->subMenu()->create([
            'role_id' => $this->role->id,
            'name' => 'Pengguna',
            'url' => '/cms/management/users',
            'order' => 4,
            'active_pattern' => '/cms/management/users',
            'status' => 1,
        ]);
    }
}
