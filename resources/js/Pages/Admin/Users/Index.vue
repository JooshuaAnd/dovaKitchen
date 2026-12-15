<script setup>
import { ref, computed, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    Users, 
    Trash2, 
    Eye, 
    Search, 
    ChevronLeft, 
    ChevronRight,
    MessageCircle,
    Download,
    Pencil
} from 'lucide-vue-next';
import dayjs from 'dayjs';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import UserDetailModal from './Partials/UserDetailModal.vue';
import WhatsAppModal from './Partials/WhatsAppModal.vue';
import UserEditModal from './Partials/UserEditModal.vue';

// Props dari UserController@index ([GET] /admin/users):
// - users: daftar pelanggan lengkap dengan hasil analisis RFM (rfm.segment, score_r/f/m), orders, vouchers, & allergens
// - summary: KPI ringkasan per segmen RFM
// - voucherTemplates: template voucher yang bisa diterbitkan dari UserDetailModal.vue
// - allergens: daftar alergen untuk modal edit pelanggan (UserEditModal.vue)
const props = defineProps({
    users: {
        type: Array,
        required: true,
    },
    summary: {
        type: Object,
        default: () => ({})
    },
    voucherTemplates: {
        type: Array,
        default: () => []
    },
    allergens: {
        type: Array,
        default: () => []
    }
});

const formatDate = (date) => {
    return date ? dayjs(date).format('DD MMM YYYY') : '-';
};

const formatDateTime = (date) => {
    return date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-';
};

const formatPrice = (price) => {
    if (!price && price !== 0) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(price);
};

// Filter & Sort state
const searchQuery = ref('');
const selectedSegmentFilter = ref('all');
const sortBy = ref('monetary_desc');

// Pagination state
const perPage = ref(10);
const currentPage = ref(1);

// Detail Modal state
const isDetailModalOpen = ref(false);
const selectedUser = ref(null);

const openDetailModal = (user) => {
    selectedUser.value = user;
    isDetailModalOpen.value = true;
};

// Edit Modal state
const isEditModalOpen = ref(false);
const editSelectedUser = ref(null);

const openEditModal = (user) => {
    editSelectedUser.value = user;
    isEditModalOpen.value = true;
};

const handleEditFromDetail = (user) => {
    isDetailModalOpen.value = false;
    openEditModal(user);
};

// WhatsApp Modal state
const isWaModalOpen = ref(false);
const waSelectedUser = ref(null);

const openWaModal = (user) => {
    waSelectedUser.value = user;
    isWaModalOpen.value = true;
};

// Handler Hapus Pelanggan: tampilkan konfirmasi SweetAlert2 lalu kirim [DELETE] ke route 'admin.users.destroy'
const confirmDelete = (user) => {
    Swal.fire({
        title: 'Hapus User?',
        text: `Apakah Anda yakin untuk menghapus user ini (${user.name || 'Pelanggan'})? Semua riwayat pesanan juga akan terhapus.`,
        icon: 'warning',
        iconColor: '#dc2626',
        showCancelButton: true,
        confirmButtonColor: '#111827',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        customClass: {
            popup: 'rounded-2xl border border-gray-300 shadow-xl',
            confirmButton: 'rounded-xl px-5 py-2.5 font-bold text-sm',
            cancelButton: 'rounded-xl px-5 py-2.5 font-bold text-sm'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('admin.users.destroy', user.id), {
                preserveScroll: true,
                onSuccess: () => {
                    if (isDetailModalOpen.value && selectedUser.value?.id === user.id) {
                        isDetailModalOpen.value = false;
                    }
                    Swal.fire({
                        title: 'Berhasil Dihapus',
                        text: `User "${user.name || 'Pelanggan'}" telah berhasil dihapus.`,
                        icon: 'success',
                        iconColor: '#111827',
                        confirmButtonColor: '#111827',
                        customClass: {
                            popup: 'rounded-2xl border border-gray-300 shadow-xl',
                            confirmButton: 'rounded-xl px-5 py-2.5 font-bold text-sm'
                        }
                    });
                }
            });
        }
    });
};

