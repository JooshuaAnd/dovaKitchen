<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    LayoutDashboard,
    Wallet,
    Calendar,
    Users,
    ReceiptText,
    AlertCircle,
    ArrowUpRight,
    ChefHat,
    CheckCircle2,
    Clock,
    XCircle,
    Flame,
    Tag,
    ShieldAlert
} from 'lucide-vue-next';

// Props dari DashboardController@index ([GET] /admin):
// - financials: pendapatan hari/minggu/bulan/total & nominal menunggu verifikasi
// - kitchen: target porsi masak hari ini, besok, dan jadwal mingguan
// - customerHealth: statistik jumlah pelanggan per segmen RFM (dari RfmService)
// - insights: top 5 menu, top 5 alergen pelanggan, & 5 pesanan terbaru
const props = defineProps({
    financials: {
        type: Object,
        default: () => ({
            today_revenue: 0,
            week_revenue: 0,
            month_revenue: 0,
            all_time_revenue: 0,
            awaiting_verification_amount: 0,
            awaiting_verification_count: 0,
            total_discounts_given: 0,
            paid_orders_count: 0,
            total_portions_sold: 0,
        })
    },
    kitchen: {
        type: Object,
        default: () => ({
            today: { date: '', day_name: '', total_portions: 0, menus: [] },
            tomorrow: { date: '', day_name: '', total_portions: 0, menus: [] },
            weekly_schedule: [],
            week_range: { start: '', end: '' },
            pending_verification_count: 0,
        })
    },
    customerHealth: {
        type: Object,
        default: () => ({
            total_customers: 0,
            active_customers: 0,
            inactive_customers: 0,
            unpurchased_customers: 0,
            loyal_customers: 0,
            big_spenders: 0,
            regular_customers: 0,
            new_customers: 0,
            active_rate: 0,
        })
    },
    insights: {
        type: Object,
        default: () => ({
            top_menus: [],
            top_allergens: [],
            recent_orders: [],
        })
    }
});

// Helper format angka harga ke format Rupiah (IDR)
const formatPrice = (price) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(price || 0));
};

const dayNameId = (day) => ({
    Monday: 'Senin',
    Tuesday: 'Selasa',
    Wednesday: 'Rabu',
    Thursday: 'Kamis',
    Friday: 'Jumat',
    Saturday: 'Sabtu',
    Sunday: 'Minggu',
}[day] || day);

const statusBadge = (status) => ({
    paid: { label: 'Lunas', cls: 'bg-emerald-100 text-emerald-800 border-emerald-200' },
    awaiting_verification: { label: 'Perlu Verifikasi', cls: 'bg-amber-100 text-amber-800 border-amber-300 animate-pulse' },
    rejected: { label: 'Ditolak', cls: 'bg-rose-100 text-rose-800 border-rose-200' },
}[status] || { label: status, cls: 'bg-gray-100 text-gray-700 border-gray-200' });
</script>

