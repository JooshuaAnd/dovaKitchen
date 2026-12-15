<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { LayoutDashboard, Utensils, ReceiptText, ChefHat, LogOut, Menu as MenuIcon, X, Calendar, Users, Ticket, Sparkles } from 'lucide-vue-next';

// State untuk membuka/menutup sidebar versi mobile
const isMobileMenuOpen = ref(false);

// Daftar item navigasi sidebar Admin.
// Ketika salah satu diklik (via <Link> Inertia), browser mengirim request GET ke 'href'
// -> dicocokkan di routes/web.php -> dicek middleware ['auth', 'is_admin'] -> masuk Controller terkait.
const navItems = [
    { name: 'Dashboard', href: '/admin', icon: LayoutDashboard, exact: true },
    // Item Manajemen Menu: mengarah ke [GET] /admin/menus (admin.menus.index -> MenuController@index)
    { name: 'Manajemen Menu', href: '/admin/menus', icon: Utensils },
    { name: 'Manajemen Mingguan', href: '/admin/weekly-management', icon: Calendar },
    { name: 'Laporan Pemesanan', href: '/admin/kitchen-report', icon: ChefHat },
    { name: 'Verifikasi Pesanan', href: '/admin/orders', icon: ReceiptText },
    { name: 'Manajemen Pengguna', href: '/admin/users', icon: Users },
    { name: 'Manajemen Voucher', href: '/admin/vouchers', icon: Ticket },
    { name: 'Kampanye CRM', href: '/admin/crm-campaigns', icon: Sparkles },
];

// Mengambil URL tujuan dari object item menu
const itemHref = (item) => item.href;
// Menentukan apakah menu sidebar sedang aktif berdasarkan URL halaman saat ini ($page.url)
const isActiveItem = (item, pageUrl) => {
    const cleanUrl = pageUrl.split('?')[0];
    return item.exact ? cleanUrl === item.href : cleanUrl.startsWith(item.href);
};

// Fungsi Logout: mengirim request [POST] ke route 'logout' (/logout) untuk mengakhiri sesi admin
const logout = () => {
    isMobileMenuOpen.value = false;
    try {
        localStorage.clear();
    } catch {}
    router.post(route('logout'), {}, {
        onFinish: () => {
            window.location.href = '/';
        },
        onError: () => {
            window.location.href = '/logout';
        }
    });
};
</script>

<template>
    <div class="min-h-screen bg-gray-900 flex text-white">
        <!-- Sidebar for Desktop -->
        <aside class="hidden lg:flex flex-col w-64 bg-gray-900 border-r border-gray-800 fixed inset-y-0 z-40">
            <div class="flex items-center justify-center h-20 border-b border-gray-800 px-6">
                <Link :href="route('admin.dashboard')" class="flex items-center space-x-2 text-white">
                    <span class="text-2xl font-black tracking-tight">Dova Kitchen</span>
                </Link>
            </div>

            <!-- Daftar link menu sidebar desktop: memakai <Link> Inertia agar berpindah halaman tanpa reload penuh -->
            <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
                <Link
                    v-for="item in navItems"
                    :key="item.name"
                    :href="itemHref(item)"
                    :class="[
                        isActiveItem(item, $page.url)
                            ? 'bg-blue-600/10 text-blue-400'
                            : 'text-gray-400 hover:bg-gray-800 hover:text-white',
                        'group flex items-center px-3 py-3 text-sm font-medium rounded-xl transition-colors'
                    ]"
                >
                    <component 
                        :is="item.icon" 
                        :class="[
                            isActiveItem(item, $page.url) ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300',
                            'flex-shrink-0 -ml-1 mr-3 h-5 w-5 transition-colors'
                        ]" 
                        aria-hidden="true" 
                    />
                    <span class="truncate">{{ item.name }}</span>
                </Link>
            </nav>
            
            <div class="p-4 border-t border-gray-800">
                <button 
                    type="button"
                    @click="logout"
                    class="flex w-full items-center justify-center px-3 py-2 text-xs font-bold text-red-400 rounded-xl hover:bg-red-500/10 hover:text-red-300 transition-colors group border border-red-500/30 cursor-pointer"
                >
                    <LogOut class="mr-2 h-4 w-4" />
                    Keluar (Logout)
                </button>
            </div>
        </aside>

        <!-- Mobile Header -->
        <div class="lg:hidden fixed top-0 left-0 right-0 h-16 bg-gray-900 border-b border-gray-800 z-50 flex items-center justify-between px-4">
            <Link :href="route('admin.dashboard')" class="flex items-center space-x-2 text-white">
                <span class="text-xl font-black tracking-tight">Dova Kitchen</span>
            </Link>
            <button @click="isMobileMenuOpen = !isMobileMenuOpen" class="text-gray-400 hover:text-white p-2">
                <X v-if="isMobileMenuOpen" class="w-6 h-6" />
                <MenuIcon v-else class="w-6 h-6" />
            </button>
        </div>

        <!-- Mobile Menu Overlay -->
        <div v-if="isMobileMenuOpen" class="lg:hidden fixed inset-0 z-40 bg-black/60 backdrop-blur-sm" @click="isMobileMenuOpen = false"></div>
        <div 
            :class="[
                'lg:hidden fixed inset-y-0 left-0 w-64 bg-gray-900 z-50 transform transition-transform duration-300 ease-in-out border-r border-gray-800',
                isMobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
            ]"
        >
            <div class="h-16 flex items-center px-6 border-b border-gray-800">
                <span class="text-xl font-black text-white tracking-tight">Dova Kitchen</span>
            </div>
            <nav class="px-4 py-6 space-y-2">
                <Link
                    v-for="item in navItems"
                    :key="item.name"
                    :href="itemHref(item)"
                    @click="isMobileMenuOpen = false"
                    :class="[
                        isActiveItem(item, $page.url)
                            ? 'bg-blue-600/10 text-blue-400'
                            : 'text-gray-400 hover:bg-gray-800 hover:text-white',
                        'group flex items-center px-3 py-3 text-base font-medium rounded-xl transition-colors'
                    ]"
                >
                    <component :is="item.icon" class="mr-4 h-6 w-6" />
                    {{ item.name }}
                </Link>
                <div class="border-t border-gray-800 pt-4 mt-4">
                    <button 
                        type="button"
                        @click="logout"
                        class="flex w-full items-center justify-center px-3 py-3 text-sm font-bold text-red-400 rounded-xl hover:bg-red-500/10 hover:text-red-300 transition-colors border border-red-500/30 cursor-pointer"
                    >
                        <LogOut class="mr-3 h-5 w-5" />
                        Keluar (Logout)
                    </button>
                </div>
            </nav>
        </div>

        <!-- Main Content: area dinamis tempat halaman anak (misal Menus/Index.vue, Create.vue, Edit.vue) dirender via <slot /> -->
        <main class="flex-1 min-w-0 lg:ml-64 pt-16 lg:pt-0 min-h-screen bg-gray-50 text-gray-900">
            <slot />
        </main>
    </div>
</template>
