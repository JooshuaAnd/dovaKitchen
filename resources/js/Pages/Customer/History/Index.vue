<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';
import { 
    Wallet, 
    ChevronRight, 
    CheckCircle, 
    X, 
    Printer, 
    ChefHat, 
    ShoppingBag, 
    Calendar,
    ArrowRight,
    Clock,
    AlertCircle
} from 'lucide-vue-next';

// Props dari OrderHistoryController@index ([GET] /history): daftar pesanan user beserta item & menu
const props = defineProps({
    orders: {
        type: Array,
        default: () => []
    }
});

// State modal detail struk transaksi untuk pesanan yang diklik
const selectedOrder = ref(null);
const isReceiptModalOpen = ref(false);

const openReceipt = (order) => {
    selectedOrder.value = order;
    isReceiptModalOpen.value = true;
};

const closeReceipt = () => {
    isReceiptModalOpen.value = false;
    selectedOrder.value = null;
};

// Cetak struk menggunakan fungsi print bawaan browser
const printReceipt = () => {
    window.print();
};

// Filter tab status pembayaran di client-side (Semua / Belum Bayar / Menunggu Verifikasi / Lunas)
const activeTab = ref('all');
const filteredOrders = computed(() => {
    if (activeTab.value === 'all') return props.orders;
    if (activeTab.value === 'pending') {
        return props.orders.filter(o => o.payment_status === 'pending_payment');
    }
    if (activeTab.value === 'verifying') {
        return props.orders.filter(o => o.payment_status === 'awaiting_verification');
    }
    if (activeTab.value === 'paid') {
        return props.orders.filter(o => o.payment_status === 'paid');
    }
    return props.orders;
});

// Format currency as "Rp. 17.500" (Sesuai Referensi Gambar)
const formatPrice = (price) => {
    if (price === undefined || price === null) return 'Rp. 0';
    const num = Math.round(Number(price));
    return 'Rp. ' + new Intl.NumberFormat('id-ID').format(num);
};

// Format date as "22 Nov 2026" (Sesuai Referensi Gambar)
const formatDate = (dateStr) => {
    if (!dateStr) return '';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });
    } catch {
        return dateStr;
    }
};

const formatFullDateTime = (dateStr) => {
    if (!dateStr) return '';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        }) + ' WIB';
    } catch {
        return dateStr;
    }
};

const formatServiceDate = (dateStr) => {
    if (!dateStr) return '';
    try {
        const d = new Date(dateStr + (dateStr.includes('T') ? '' : 'T00:00:00'));
        return d.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });
    } catch {
        return dateStr;
    }
};

const getStatusBadge = (status) => {
    const states = {
        'pending_payment': { 
            bg: 'bg-amber-50 border border-amber-200', 
            text: 'text-amber-700', 
            label: 'Belum Bayar' 
        },
        'awaiting_verification': { 
            bg: 'bg-blue-50 border border-blue-200', 
            text: 'text-blue-700', 
            label: 'Menunggu Verifikasi' 
        },
        'paid': { 
            bg: 'bg-emerald-50 border border-emerald-200', 
            text: 'text-emerald-700', 
            label: 'Lunas' 
        },
        'rejected': { 
            bg: 'bg-red-50 border border-red-200', 
            text: 'text-red-700', 
            label: 'Ditolak' 
        },
    };
    return states[status] || { bg: 'bg-gray-100 border border-gray-200', text: 'text-gray-700', label: status };
};
</script>

