<script setup>
import { computed, ref } from 'vue';
import { 
    X, 
    ArrowLeft, 
    ShoppingBag, 
    Minus, 
    Plus, 
    Percent, 
    FileText, 
    Utensils, 
    Flame, 
    Tag, 
    Calendar,
    ChevronRight,
    Check
} from 'lucide-vue-next';

// Komponen Slide-Over Keranjang Belanja (dipanggil di Catalog/Index.vue):
// Menampilkan item keranjang dikelompokkan per tanggal layanan, menghitung estimasi diskon 1 voucher aktif,
// dan memicu event 'checkout' ke Catalog/Index.vue -> [POST] /checkout (CheckoutController@store).
const props = defineProps({
    isOpen: { 
        type: Boolean, 
        required: true 
    },
    items: { 
        type: Array, 
        required: true 
    },
    birthdayReward: {
        type: Object,
        default: () => ({})
    },
    vouchers: {
        type: Array,
        default: () => []
    },
    rfmReward: {
        type: Object,
        default: () => null
    },
    selectedVoucherCode: {
        type: String,
        default: ''
    },
    recommendations: {
        type: Array,
        default: () => []
    },
    isSubmitting: {
        type: Boolean,
        default: false
    }
});

// Event yang dipancarkan ke komponen induk (Catalog/Index.vue)
const emit = defineEmits(['close', 'checkout', 'increment', 'decrement', 'clear-cart']);

// Notes state per daily menu
const itemNotes = ref({});
const activeNoteId = ref(null);

const toggleNote = (id) => {
    activeNoteId.value = activeNoteId.value === id ? null : id;
};

// Calculations
const subtotal = computed(() => {
    return props.items.reduce((sum, item) => sum + (item.menu.price * item.quantity), 0);
});

const totalItemsCount = computed(() => {
    return props.items.reduce((sum, item) => sum + item.quantity, 0);
});

// Mengelompokkan item keranjang berdasarkan 'service_date' agar rapi per hari pengiriman
const groupedItems = computed(() => {
    return props.items.reduce((groups, item) => {
        const date = item.menu.service_date;
        (groups[date] ??= []).push(item);
        return groups;
    }, {});
});

// Matched active voucher object (1 voucher per transaksi)
const matchedVoucher = computed(() => {
    if (!props.selectedVoucherCode) return null;
    if (props.selectedVoucherCode === 'KADO-ULTAH') {
        return {
            code: 'KADO-ULTAH',
            title: 'Kado Ulang Tahun (Diskon 20%)',
            discount_type: 'percentage',
            discount_value: 20,
            min_purchase: props.birthdayReward?.min_purchase || 50000,
        };
    }
    return props.vouchers.find(v => v.code === props.selectedVoucherCode) || null;
});

// Estimated savings calculation for active voucher (1 voucher per transaksi)
const estimatedSavings = computed(() => {
    const currentSubtotal = subtotal.value;
    const v = matchedVoucher.value;
    if (!v) return 0;

    if (currentSubtotal < (v.min_purchase || 0)) {
        return 0;
    }

    if (v.discount_type === 'percentage') {
        return Math.round(currentSubtotal * (v.discount_value / 100));
    }

    return Math.min(currentSubtotal, Number(v.discount_value));
});

const finalEstimatedTotal = computed(() => {
    return Math.max(0, subtotal.value - estimatedSavings.value);
});

const formatPrice = (price) => new Intl.NumberFormat('id-ID', {
    style: 'currency', 
    currency: 'IDR', 
    maximumFractionDigits: 0,
}).format(price || 0);