// Filtered and sorted users
const filteredUsers = computed(() => {
    let result = [...props.users];

    // Search query
    if (searchQuery.value.trim() !== '') {
        const q = searchQuery.value.toLowerCase().trim();
        result = result.filter(u => {
            const nameMatch = u.name?.toLowerCase().includes(q);
            const emailMatch = u.email?.toLowerCase().includes(q);
            const phoneMatch = u.phone?.toLowerCase().includes(q);
            const rfmCodeMatch = u.rfm?.rfm_code?.toLowerCase().includes(q);
            return nameMatch || emailMatch || phoneMatch || rfmCodeMatch;
        });
    }

    // Segment filter
    if (selectedSegmentFilter.value !== 'all') {
        result = result.filter(u => u.rfm?.segment === selectedSegmentFilter.value);
    }

    // Sorting
    result.sort((a, b) => {
        if (sortBy.value === 'monetary_desc') {
            return (b.rfm?.monetary_total_spent || 0) - (a.rfm?.monetary_total_spent || 0);
        } else if (sortBy.value === 'monetary_asc') {
            return (a.rfm?.monetary_total_spent || 0) - (b.rfm?.monetary_total_spent || 0);
        } else if (sortBy.value === 'frequency_desc') {
            return (b.rfm?.frequency_paid_orders || 0) - (a.rfm?.frequency_paid_orders || 0);
        } else if (sortBy.value === 'recency_asc') {
            const aDays = a.rfm?.recency_days ?? 999999;
            const bDays = b.rfm?.recency_days ?? 999999;
            return aDays - bDays;
        } else if (sortBy.value === 'rfm_score_desc') {
            return (b.rfm?.rfm_total_score || 0) - (a.rfm?.rfm_total_score || 0);
        } else if (sortBy.value === 'created_desc') {
            return new Date(b.created_at) - new Date(a.created_at);
        }
        return 0;
    });

    return result;
});

// Reset page when filter changes
watch([searchQuery, selectedSegmentFilter, perPage], () => {
    currentPage.value = 1;
});

const totalPages = computed(() => Math.ceil(filteredUsers.value.length / perPage.value) || 1);

const paginatedUsers = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    return filteredUsers.value.slice(start, start + perPage.value);
});

const startItem = computed(() => {
    if (filteredUsers.value.length === 0) return 0;
    return (currentPage.value - 1) * perPage.value + 1;
});

const endItem = computed(() => {
    return Math.min(currentPage.value * perPage.value, filteredUsers.value.length);
});

// 2-Tone Professional Badge Styling
const getSegmentBadgeStyle = (segment) => {
    if (segment === 'Tidak Aktif') {
        return 'bg-red-50 text-red-700 border border-red-300';
    }
    if (segment === 'Pelanggan Loyal' || segment === 'Big Spender') {
        return 'bg-black text-white border border-black';
    }
    return 'bg-gray-100 text-gray-800 border border-gray-300';
};

const getSegmentSubtitle = (segment) => {
    const map = {
        'Pelanggan Baru': 'Usia akun ≤ 14 hari',
        'Belum Pernah Belanja': 'Belum memiliki transaksi lunas',
        'Pelanggan Loyal': 'Aktif (≤ 30 hari), order ≥ 3x',
        'Big Spender': 'Aktif (≤ 30 hari), avg. ≥ Rp 150rb',
        'Pembeli Reguler': 'Aktif ≤ 30 hari, belanja standar',
        'Tidak Aktif': 'Tidak ada transaksi > 30 hari'
    };
    return map[segment] || 'Status Kustomer';
};