<template>
    <Head title="Admin - Dashboard Bisnis" />

    <AdminLayout>
        <div class="py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">
                        <LayoutDashboard class="w-4 h-4 text-gray-900" />
                        <span>Pusat Kendali Bisnis</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">Dashboard Dova Kitchen</h1>
                    <p class="mt-1 text-sm text-gray-600">
                        Ringkasan arus kas riil, target operasional dapur, rekam kesehatan pelanggan, dan verifikasi pesanan.
                    </p>
                </div>

                <!-- Tombol Pintasan Verifikasi: navigasi Inertia [GET] ke /admin/orders (OrderVerificationController@index) -->
                <div class="flex items-center gap-2">
                    <Link
                        href="/admin/orders"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold bg-gray-900 text-white hover:bg-gray-800 shadow-sm transition-colors"
                    >
                        <ReceiptText class="w-4 h-4" />
                        <span>Verifikasi Pesanan</span>
                    </Link>
                </div>
            </div>

            <!-- Action Banner: Pesanan Menunggu Verifikasi -->
            <div
                v-if="financials.awaiting_verification_count > 0"
                class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
            >
                <div class="flex items-start sm:items-center gap-3.5">
                    <div class="p-2.5 bg-amber-100 rounded-xl text-amber-700 shrink-0">
                        <AlertCircle class="w-6 h-6" />
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-amber-900">
                            Ada {{ financials.awaiting_verification_count }} Pesanan Menunggu Verifikasi Bukti Pembayaran
                        </h2>
                        <p class="text-xs text-amber-700 mt-0.5">
                            Total dana sebesar <strong class="font-bold underline">{{ formatPrice(financials.awaiting_verification_amount) }}</strong> siap dikonfirmasi agar masuk ke jadwal masak dapur.
                        </p>
                    </div>
                </div>
                <Link
                    href="/admin/orders"
                    class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-amber-600 text-white hover:bg-amber-700 transition-colors shadow-sm"
                >
                    <span>Cek Bukti Transfer</span>
                    <ArrowUpRight class="w-4 h-4" />
                </Link>
            </div>

            <!-- SECTION 1: ARUS KAS & FINANSIAL -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-black text-gray-900 flex items-center gap-2">
                        <Wallet class="w-5 h-5 text-gray-800" />
                        <span>1. Arus Kas & Pendapatan Riil (Pesanan Lunas)</span>
                    </h2>
                </div>

                <!-- 4 Kartu Kas Utama -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Hari Ini -->
                    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm hover:border-gray-300 transition-all">
                        <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-gray-500">
                            <span>Kas Hari Ini</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">Hari ini</span>
                        </div>
                        <p class="mt-2 text-2xl font-black text-gray-900">{{ formatPrice(financials.today_revenue) }}</p>
                        <p class="mt-1 text-xs text-gray-500">Uang masuk transaksi lunas hari ini</p>
                    </div>

                    <!-- Minggu Ini -->
                    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm hover:border-gray-300 transition-all">
                        <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-gray-500">
                            <span>Kas Minggu Ini</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] bg-blue-50 text-blue-700 font-bold border border-blue-200">Senin–Jumat</span>
                        </div>
                        <p class="mt-2 text-2xl font-black text-gray-900">{{ formatPrice(financials.week_revenue) }}</p>
                        <p class="mt-1 text-xs text-gray-500">Akumulasi periode minggu berjalan</p>
                    </div>

                    <!-- Bulan Ini -->
                    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm hover:border-gray-300 transition-all">
                        <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-gray-500">
                            <span>Kas Bulan Ini</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] bg-indigo-50 text-indigo-700 font-bold border border-indigo-200">Bulan Ini</span>
                        </div>
                        <p class="mt-2 text-2xl font-black text-gray-900">{{ formatPrice(financials.month_revenue) }}</p>
                        <p class="mt-1 text-xs text-gray-500">Total pendapatan bulan berjalan</p>
                    </div>

                    <!-- Total All Time -->
                    <div class="bg-white rounded-2xl p-5 border border-gray-200 shadow-sm hover:border-gray-300 transition-all">
                        <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-gray-500">
                            <span>Total Kas Riil</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] bg-gray-100 text-gray-700 font-bold border border-gray-200">All-time</span>
                        </div>
                        <p class="mt-2 text-2xl font-black text-gray-900">{{ formatPrice(financials.all_time_revenue) }}</p>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ financials.paid_orders_count }} pesanan lunas • {{ financials.total_portions_sold }} porsi
                        </p>
                    </div>
                </div>

                <!-- Bar Informasi Pendukung: Dana Verifikasi & Diskon -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-gradient-to-r from-amber-50 to-orange-50 rounded-xl p-4 border border-amber-200 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-amber-900">Dana Menunggu Verifikasi Transfer</span>
                            <p class="text-lg font-black text-amber-950 mt-0.5">
                                {{ formatPrice(financials.awaiting_verification_amount) }}
                            </p>
                            <span class="text-xs text-amber-700">{{ financials.awaiting_verification_count }} bukti transfer belum di-approve</span>
                        </div>
                        <Link href="/admin/orders" class="text-xs font-bold text-amber-900 bg-white px-3 py-1.5 rounded-lg border border-amber-300 hover:bg-amber-100 transition-colors">
                            Buka Pesanan &rarr;
                        </Link>
                    </div>

                    <div class="bg-gradient-to-r from-purple-50 to-pink-50 rounded-xl p-4 border border-purple-200 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-purple-900">Total Potongan Diskon / Voucher Terpakai</span>
                            <p class="text-lg font-black text-purple-950 mt-0.5">
                                {{ formatPrice(financials.total_discounts_given) }}
                            </p>
                            <span class="text-xs text-purple-700">Akumulasi diskon promo yang dimanfaatkan pelanggan</span>
                        </div>
                        <Link href="/admin/vouchers" class="text-xs font-bold text-purple-900 bg-white px-3 py-1.5 rounded-lg border border-purple-300 hover:bg-purple-100 transition-colors">
                            Kelola Voucher &rarr;
                        </Link>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: OPERASIONAL DAPUR HARIAN -->
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-black text-gray-900 flex items-center gap-2">
                            <ChefHat class="w-5 h-5 text-gray-800" />
                            <span>2. Target Masak Dapur (Hanya Pesanan Lunas)</span>
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">Porsi yang sudah dibayar dan wajib disiapkan untuk hari ini dan besok.</p>
                    </div>
                    <!-- Tombol Pintasan Verifikasi: navigasi Inertia [GET] ke /admin/orders (OrderVerificationController@index) -->
                <div class="flex items-center gap-2">
                        <Link
                            href="/admin/kitchen-report"
                            class="inline-flex items-center gap-1 text-xs font-bold text-gray-700 hover:text-gray-900 px-3 py-1.5 rounded-lg border border-gray-300 bg-white"
                        >
                            <span>Laporan Dapur Lengkap</span>
                            <ArrowUpRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Target Hari Ini -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-red-600 block">Jadwal Masak Hari Ini</span>
                                    <h3 class="text-base font-black text-gray-900">
                                        {{ dayNameId(kitchen.today.day_name) }}, {{ kitchen.today.date }}
                                    </h3>
                                </div>
                                <div class="text-right">
                                    <span class="text-3xl font-black text-gray-900">{{ kitchen.today.total_portions }}</span>
                                    <span class="text-xs text-gray-500 block font-semibold">Total Porsi</span>
                                </div>
                            </div>

                            <div class="mt-4 space-y-2">
                                <div v-if="kitchen.today.menus.length === 0" class="text-xs text-gray-400 italic py-4 text-center">
                                    Tidak ada menu yang dijadwalkan atau pesanan lunas untuk hari ini.
                                </div>
                                <div
                                    v-for="menu in kitchen.today.menus"
                                    :key="menu.id"
                                    class="flex items-center justify-between p-2.5 rounded-xl bg-gray-50 border border-gray-100"
                                >
                                    <span class="text-xs sm:text-sm font-semibold text-gray-800">{{ menu.name }}</span>
                                    <span class="text-xs sm:text-sm font-black text-gray-900 bg-white px-2.5 py-1 rounded-lg border border-gray-200">
                                        {{ menu.portions }} porsi
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                            <span>Status: Siap dimasak & dikirim</span>
                            <Link href="/admin/weekly-management" class="font-bold text-gray-700 hover:text-gray-900 underline">
                                Kelola Jadwal
                            </Link>
                        </div>
                    </div>

                    <!-- Target Besok -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600 block">Persiapan Masak Besok</span>
                                    <h3 class="text-base font-black text-gray-900">
                                        {{ dayNameId(kitchen.tomorrow.day_name) }}, {{ kitchen.tomorrow.date }}
                                    </h3>
                                </div>
                                <div class="text-right">
                                    <span class="text-3xl font-black text-gray-900">{{ kitchen.tomorrow.total_portions }}</span>
                                    <span class="text-xs text-gray-500 block font-semibold">Total Porsi</span>
                                </div>
                            </div>

                            <div class="mt-4 space-y-2">
                                <div v-if="kitchen.tomorrow.menus.length === 0" class="text-xs text-gray-400 italic py-4 text-center">
                                    Belum ada pesanan lunas atau menu yang dijadwalkan untuk besok.
                                </div>
                                <div
                                    v-for="menu in kitchen.tomorrow.menus"
                                    :key="menu.id"
                                    class="flex items-center justify-between p-2.5 rounded-xl bg-gray-50 border border-gray-100"
                                >
                                    <span class="text-xs sm:text-sm font-semibold text-gray-800">{{ menu.name }}</span>
                                    <span class="text-xs sm:text-sm font-black text-gray-900 bg-white px-2.5 py-1 rounded-lg border border-gray-200">
                                        {{ menu.portions }} porsi
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                            <span>Persiapan bahan baku & bumbu</span>
                            <Link href="/admin/kitchen-report" class="font-bold text-gray-700 hover:text-gray-900 underline">
                                Rincian Pesanan
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 3: KESEHATAN BASIS PELANGGAN (CRM & RFM) -->
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-black text-gray-900 flex items-center gap-2">
                            <Users class="w-5 h-5 text-gray-800" />
                            <span>3. Distribusi 6 Segmen Pelanggan (CRM Engine)</span>
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Total {{ customerHealth.total_customers }} akun terdaftar • {{ customerHealth.active_customers }} pelanggan aktif ({{ customerHealth.active_rate }}% basis data)
                        </p>
                    </div>
                    <Link
                        href="/admin/users"
                        class="inline-flex items-center gap-1 text-xs font-bold text-gray-700 hover:text-gray-900 px-3 py-1.5 rounded-lg border border-gray-300 bg-white"
                    >
                        <span>Kelola & Terbitkan Voucher RFM</span>
                        <ArrowUpRight class="w-3.5 h-3.5" />
                    </Link>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
                    <!-- 1. Pelanggan Baru -->
                    <Link href="/admin/users" class="bg-white rounded-2xl p-4 border border-gray-200 shadow-sm hover:border-gray-400 transition-colors">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block truncate">Pelanggan Baru</span>
                        <p class="text-2xl font-black text-gray-900 mt-1">{{ customerHealth.new_customers }}</p>
                        <span class="text-[11px] text-gray-500 mt-1 block truncate">Akun ≤ 14 hari</span>
                    </Link>

                    <!-- 2. Belum Belanja -->
                    <Link href="/admin/users" class="bg-white rounded-2xl p-4 border border-gray-200 shadow-sm hover:border-gray-400 transition-colors">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block truncate">Belum Belanja</span>
                        <p class="text-2xl font-black text-gray-900 mt-1">{{ customerHealth.unpurchased_customers }}</p>
                        <span class="text-[11px] text-gray-500 mt-1 block truncate">Tanpa transaksi</span>
                    </Link>

                    <!-- 3. Pelanggan Loyal -->
                    <Link href="/admin/users" class="bg-gray-900 text-white rounded-2xl p-4 shadow-sm hover:bg-gray-800 transition-colors">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-300 block truncate">Pelanggan Loyal</span>
                        <p class="text-2xl font-black text-white mt-1">{{ customerHealth.loyal_customers }}</p>
                        <span class="text-[11px] text-gray-300 mt-1 block truncate">Order ≥ 3x</span>
                    </Link>

                    <!-- 4. Big Spender -->
                    <Link href="/admin/users" class="bg-white rounded-2xl p-4 border border-gray-200 shadow-sm hover:border-gray-400 transition-colors">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block truncate">Big Spender</span>
                        <p class="text-2xl font-black text-gray-900 mt-1">{{ customerHealth.big_spenders }}</p>
                        <span class="text-[11px] text-gray-500 mt-1 block truncate">Avg. ≥ Rp 150rb</span>
                    </Link>

                    <!-- 5. Pembeli Reguler -->
                    <Link href="/admin/users" class="bg-white rounded-2xl p-4 border border-gray-200 shadow-sm hover:border-gray-400 transition-colors">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700 block truncate">Pembeli Reguler</span>
                        <p class="text-2xl font-black text-gray-900 mt-1">{{ customerHealth.regular_customers }}</p>
                        <span class="text-[11px] text-gray-500 mt-1 block truncate">Aktif ≤ 30 hari</span>
                    </Link>

                    <!-- 6. Tidak Aktif -->
                    <Link href="/admin/users" class="bg-rose-50/70 rounded-2xl p-4 border border-rose-200 shadow-sm hover:border-rose-300 transition-colors">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-800 block truncate">Tidak Aktif</span>
                        <p class="text-2xl font-black text-rose-950 mt-1">{{ customerHealth.inactive_customers }}</p>
                        <span class="text-[11px] font-semibold text-rose-700 mt-1 block truncate">Recency &gt; 30 hari</span>
                    </Link>
                </div>
            </div>

            <!-- SECTION 4: QUICK INSIGHTS (TOP 5 MENU, ALERGEN, 5 TRANSAKSI TERAKHIR) -->
            <div class="space-y-4">
                <h2 class="text-lg font-black text-gray-900 flex items-center gap-2">
                    <Flame class="w-5 h-5 text-gray-800" />
                    <span>4. Quick Insights & Data Terkini</span>
                </h2>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Top 5 Menu Terlaris -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-sm font-black uppercase tracking-wider text-gray-900">5 Menu Paling Laris</h3>
                            <Link href="/admin/menus" class="text-xs font-bold text-gray-600 hover:text-gray-900">
                                Semua Menu &rarr;
                            </Link>
                        </div>

                        <div v-if="insights.top_menus.length === 0" class="text-xs text-gray-400 italic py-6 text-center">
                            Belum ada riwayat pesanan lunas.
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="(menu, idx) in insights.top_menus"
                                :key="menu.id"
                                class="flex items-center justify-between text-xs"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-5 h-5 rounded-full bg-gray-100 text-gray-700 font-bold flex items-center justify-center text-[10px] shrink-0">
                                        {{ idx + 1 }}
                                    </span>
                                    <div class="truncate">
                                        <p class="font-bold text-gray-900 truncate">{{ menu.name }}</p>
                                        <p class="text-[11px] text-gray-500">{{ formatPrice(menu.price) }}</p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-black text-gray-900 block">{{ menu.total_portions }} porsi</span>
                                    <span class="text-[10px] text-emerald-700 font-semibold">{{ formatPrice(menu.total_revenue) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top 5 Pantangan Alergi Terbanyak -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-sm font-black uppercase tracking-wider text-gray-900">5 Pantangan Terbanyak</h3>
                            <span class="text-xs text-gray-500">Basis Pelanggan</span>
                        </div>

                        <div v-if="insights.top_allergens.length === 0" class="text-xs text-gray-400 italic py-6 text-center">
                            Belum ada data alergen yang dipantang.
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="(allergen, idx) in insights.top_allergens"
                                :key="allergen.id"
                                class="flex items-center justify-between text-xs"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-5 h-5 rounded-full bg-red-50 text-red-700 font-bold flex items-center justify-center text-[10px] shrink-0 border border-red-200">
                                        {{ idx + 1 }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-gray-900">{{ allergen.name }}</p>
                                        <p class="text-[11px] text-gray-500">{{ allergen.category || 'Bahan Baku' }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-red-100 text-red-800 border border-red-200">
                                        {{ allergen.users_count }} Pelanggan
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 5 Transaksi Terakhir Masuk -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-sm font-black uppercase tracking-wider text-gray-900">5 Transaksi Terkini</h3>
                            <Link href="/admin/orders" class="text-xs font-bold text-gray-600 hover:text-gray-900">
                                Semua &rarr;
                            </Link>
                        </div>

                        <div v-if="insights.recent_orders.length === 0" class="text-xs text-gray-400 italic py-6 text-center">
                            Belum ada transaksi yang masuk.
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="order in insights.recent_orders"
                                :key="order.id"
                                class="p-2.5 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-between text-xs"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-black text-gray-900 font-mono">{{ order.order_code }}</span>
                                        <span :class="['px-1.5 py-0.5 rounded text-[10px] font-bold border', statusBadge(order.payment_status).cls]">
                                            {{ statusBadge(order.payment_status).label }}
                                        </span>
                                    </div>
                                    <p class="text-gray-600 truncate mt-0.5">{{ order.user_name }} • {{ order.items_count }} porsi</p>
                                    <span class="text-[10px] text-gray-400 block">{{ order.created_at }}</span>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-black text-gray-900 block">{{ formatPrice(order.total_amount) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