const formatDate = (date) => {
    if (!date) return '';
    try {
        const d = new Date(date + 'T00:00:00');
        return d.toLocaleDateString('id-ID', {
            weekday: 'long', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
        });
    } catch {
        return date;
    }
};
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-50 overflow-hidden">
        <!-- Backdrop Blur -->
        <div 
            class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" 
            @click="emit('close')"
        ></div>

        <!-- Slide-over Drawer (Full width on mobile, max-w-lg on larger screens) -->
        <div class="fixed inset-y-0 right-0 flex w-full max-w-full sm:max-w-md md:max-w-lg pl-0 sm:pl-6">
            <div class="flex w-full flex-col bg-gray-50 shadow-2xl overflow-hidden">
                
                <!-- 1. Header (Kembali & Resto Info) -->
                <div class="flex items-center justify-between border-b border-gray-100 bg-white px-4 py-3.5 sm:px-6 sticky top-0 z-20 shadow-2xs">
                    <div class="flex items-center space-x-3 min-w-0">
                        <button 
                            type="button" 
                            @click="emit('close')" 
                            class="rounded-full p-1.5 text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors cursor-pointer shrink-0"
                            title="Kembali ke Menu"
                        >
                            <ArrowLeft class="h-5 w-5 stroke-[2.5]" />
                        </button>
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-black text-gray-900 truncate tracking-tight">
                                Dova Kitchen
                            </h2>
                            <p class="text-[11px] font-medium text-gray-500 truncate">
                                Checkout Pesanan Katering
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button 
                            v-if="items.length > 0"
                            type="button" 
                            @click="emit('clear-cart')" 
                            class="text-xs font-bold text-red-600 hover:text-red-700 hover:bg-red-50 px-2.5 py-1.5 rounded-lg transition-colors cursor-pointer"
                            title="Kosongkan Semua Isi Keranjang"
                        >
                            Kosongkan
                        </button>
                        <button 
                            type="button" 
                            @click="emit('close')" 
                            class="rounded-full p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors cursor-pointer"
                            title="Tutup"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                </div>

                <!-- 2. Scrollable Body Content -->
                <div class="flex-1 overflow-y-auto divide-y divide-gray-100/60 pb-6">
                    
                    <!-- 2.1 Savings / Promo Banner (Sesuai Referensi Gambar) -->
                    <div class="bg-white px-4 py-3.5 sm:px-6">
                        <div class="bg-gradient-to-r from-emerald-50 via-emerald-50/70 to-teal-50 border border-emerald-200/90 rounded-2xl p-3 flex items-center gap-3 shadow-2xs">
                            <div class="w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                                <Percent class="w-3.5 h-3.5 stroke-[3]" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p v-if="estimatedSavings > 0" class="text-xs sm:text-sm font-bold text-emerald-950 leading-snug">
                                    Yay! Kamu hemat <span class="text-emerald-700 font-black">{{ formatPrice(estimatedSavings) }}</span> untuk pembelian ini.
                                </p>
                                <p v-else-if="vouchers && vouchers.length > 0" class="text-xs sm:text-sm font-bold text-emerald-950 leading-snug">
                                    Yay! Ada {{ vouchers.length }} voucher diskon yang siap kamu gunakan saat pembayaran.
                                </p>
                                <p v-else class="text-xs sm:text-sm font-bold text-emerald-950 leading-snug">
                                    Menu katering lezat & higienis, dimasak fresh khusus untukmu!
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- 2.2 Empty State -->
                    <div v-if="items.length === 0" class="flex h-80 flex-col items-center justify-center p-6 text-center">
                        <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 border border-emerald-100">
                            <ShoppingBag class="h-8 w-8" />
                        </div>
                        <h3 class="text-base font-black text-gray-900">Keranjang Masih Kosong</h3>
                        <p class="mt-1 text-xs text-gray-500 max-w-xs">
                            Yuk pilih menu lezat favorit Anda dari katalog mingguan Dova Kitchen.
                        </p>
                        <button 
                            type="button"
                            @click="emit('close')"
                            class="mt-5 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all shadow-sm active:scale-95 cursor-pointer"
                        >
                            Pilih Menu Sekarang
                        </button>
                    </div>

                    <!-- 2.3 Ordered Items List (Grouped by Service Date) -->
                    <div v-else class="px-4 py-4 sm:px-6 space-y-5 bg-gray-50/60">
                        <div v-for="(dayItems, day) in groupedItems" :key="day" class="space-y-3">
                            <!-- Service Date Header -->
                            <div class="flex items-center gap-2 text-xs font-bold text-gray-600">
                                <Calendar class="w-4 h-4 text-emerald-600 shrink-0" />
                                <span class="capitalize">{{ formatDate(day) }}</span>
                                <span class="grow border-t border-gray-200"></span>
                            </div>

                            <!-- Item Cards (Sesuai Referensi Gambar) -->
                            <div 
                                v-for="item in dayItems" 
                                :key="item.menu.id" 
                                class="bg-white rounded-2xl border border-gray-100 p-3.5 sm:p-4 shadow-2xs space-y-2.5"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <!-- Left Column: Tag, Name, Price, Catatan Button -->
                                    <div class="flex-1 min-w-0 flex flex-col justify-between self-stretch">
                                        <div>
                                            <!-- Tag Badge -->
                                            <div class="mb-1">
                                                <span 
                                                    v-if="item.menu.is_best_seller" 
                                                    class="inline-flex items-center text-[10px] font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded-full border border-red-100"
                                                >
                                                    <Flame class="w-2.5 h-2.5 mr-0.5 fill-red-600" />
                                                    Paling Laku
                                                </span>
                                                <span 
                                                    v-else-if="!item.menu.is_recommended" 
                                                    class="inline-flex items-center text-[10px] font-bold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full border border-amber-200"
                                                >
                                                    ⚠️ Pantangan
                                                </span>
                                                <span 
                                                    v-else 
                                                    class="inline-flex items-center text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100"
                                                >
                                                    Menu Pilihan
                                                </span>
                                            </div>

                                            <!-- Menu Name -->
                                            <h4 class="font-bold text-sm sm:text-base text-gray-900 leading-snug line-clamp-2" :title="item.menu.name">
                                                {{ item.menu.name }}
                                            </h4>

                                            <!-- Price -->
                                            <div class="mt-1 flex items-baseline gap-2">
                                                <span class="text-sm sm:text-base font-black text-gray-900">
                                                    {{ formatPrice(item.menu.price) }}
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Catatan Button (Sesuai Referensi Gambar) -->
                                        <div class="mt-2.5">
                                            <button 
                                                type="button" 
                                                @click="toggleNote(item.menu.daily_menu_id)" 
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50 hover:border-gray-300 transition-colors cursor-pointer"
                                            >
                                                <FileText class="w-3.5 h-3.5 text-gray-500" />
                                                <span>{{ itemNotes[item.menu.daily_menu_id] ? 'Ubah Catatan' : 'Catatan' }}</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Right Column: Square Photo & Stepper Counter (-) Qty (+) -->
                                    <div class="shrink-0 flex flex-col items-end gap-2.5">
                                        <!-- Photo -->
                                        <div class="w-20 h-20 sm:w-22 sm:h-22 rounded-2xl overflow-hidden bg-gray-100 border border-gray-100 shadow-2xs">
                                            <img 
                                                v-if="item.menu.photo_path" 
                                                :src="item.menu.photo_path" 
                                                :alt="item.menu.name" 
                                                class="w-full h-full object-cover" 
                                            />
                                            <div v-else class="w-full h-full flex items-center justify-center text-gray-300">
                                                <Utensils class="w-7 h-7" />
                                            </div>
                                        </div>

                                        <!-- Stepper Counter (-) Qty (+) (Sesuai Referensi Gambar) -->
                                        <div class="flex items-center gap-2">
                                            <button 
                                                type="button" 
                                                @click="emit('decrement', item.menu)" 
                                                class="w-7 h-7 rounded-full border-2 border-emerald-600 bg-white text-emerald-700 hover:bg-emerald-50 flex items-center justify-center transition-colors shadow-2xs active:scale-90 cursor-pointer"
                                                title="Kurangi porsi"
                                            >
                                                <Minus class="w-3.5 h-3.5 stroke-[2.5]" />
                                            </button>
                                            <span class="text-xs sm:text-sm font-black text-gray-900 min-w-5 text-center">
                                                {{ item.quantity }}
                                            </span>
                                            <button 
                                                type="button" 
                                                @click="emit('increment', item.menu)" 
                                                class="w-7 h-7 rounded-full border-2 border-emerald-600 bg-white text-emerald-700 hover:bg-emerald-50 flex items-center justify-center transition-colors shadow-2xs active:scale-90 cursor-pointer"
                                                title="Tambah porsi"
                                            >
                                                <Plus class="w-3.5 h-3.5 stroke-[2.5]" />
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Note Inline Display & Editor -->
                                <div v-if="itemNotes[item.menu.daily_menu_id] && activeNoteId !== item.menu.daily_menu_id" class="text-xs text-gray-600 bg-gray-50 border border-gray-100 rounded-xl p-2 flex items-start gap-1.5">
                                    <FileText class="w-3.5 h-3.5 text-gray-400 shrink-0 mt-0.5" />
                                    <span class="italic leading-relaxed break-words">"{{ itemNotes[item.menu.daily_menu_id] }}"</span>
                                </div>

                                <div v-if="activeNoteId === item.menu.daily_menu_id" class="pt-2 border-t border-gray-100">
                                    <div class="flex items-center gap-2">
                                        <input 
                                            v-model="itemNotes[item.menu.daily_menu_id]" 
                                            type="text" 
                                            placeholder="Tulis catatan (contoh: sambal dipisah, bumbu dipisah...)" 
                                            class="text-xs w-full rounded-xl border border-gray-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 bg-gray-50 py-1.5 px-3"
                                            @keydown.enter="activeNoteId = null"
                                        />
                                        <button 
                                            type="button" 
                                            @click="activeNoteId = null" 
                                            class="shrink-0 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-xl transition-colors cursor-pointer"
                                        >
                                            Simpan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2.4 Lengkapi Menu Makanmu (Add these to complete your meals - Sesuai Referensi Gambar) -->
                        <div v-if="recommendations && recommendations.length > 0" class="pt-3">
                            <div class="mb-3">
                                <h3 class="text-sm font-black text-gray-900">
                                    Lengkapi Menu Makanmu
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Tambahkan menu pelengkap & favorit lainnya
                                </p>
                            </div>

                            <!-- Horizontal Scroll Cards -->
                            <div class="flex gap-3 overflow-x-auto pb-2 scrollbar-none -mx-1 px-1">
                                <div 
                                    v-for="rec in recommendations" 
                                    :key="rec.daily_menu_id || rec.id"
                                    class="min-w-[160px] sm:min-w-[175px] max-w-[175px] bg-white rounded-2xl border border-gray-100 p-3 shadow-2xs shrink-0 flex flex-col justify-between"
                                >
                                    <div>
                                        <div class="w-full aspect-square rounded-xl overflow-hidden bg-gray-100 mb-2 border border-gray-100">
                                            <img 
                                                v-if="rec.photo_path" 
                                                :src="rec.photo_path" 
                                                :alt="rec.name" 
                                                class="w-full h-full object-cover" 
                                            />
                                            <div v-else class="w-full h-full flex items-center justify-center text-gray-300">
                                                <Utensils class="w-6 h-6" />
                                            </div>
                                        </div>
                                        <h5 class="text-xs font-bold text-gray-900 line-clamp-1 leading-snug" :title="rec.name">
                                            {{ rec.name }}
                                        </h5>
                                        <p class="text-xs font-black text-gray-900 mt-1">
                                            {{ formatPrice(rec.price) }}
                                        </p>
                                    </div>

                                    <button 
                                        type="button" 
                                        @click="emit('increment', rec)"
                                        class="mt-2.5 w-full py-1.5 px-3 rounded-full border-2 border-emerald-600 bg-white hover:bg-emerald-50 text-emerald-700 text-xs font-bold flex items-center justify-center gap-1 transition-all active:scale-95 cursor-pointer shadow-2xs"
                                    >
                                        <Plus class="w-3.5 h-3.5 stroke-[2.5]" />
                                        Tambah
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 2.5 Section: Ada lagi yang mau dibeli? (Sesuai Referensi Gambar) -->
                        <div class="bg-white rounded-2xl border border-gray-100 p-3.5 sm:p-4 shadow-2xs flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <h4 class="text-xs sm:text-sm font-bold text-gray-900">
                                    Ada lagi yang mau dibeli?
                                </h4>
                                <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">
                                    Masih bisa nambah menu lain untuk jadwal kateringmu.
                                </p>
                            </div>
                            <button 
                                type="button" 
                                @click="emit('close')"
                                class="shrink-0 px-4 py-2 rounded-full border-2 border-emerald-600 bg-white hover:bg-emerald-50 text-emerald-700 text-xs font-bold transition-all active:scale-95 cursor-pointer shadow-2xs"
                            >
                                Tambah
                            </button>
                        </div>

                        <!-- 2.6 Ringkasan Pembayaran -->
                        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-2xs space-y-2.5 text-xs sm:text-sm">
                            <h4 class="font-bold text-gray-900 pb-1 border-b border-gray-100">
                                Ringkasan Pembayaran
                            </h4>
                            <div class="flex items-center justify-between text-gray-600 pt-0.5">
                                <span>Subtotal ({{ totalItemsCount }} porsi)</span>
                                <span class="font-bold text-gray-900">{{ formatPrice(subtotal) }}</span>
                            </div>

                            <!-- Selected Voucher Status (1 Voucher per Transaksi) -->
                            <div v-if="selectedVoucherCode" class="p-2.5 rounded-xl border" :class="estimatedSavings > 0 ? 'bg-emerald-50/80 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900'">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-1.5 min-w-0">
                                        <Tag class="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                        <span class="font-bold text-xs truncate">{{ matchedVoucher?.title || selectedVoucherCode }}</span>
                                    </div>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0" :class="estimatedSavings > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'">
                                        {{ estimatedSavings > 0 ? 'Aktif' : 'Min. Belanja Belum Cukup' }}
                                    </span>
                                </div>
                                <p v-if="estimatedSavings === 0 && matchedVoucher" class="text-[11px] text-amber-700 mt-1">
                                    Minimal belanja untuk voucher ini adalah {{ formatPrice(matchedVoucher.min_purchase) }}.
                                </p>
                            </div>

                            <div v-if="estimatedSavings > 0" class="flex items-center justify-between text-emerald-700 font-bold bg-emerald-50/70 p-2 rounded-xl">
                                <span class="flex items-center gap-1">
                                    <Percent class="w-3.5 h-3.5" />
                                    Potongan Hemat (1 Voucher)
                                </span>
                                <span>-{{ formatPrice(estimatedSavings) }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-gray-100 pt-2 text-sm sm:text-base font-black">
                                <span class="text-gray-900">Total Pembayaran</span>
                                <span class="text-emerald-700">{{ formatPrice(finalEstimatedTotal) }}</span>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- 3. Sticky Bottom Action Bar (Sesuai Referensi Gambar) -->
                <div v-if="items.length > 0" class="border-t border-gray-100 bg-white p-4 sm:p-5 shadow-[0_-8px_20px_-4px_rgba(0,0,0,0.06)]">
                    <div class="flex items-center justify-between gap-4 mb-3">
                        <div>
                            <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                                Total Pembayaran
                            </p>
                            <p class="text-xl sm:text-2xl font-black text-gray-900 leading-tight">
                                {{ formatPrice(finalEstimatedTotal) }}
                            </p>
                        </div>
                        <div v-if="estimatedSavings > 0" class="text-right">
                            <span class="inline-flex items-center text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2.5 py-0.5 rounded-full">
                                Hemat {{ formatPrice(estimatedSavings) }}
                            </span>
                        </div>
                    </div>

                    <!-- Action Button: Pesan Sekarang (Sesuai Referensi "Beli dan antar sekarang") -->
                    <button 
                        type="button"
                        @click="emit('checkout', { voucher_code: selectedVoucherCode })" 
                        :disabled="items.length === 0 || isSubmitting" 
                        class="w-full py-3.5 sm:py-4 px-6 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm sm:text-base shadow-lg shadow-emerald-600/25 transition-all flex items-center justify-center gap-2 active:scale-[0.98] cursor-pointer disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:shadow-none"
                    >
                        <svg v-if="isSubmitting" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ isSubmitting ? 'Memproses Pesanan...' : 'Pesan Sekarang' }}</span>
                        <ChevronRight v-if="!isSubmitting" class="w-5 h-5 stroke-[2.5]" />
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>