<template>
    <Head title="Riwayat Pesanan - Struk Transaksi" />

    <CustomerLayout>
        <div class="max-w-2xl mx-auto px-4 sm:px-6 py-6 sm:py-10">
            
            <!-- Flash Notification -->
            <div v-if="$page.props.flash?.success" class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl p-4 flex items-center shadow-xs">
                <CheckCircle class="w-5 h-5 mr-3 text-emerald-600 shrink-0" />
                <span class="text-sm font-semibold">{{ $page.props.flash.success }}</span>
            </div>

            <!-- Page Header -->
            <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                        Riwayat Pesanan
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                        Daftar seluruh struk transaksi dan pemesanan katering Anda
                    </p>
                </div>
            </div>

            <!-- Status Filter Tabs -->
            <div v-if="orders.length > 0" class="flex items-center gap-1.5 overflow-x-auto pb-3 mb-4 scrollbar-none">
                <button
                    type="button"
                    @click="activeTab = 'all'"
                    :class="[
                        'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 cursor-pointer',
                        activeTab === 'all' 
                            ? 'bg-gray-900 text-white shadow-xs' 
                            : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200/80'
                    ]"
                >
                    Semua ({{ orders.length }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'pending'"
                    :class="[
                        'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 cursor-pointer',
                        activeTab === 'pending' 
                            ? 'bg-amber-600 text-white shadow-xs' 
                            : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200/80'
                    ]"
                >
                    Belum Bayar
                </button>
                <button
                    type="button"
                    @click="activeTab = 'verifying'"
                    :class="[
                        'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 cursor-pointer',
                        activeTab === 'verifying' 
                            ? 'bg-blue-600 text-white shadow-xs' 
                            : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200/80'
                    ]"
                >
                    Menunggu Verifikasi
                </button>
                <button
                    type="button"
                    @click="activeTab = 'paid'"
                    :class="[
                        'px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 cursor-pointer',
                        activeTab === 'paid' 
                            ? 'bg-emerald-600 text-white shadow-xs' 
                            : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200/80'
                    ]"
                >
                    Lunas
                </button>
            </div>

            <!-- Empty State -->
            <div v-if="orders.length === 0" class="flex flex-col items-center justify-center py-16 bg-white rounded-3xl border border-dashed border-gray-200 text-center px-4">
                <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4 border border-emerald-100">
                    <ShoppingBag class="w-8 h-8" />
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Belum Ada Transaksi</h3>
                <p class="text-xs text-gray-500 max-w-sm mb-6">
                    Anda belum pernah membuat pesanan katering. Yuk pilih menu lezat di katalog kami sekarang!
                </p>
                <Link :href="route('catalog')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-bold text-xs shadow-sm transition-all active:scale-95">
                    Pesan Katering Sekarang
                </Link>
            </div>

            <!-- Order Cards List (Sesuai Referensi Gambar) -->
            <div v-else class="space-y-3.5">
                <div 
                    v-for="order in filteredOrders" 
                    :key="order.id"
                    @click="openReceipt(order)"
                    class="bg-white rounded-2xl border border-gray-200/80 shadow-2xs hover:shadow-xs transition-all cursor-pointer overflow-hidden group"
                >
                    <!-- Top Row: Struk Transaksi & Tanggal (Sesuai Referensi Gambar) -->
                    <div class="px-4 py-3.5 sm:px-5 sm:py-4 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="font-bold text-gray-900 text-sm sm:text-[15px] tracking-tight">
                                Struk Transaksi
                            </span>
                            <!-- Status Badge -->
                            <span 
                                :class="[
                                    'text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0',
                                    getStatusBadge(order.payment_status).bg,
                                    getStatusBadge(order.payment_status).text
                                ]"
                            >
                                {{ getStatusBadge(order.payment_status).label }}
                            </span>
                        </div>
                        <span class="text-xs sm:text-[13px] text-gray-400 font-medium shrink-0">
                            {{ formatDate(order.created_at) }}
                        </span>
                    </div>

                    <!-- Thin Divider (Sesuai Referensi Gambar) -->
                    <div class="border-t border-gray-100"></div>

                    <!-- Bottom Row: Icon Dompet + Nominal & Tombol "Lihat Struk >" (Sesuai Referensi Gambar) -->
                    <div class="px-4 py-3 sm:px-5 sm:py-3.5 flex items-center justify-between gap-3 bg-white">
                        <div class="flex items-center gap-2.5 text-gray-700">
                            <!-- Wallet Icon Sesuai Gambar Referensi -->
                            <Wallet class="w-4 h-4 sm:w-[18px] sm:h-[18px] text-gray-400 shrink-0" />
                            <span class="text-sm sm:text-base font-bold text-gray-800">
                                {{ formatPrice(order.total_amount) }}
                            </span>
                        </div>

                        <!-- Tombol Lihat Struk > Warna Biru Sesuai Referensi -->
                        <div class="inline-flex items-center gap-0.5 text-xs sm:text-[13px] font-semibold text-sky-500 group-hover:text-sky-600 transition-colors">
                            <span>Lihat Struk</span>
                            <ChevronRight class="w-4 h-4 stroke-[2.5]" />
                        </div>
                    </div>
                </div>

                <!-- Empty filter state -->
                <div v-if="filteredOrders.length === 0" class="text-center py-10 text-xs text-gray-500 bg-white rounded-2xl border border-gray-100 p-6">
                    Tidak ada pesanan pada filter ini.
                </div>
            </div>

        </div>

        <!-- MODAL STRUK TRANSAKSI (Official Interactive Receipt) -->
        <div v-if="isReceiptModalOpen && selectedOrder" class="fixed inset-0 z-50 overflow-y-auto">
            <!-- Backdrop -->
            <div 
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                @click="closeReceipt"
            ></div>

            <!-- Modal Container -->
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div 
                    class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all w-full max-w-md border border-gray-100 my-8 print:m-0 print:border-none print:shadow-none"
                    @click.stop
                >
                    <!-- Receipt Content Container -->
                    <div id="printable-receipt" class="p-6 sm:p-7">
                        
                        <!-- Close Button (Hidden on Print) -->
                        <button 
                            type="button" 
                            @click="closeReceipt" 
                            class="absolute top-5 right-5 rounded-full p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors cursor-pointer print:hidden"
                        >
                            <X class="w-5 h-5" />
                        </button>

                        <!-- Header Struk -->
                        <div class="text-center pb-5 border-b border-dashed border-gray-200">
                            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-red-50 text-red-600 mb-2 border border-red-100">
                                <ChefHat class="w-6 h-6" />
                            </div>
                            <h2 class="text-lg font-black tracking-tight text-gray-900 uppercase">
                                Dova Kitchen
                            </h2>
                            <p class="text-xs text-gray-500">
                                Katering Harian & Mingguan
                            </p>
                            <div class="mt-2.5 inline-block">
                                <span class="text-xs font-bold font-mono tracking-wider text-gray-600 bg-gray-100 px-2.5 py-0.5 rounded-full">
                                    {{ selectedOrder.order_code }}
                                </span>
                            </div>
                        </div>

                        <!-- Status Alert Box -->
                        <div class="py-4 border-b border-dashed border-gray-200">
                            <div 
                                :class="[
                                    'rounded-xl p-3 flex items-start gap-2.5 text-xs',
                                    selectedOrder.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-900 border border-emerald-200' :
                                    selectedOrder.payment_status === 'awaiting_verification' ? 'bg-blue-50 text-blue-900 border border-blue-200' :
                                    selectedOrder.payment_status === 'pending_payment' ? 'bg-amber-50 text-amber-900 border border-amber-200' :
                                    'bg-red-50 text-red-900 border border-red-200'
                                ]"
                            >
                                <CheckCircle v-if="selectedOrder.payment_status === 'paid'" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                <Clock v-else-if="selectedOrder.payment_status === 'awaiting_verification'" class="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                                <AlertCircle v-else class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                                
                                <div>
                                    <p class="font-bold">
                                        {{ 
                                            selectedOrder.payment_status === 'paid' ? 'Status: LUNAS (Diverifikasi)' :
                                            selectedOrder.payment_status === 'awaiting_verification' ? 'Status: Menunggu Verifikasi Admin' :
                                            selectedOrder.payment_status === 'pending_payment' ? 'Status: Menunggu Pembayaran Transfer' :
                                            'Status: Pembayaran Ditolak'
                                        }}
                                    </p>
                                    <p class="text-[11px] opacity-80 mt-0.5">
                                        {{
                                            selectedOrder.payment_status === 'paid' ? 'Pesanan Anda telah di-ACC admin dan dijadwalkan memasak.' :
                                            selectedOrder.payment_status === 'awaiting_verification' ? 'Bukti transfer Anda sudah diterima dan sedang diperiksa admin.' :
                                            selectedOrder.payment_status === 'pending_payment' ? 'Silakan lakukan transfer dan unggah bukti pembayaran.' :
                                            'Bukti pembayaran tidak sesuai. Silakan hubungi admin katering.'
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Order Metadata -->
                        <div class="py-3.5 space-y-1.5 text-xs border-b border-dashed border-gray-200">
                            <div class="flex justify-between text-gray-500">
                                <span>Waktu Transaksi</span>
                                <span class="font-medium text-gray-900">{{ formatFullDateTime(selectedOrder.created_at) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-500">
                                <span>Metode Pembayaran</span>
                                <span class="font-medium text-gray-900">Transfer Manual BCA</span>
                            </div>
                        </div>

                        <!-- Items Breakdown Table -->
                        <div class="py-4 border-b border-dashed border-gray-200">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">
                                Rincian Pesanan
                            </h4>
                            <div class="space-y-3">
                                <div 
                                    v-for="item in selectedOrder.order_items" 
                                    :key="item.id"
                                    class="flex items-start justify-between gap-3 text-xs"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-gray-900 leading-snug">
                                            {{ item.menu?.name || 'Menu Katering' }}
                                        </p>
                                        <p class="text-[11px] text-gray-500 mt-0.5">
                                            {{ formatServiceDate(item.service_date) }} &bull; {{ item.portion_quantity }} porsi &times; {{ formatPrice(item.unit_price) }}
                                        </p>
                                    </div>
                                    <span class="font-bold text-gray-900 shrink-0">
                                        {{ formatPrice(item.subtotal) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Price Summary -->
                        <div class="pt-4 space-y-2 text-xs">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal</span>
                                <span class="font-bold text-gray-900">
                                    {{ formatPrice(selectedOrder.subtotal_amount || (Number(selectedOrder.total_amount) + Number(selectedOrder.discount_amount || 0))) }}
                                </span>
                            </div>

                            <div v-if="Number(selectedOrder.discount_amount) > 0" class="flex justify-between text-emerald-700 font-semibold bg-emerald-50/70 p-2 rounded-lg">
                                <span>{{ selectedOrder.discount_type || 'Potongan Diskon' }}</span>
                                <span>-{{ formatPrice(selectedOrder.discount_amount) }}</span>
                            </div>

                            <div class="flex justify-between items-baseline pt-2 border-t border-gray-200 text-sm font-black text-gray-900">
                                <span>Total Bayar</span>
                                <span class="text-base sm:text-lg text-emerald-700 font-black">
                                    {{ formatPrice(selectedOrder.total_amount) }}
                                </span>
                            </div>
                        </div>

                        <!-- Footer Bank Reminder if Pending -->
                        <div v-if="selectedOrder.payment_status === 'pending_payment'" class="mt-5 p-3 rounded-xl bg-gray-50 border border-gray-200 text-xs space-y-1">
                            <p class="font-bold text-gray-800">Rekening Transfer BCA:</p>
                            <p class="font-mono font-bold text-blue-600 text-sm">8930 1234 5678</p>
                            <p class="text-[11px] text-gray-500">a.n PT Dova Kitchen Catering</p>
                        </div>
                    </div>

                    <!-- Modal Action Buttons (Hidden on Print) -->
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex flex-col sm:flex-row gap-2 justify-end print:hidden">
                        <!-- Direct Action if Pending Payment -->
                        <Link 
                            v-if="selectedOrder.payment_status === 'pending_payment'"
                            :href="route('orders.show', selectedOrder.id)"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all shadow-xs active:scale-95 cursor-pointer"
                        >
                            <span>Unggah Bukti Bayar</span>
                            <ArrowRight class="w-3.5 h-3.5" />
                        </Link>

                        <button 
                            type="button" 
                            @click="printReceipt"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 text-gray-700 text-xs font-bold transition-colors cursor-pointer"
                        >
                            <Printer class="w-3.5 h-3.5 text-gray-500" />
                            <span>Cetak Struk</span>
                        </button>

                        <button 
                            type="button" 
                            @click="closeReceipt"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 text-gray-700 text-xs font-bold transition-colors cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </CustomerLayout>
</template>

<style scoped>
@media print {
    body * {
        visibility: hidden;
    }
    #printable-receipt, #printable-receipt * {
        visibility: visible;
    }
    #printable-receipt {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 0;
    }
}
</style>