const filterBySegment = (segmentKey) => {
    selectedSegmentFilter.value = segmentKey;
};
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <AdminLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-5">
            <!-- Header Title -->
            <div class="border-b border-gray-200 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center">
                        <Users class="w-6 h-6 mr-2 text-red-600" />
                        Manajemen Pengguna dan Analisis RFM
                    </h1>
                    <p class="text-xs text-gray-500 mt-1">
                        Daftar kustomer, segmentasi matriks RFM, dan pengelolaan voucher diskon personal.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        href="/admin/users/export"
                        class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold transition-colors shadow-sm"
                    >
                        <Download class="w-4 h-4" />
                        <span>Download Excel (CSV)</span>
                    </a>
                </div>
            </div>

            <!-- 1. CORE KPI SUMMARY CARDS (Flat 2-Tone: Hitam, Putih, Merah) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <!-- Total Kustomer -->
                <div class="bg-white p-4 border border-gray-300 rounded-lg flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Total Pelanggan</div>
                        <div class="text-2xl font-black text-gray-900 mt-1">{{ summary.total_customers || 0 }}</div>
                        <div class="text-[11px] text-gray-500 mt-0.5">Akun terdaftar</div>
                    </div>
                </div>

                <!-- Total Pendapatan Valid -->
                <div class="bg-white p-4 border border-gray-300 rounded-lg flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Total Pendapatan</div>
                        <div class="text-2xl font-black text-gray-900 mt-1">{{ formatPrice(summary.total_revenue) }}</div>
                        <div class="text-[11px] text-gray-500 mt-0.5">Transaksi lunas</div>
                    </div>
                </div>

                <!-- Total Transaksi Valid -->
                <div class="bg-white p-4 border border-gray-300 rounded-lg flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Transaksi Valid</div>
                        <div class="text-2xl font-black text-gray-900 mt-1">{{ summary.total_transactions || 0 }} <span class="text-xs font-normal text-gray-500">Order</span></div>
                        <div class="text-[11px] text-gray-500 mt-0.5">Pesanan berhasil</div>
                    </div>
                </div>

                <!-- Pelanggan Aktif -->
                <div class="bg-white p-4 border border-gray-300 rounded-lg flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Pelanggan Aktif</div>
                        <div class="text-2xl font-black text-gray-900 mt-1">{{ summary.active_customers || 0 }}</div>
                        <div class="text-[11px] text-gray-500 mt-0.5">Order ≤ 30 hari terakhir</div>
                    </div>
                </div>
            </div>

            <!-- 2. RFM 6 SEGMENTS GRID (Flat Professional Cards) -->
            <div class="bg-white p-4 border border-gray-300 rounded-lg space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                            Distribusi 6 Segmen RFM Pelanggan
                        </h2>
                        <p class="text-[11px] text-gray-500 mt-0.5">Klik kotak untuk menyaring daftar pelanggan di bawah.</p>
                    </div>
                    <button 
                        v-if="selectedSegmentFilter !== 'all'"
                        @click="selectedSegmentFilter = 'all'" 
                        class="text-[11px] font-bold text-red-600 hover:underline"
                    >
                        Tampilkan Semua Segmen
                    </button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 pt-1">
                    <!-- Pelanggan Baru -->
                    <button 
                        @click="filterBySegment('Pelanggan Baru')"
                        class="p-2.5 border text-left rounded transition-colors"
                        :class="selectedSegmentFilter === 'Pelanggan Baru' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:border-black text-gray-900'"
                    >
                        <div class="text-[10px] font-bold truncate">Pelanggan Baru</div>
                        <div class="text-lg font-black mt-0.5">{{ summary.new_customers_count || 0 }}</div>
                        <div class="text-[9px] opacity-75 truncate">Akun ≤ 14 hari</div>
                    </button>

                    <!-- Belum Pernah Belanja -->
                    <button 
                        @click="filterBySegment('Belum Pernah Belanja')"
                        class="p-2.5 border text-left rounded transition-colors"
                        :class="selectedSegmentFilter === 'Belum Pernah Belanja' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:border-black text-gray-900'"
                    >
                        <div class="text-[10px] font-bold truncate">Belum Belanja</div>
                        <div class="text-lg font-black mt-0.5">{{ summary.unpurchased_customers_count || 0 }}</div>
                        <div class="text-[9px] opacity-75 truncate">Tanpa transaksi</div>
                    </button>

                    <!-- Pelanggan Loyal -->
                    <button 
                        @click="filterBySegment('Pelanggan Loyal')"
                        class="p-2.5 border text-left rounded transition-colors"
                        :class="selectedSegmentFilter === 'Pelanggan Loyal' ? 'bg-black text-white border-black' : 'bg-white border-gray-300 hover:border-black text-gray-900'"
                    >
                        <div class="text-[10px] font-bold truncate">Pelanggan Loyal</div>
                        <div class="text-lg font-black mt-0.5">{{ summary.loyal_customers_count || 0 }}</div>
                        <div class="text-[9px] opacity-75 truncate">Order ≥ 3x</div>
                    </button>

                    <!-- Big Spender -->
                    <button 
                        @click="filterBySegment('Big Spender')"
                        class="p-2.5 border text-left rounded transition-colors"
                        :class="selectedSegmentFilter === 'Big Spender' ? 'bg-black text-white border-black' : 'bg-white border-gray-300 hover:border-black text-gray-900'"
                    >
                        <div class="text-[10px] font-bold truncate">Big Spender</div>
                        <div class="text-lg font-black mt-0.5">{{ summary.big_spenders_count || 0 }}</div>
                        <div class="text-[9px] opacity-75 truncate">Avg. ≥ Rp 150rb</div>
                    </button>

                    <!-- Pembeli Reguler -->
                    <button 
                        @click="filterBySegment('Pembeli Reguler')"
                        class="p-2.5 border text-left rounded transition-colors"
                        :class="selectedSegmentFilter === 'Pembeli Reguler' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white border-gray-300 hover:border-black text-gray-900'"
                    >
                        <div class="text-[10px] font-bold truncate">Pembeli Reguler</div>
                        <div class="text-lg font-black mt-0.5">{{ summary.regular_customers_count || 0 }}</div>
                        <div class="text-[9px] opacity-75 truncate">Aktif ≤ 30 hari</div>
                    </button>

                    <!-- Tidak Aktif -->
                    <button 
                        @click="filterBySegment('Tidak Aktif')"
                        class="p-2.5 border text-left rounded transition-colors"
                        :class="selectedSegmentFilter === 'Tidak Aktif' ? 'bg-red-600 text-white border-red-600' : 'bg-white border-red-300 hover:border-red-600 text-red-700'"
                    >
                        <div class="text-[10px] font-bold truncate">Tidak Aktif</div>
                        <div class="text-lg font-black mt-0.5">{{ summary.inactive_customers_count || 0 }}</div>
                        <div class="text-[9px] opacity-75 truncate">Recency &gt; 30 hari</div>
                    </button>
                </div>
            </div>

            <!-- Search & Filters Toolbar -->
            <div class="bg-white rounded-lg border border-gray-300 p-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                    <!-- Search Input -->
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 absolute left-3 top-2.5 text-gray-400" />
                        <input 
                            v-model="searchQuery" 
                            type="text" 
                            placeholder="Cari nama, email, no HP, atau kode RFM..." 
                            class="w-full pl-9 pr-3 py-1.5 text-xs bg-white border border-gray-300 rounded outline-none focus:border-black"
                        >
                    </div>

                    <!-- RFM Segment Filter -->
                    <div class="sm:w-60">
                        <select 
                            v-model="selectedSegmentFilter" 
                            class="w-full text-xs bg-white border border-gray-300 rounded py-1.5 px-2.5 outline-none focus:border-black cursor-pointer"
                        >
                            <option value="all">Semua Segmen RFM</option>
                            <option value="Pelanggan Baru">Pelanggan Baru (Akun &lt; 7 Hari)</option>
                            <option value="Belum Pernah Belanja">Belum Pernah Belanja</option>
                            <option value="Pelanggan Loyal">Pelanggan Loyal (Frequency Tinggi)</option>
                            <option value="Big Spender">Big Spender (Monetary Tinggi)</option>
                            <option value="Pembeli Reguler">Pembeli Reguler</option>
                            <option value="Tidak Aktif">Tidak Aktif (Recency ≥ 7 Hari)</option>
                        </select>
                    </div>

                    <!-- Sorting -->
                    <div class="sm:w-52">
                        <select 
                            v-model="sortBy" 
                            class="w-full text-xs bg-white border border-gray-300 rounded py-1.5 px-2.5 outline-none focus:border-black cursor-pointer"
                        >
                            <option value="monetary_desc">Monetary Tertinggi</option>
                            <option value="monetary_asc">Monetary Terendah</option>
                            <option value="recency_asc">Recency Terbaru</option>
                            <option value="frequency_desc">Frequency Terbanyak</option>
                            <option value="rfm_score_desc">Total Skor RFM</option>
                            <option value="created_desc">Pendaftaran Terbaru</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Table Wrapper -->
            <div class="bg-white rounded-lg border border-gray-300 overflow-hidden">
                <!-- Top Table Bar -->
                <div class="px-4 py-2.5 bg-gray-50 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between text-xs text-gray-600 gap-2 font-medium">
                    <div class="flex items-center space-x-2">
                        <span>Tampilkan</span>
                        <select 
                            v-model="perPage" 
                            class="bg-white border border-gray-300 rounded py-0.5 px-2 text-xs font-bold text-gray-800 outline-none"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                        <span>data per halaman</span>
                    </div>

                    <div>
                        Menampilkan 
                        <span class="font-bold text-gray-900">{{ startItem }} – {{ endItem }}</span> 
                        dari 
                        <span class="font-bold text-gray-900">{{ filteredUsers.length }}</span> 
                        total pelanggan
                    </div>
                </div>

                <!-- Flat Table Grid -->
                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="bg-gray-100 border-b border-gray-300 font-bold text-gray-700">
                                <th scope="col" class="py-2.5 px-3 text-center border-r border-gray-200 w-12">
                                    No
                                </th>
                                <th scope="col" class="py-2.5 px-4 border-r border-gray-200 min-w-[200px]">
                                    Pelanggan / Akun
                                </th>
                                <th scope="col" class="py-2.5 px-4 border-r border-gray-200 min-w-[210px]">
                                    Segmentasi & Kode RFM
                                </th>
                                <th scope="col" class="py-2.5 px-4 border-r border-gray-200 min-w-[170px]">
                                    Terakhir Beli (Recency)
                                </th>
                                <th scope="col" class="py-2.5 px-4 border-r border-gray-200 min-w-[200px]">
                                    Frequency & Monetary
                                </th>
                                <th scope="col" class="py-2.5 px-4 border-r border-gray-200 min-w-[160px]">
                                    Profil Diet / Pantangan
                                </th>
                                <th scope="col" class="py-2.5 px-3 text-center min-w-[110px]">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-gray-800 bg-white">
                            <tr 
                                v-for="(user, idx) in paginatedUsers" 
                                :key="user.id" 
                                class="hover:bg-gray-50 transition-colors"
                            >
                                <!-- No -->
                                <td class="py-3 px-3 text-center border-r border-gray-200 font-medium text-gray-500">
                                    {{ (currentPage - 1) * perPage + idx + 1 }}
                                </td>

                                <!-- Customer Details -->
                                <td class="py-3 px-4 border-r border-gray-200">
                                    <div class="font-bold text-gray-900">
                                        {{ user.name }}
                                    </div>
                                    <div class="text-[11px] text-gray-600 font-mono mt-0.5">
                                        {{ user.phone || 'Nomor HP belum diisi' }}
                                    </div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">
                                        {{ user.email }}
                                    </div>
                                </td>

                                <!-- RFM Segment & 3-Digit Code -->
                                <td class="py-3 px-4 border-r border-gray-200">
                                    <div class="flex items-center space-x-1.5">
                                        <span 
                                            class="inline-block px-2 py-0.5 rounded font-bold text-[11px]"
                                            :class="getSegmentBadgeStyle(user.rfm?.segment)"
                                        >
                                            {{ user.rfm?.segment || 'Belum Pernah Belanja' }}
                                        </span>
                                        <span 
                                            v-if="user.rfm?.rfm_code"
                                            class="font-mono font-bold text-[11px] px-1 py-0.2 bg-gray-100 border border-gray-300 rounded text-gray-900"
                                        >
                                            {{ user.rfm.rfm_code }}
                                        </span>
                                    </div>

                                    <div v-if="user.rfm?.score_r" class="text-[10px] text-gray-500 font-mono mt-1">
                                        R:{{ user.rfm.score_r }} · F:{{ user.rfm.score_f }} · M:{{ user.rfm.score_m }} (Skor {{ user.rfm.rfm_total_score }})
                                    </div>
                                    <div v-else class="text-[10px] text-gray-400 italic mt-0.5">
                                        Belum memiliki skor
                                    </div>

                                    <div class="text-[10px] text-gray-500 mt-0.5 truncate max-w-[200px]" :title="user.rfm?.segment_description">
                                        {{ getSegmentSubtitle(user.rfm?.segment) }}
                                    </div>
                                </td>

                                <!-- Recency -->
                                <td class="py-3 px-4 border-r border-gray-200">
                                    <div class="font-bold text-gray-900">
                                        {{ user.rfm?.recency_label || '-' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                        {{ user.rfm?.recency_last_order_at ? formatDateTime(user.rfm.recency_last_order_at) : 'Belum pernah order' }}
                                    </div>
                                </td>

                                <!-- Frequency & Monetary -->
                                <td class="py-3 px-4 border-r border-gray-200">
                                    <div class="flex items-center space-x-1.5 mb-0.5 font-bold text-[11px]">
                                        <span>{{ formatPrice(user.rfm?.monetary_total_spent) }}</span>
                                        <span class="text-gray-400">·</span>
                                        <span class="text-gray-700">{{ user.rfm?.frequency_paid_orders || 0 }}x Lunas</span>
                                    </div>
                                    <div class="text-[11px] text-gray-500">
                                        Rata-rata: {{ formatPrice(user.rfm?.monetary_avg_order) }} / order
                                    </div>
                                </td>

                                <!-- Dietary Profile -->
                                <td class="py-3 px-4 border-r border-gray-200">
                                    <div class="mb-0.5">
                                        <span 
                                            v-if="user.allergens && user.allergens.length > 0"
                                            class="inline-block px-1.5 py-0.2 rounded text-[10px] font-bold bg-red-50 text-red-700 border border-red-200"
                                        >
                                            {{ user.allergens.length }} Pantangan
                                        </span>
                                        <span 
                                            v-else
                                            class="inline-block px-1.5 py-0.2 rounded text-[10px] font-medium bg-gray-100 text-gray-700"
                                        >
                                            Bebas Alergi
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 truncate max-w-[150px]">
                                        <template v-if="user.allergens && user.allergens.length > 0">
                                            {{ user.allergens.map(a => a.name).join(', ') }}
                                        </template>
                                        <template v-else>
                                            Tidak ada pantangan
                                        </template>
                                    </div>
                                </td>

                                <!-- Actions -->
                                <td class="py-3 px-3 text-center">
                                    <div class="flex items-center justify-center space-x-1.5">
                                        <!-- Edit Button (Pencil) -->
                                        <button 
                                            @click="openEditModal(user)" 
                                            class="p-1 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded border border-blue-200 transition-colors" 
                                            title="Edit Profil Pelanggan"
                                        >
                                            <Pencil class="w-3.5 h-3.5" />
                                        </button>

                                        <!-- Detail Button (Eye) -->
                                        <button 
                                            @click="openDetailModal(user)" 
                                            class="p-1 text-gray-700 hover:text-black hover:bg-gray-100 rounded border border-gray-300 transition-colors" 
                                            title="Lihat Detail Analisis"
                                        >
                                            <Eye class="w-3.5 h-3.5" />
                                        </button>

                                        <!-- WhatsApp Button -->
                                        <button 
                                            v-if="user.phone" 
                                            @click="openWaModal(user)" 
                                            class="p-1 text-red-600 hover:text-red-700 hover:bg-red-50 rounded border border-red-200 transition-colors" 
                                            title="Kirim Pesan WhatsApp"
                                        >
                                            <MessageCircle class="w-3.5 h-3.5" />
                                        </button>

                                        <!-- Delete Button -->
                                        <button 
                                            @click="confirmDelete(user)" 
                                            class="p-1 text-gray-400 hover:text-red-600 hover:bg-gray-100 rounded border border-gray-300 transition-colors" 
                                            title="Hapus Pelanggan"
                                        >
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="filteredUsers.length === 0">
                                <td colspan="7" class="py-10 text-center text-gray-500">
                                    <p class="text-xs font-bold text-gray-800">Tidak ada data pelanggan yang sesuai</p>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Ubah kata kunci pencarian atau filter segmen.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Bottom Bar -->
                <div v-if="totalPages > 1" class="px-4 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between text-xs">
                    <div class="text-gray-500">
                        Halaman {{ currentPage }} dari {{ totalPages }}
                    </div>

                    <div class="flex items-center space-x-1">
                        <button 
                            @click="currentPage--" 
                            :disabled="currentPage === 1"
                            class="p-1 border border-gray-300 rounded hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed text-gray-700"
                        >
                            <ChevronLeft class="w-3.5 h-3.5" />
                        </button>

                        <button 
                            v-for="page in totalPages" 
                            :key="page"
                            @click="currentPage = page"
                            class="px-2.5 py-0.5 text-xs font-bold border rounded transition-colors"
                            :class="currentPage === page ? 'bg-black text-white border-black' : 'border-gray-300 text-gray-700 hover:bg-gray-100'"
                        >
                            {{ page }}
                        </button>

                        <button 
                            @click="currentPage++" 
                            :disabled="currentPage === totalPages"
                            class="p-1 border border-gray-300 rounded hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed text-gray-700"
                        >
                            <ChevronRight class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Analisis Modal (Body Scroll Locked) -->
        <UserDetailModal 
            :show="isDetailModalOpen" 
            :user="selectedUser" 
            :voucher-templates="voucherTemplates"
            @close="isDetailModalOpen = false" 
            @delete="confirmDelete"
            @edit="handleEditFromDetail"
        />

        <!-- Edit Profil Pelanggan Modal -->
        <UserEditModal 
            :show="isEditModalOpen" 
            :user="editSelectedUser" 
            :allergens="allergens" 
            @close="isEditModalOpen = false" 
        />

        <!-- WhatsApp Modal -->
        <WhatsAppModal 
            :show="isWaModalOpen" 
            :user="waSelectedUser" 
            @close="isWaModalOpen = false" 
        />
    </AdminLayout>
</template>
