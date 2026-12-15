<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import 'dayjs/locale/id';

dayjs.locale('id');
import { 
    ShoppingCart, 
    Gift, 
    Sparkles, 
    CheckCircle2, 
    Heart, 
    Flame, 
    Percent, 
    ChevronRight, 
    ChevronLeft, 
    Copy, 
    Check, 
    Calendar, 
    Plus, 
    Minus, 
    Utensils, 
    Info, 
    Tag, 
    Search, 
    ShoppingBag,
    CreditCard,
    Crown,
    Award
} from 'lucide-vue-next';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import DayTabSelector from '@/Components/Customer/DayTabSelector.vue';
import MenuCard from '@/Components/Customer/MenuCard.vue';
import CartDrawer from '@/Components/Customer/CartDrawer.vue';
import PaymentModal from '@/Components/Customer/PaymentModal.vue';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';

// Props dari Backend: dikirim oleh CatalogController@index (Route [GET] /catalog)
// Berisi jadwal menu mingguan, status rekomendasi/alergi, voucher/promo, order pending, & sapaan CRM RFM
const props = defineProps({
    menus: {
        type: Array,
        required: true,
    },
    currentDay: {
        type: String,
        default: () => {
            const dayNames = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
            return dayNames[new Date().getDay()];
        }
    },
    birthdayReward: {
        type: Object,
        default: () => ({})
    },
    userVouchers: {
        type: Array,
        default: () => []
    },
    rfmReward: {
        type: Object,
        default: () => null
    },
    personalizedRecommendations: {
        type: Array,
        default: () => []
    },
    bestSellerMenus: {
        type: Array,
        default: () => []
    },
    availableDiscounts: {
        type: Array,
        default: () => []
    },
    isNewCustomer: {
        type: Boolean,
        default: false
    },
    autoClaimedVoucher: {
        type: String,
        default: null
    },
    activePendingOrder: {
        type: Object,
        default: null
    },
    openPaymentModal: {
        type: Boolean,
        default: false
    },
    customerEmail: {
        type: String,
        default: null
    },
    crmEngagement: {
        type: Object,
        default: () => null
    },
    latestOrderId: {
        type: Number,
        default: null
    },
    latestOrderStatus: {
        type: String,
        default: null
    },
    currentWeekStart: {
        type: String,
        default: ''
    },
    currentWeekEnd: {
        type: String,
        default: ''
    },
    isNextWeek: {
        type: Boolean,
        default: false
    }
});

const formatPrice = (price) => {
    if (!price && price !== 0) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(price);
};

// Calculate day states (monday-friday) based on menus
const days = [
    { id: 'monday', label: 'Senin' },
    { id: 'tuesday', label: 'Selasa' },
    { id: 'wednesday', label: 'Rabu' },
    { id: 'thursday', label: 'Kamis' },
    { id: 'friday', label: 'Jumat' },
];

const validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
const initialDay = validDays.includes(props.currentDay) && !props.isNextWeek ? props.currentDay : 'monday';
const selectedDay = ref(initialDay);

const dayLabels = {
    monday: 'Senin',
    tuesday: 'Selasa',
    wednesday: 'Rabu',
    thursday: 'Kamis',
    friday: 'Jumat',
    saturday: 'Sabtu',
    sunday: 'Minggu'
};

const currentDayLabel = computed(() => {
    return dayLabels[props.currentDay] || 'Ini';
});

const selectedDayLabel = computed(() => {
    return days.find(d => d.id === selectedDay.value)?.label || 'Pilihan';
});

// Navigasi pindah minggu: mengirim [GET] /catalog?date=YYYY-MM-DD ke CatalogController@index
const getNextWeekUrl = () => {
    const baseDate = props.currentWeekStart || dayjs().format('YYYY-MM-DD');
    return route('catalog', { date: dayjs(baseDate).add(7, 'day').format('YYYY-MM-DD') });
};

const getPrevWeekUrl = () => {
    const baseDate = props.currentWeekStart || dayjs().format('YYYY-MM-DD');
    return route('catalog', { date: dayjs(baseDate).subtract(7, 'day').format('YYYY-MM-DD') });
};
// State drawer keranjang & input pencarianmenu
const isCartOpen = ref(false);
const searchQuery = ref('');

// Filter daftar menu sesuai tab hari yang dipilih (Senin-Jumat)
const activeDayMenus = computed(() => {
    return props.menus.filter(m => m.service_day === selectedDay.value);
});
 
// Filter lanjutan berdasarkan kata kunci pencarian (nama, deskripsi, atau bahan/alergen)
const filteredActiveDayMenus = computed(() => {
    if (!searchQuery.value.trim()) {
        return activeDayMenus.value;
    }
    const q = searchQuery.value.toLowerCase().trim();
    return activeDayMenus.value.filter(m => 
        m.name.toLowerCase().includes(q) || 
        (m.description && m.description.toLowerCase().includes(q)) ||
        (m.allergens && m.allergens.some(a => a.name.toLowerCase().includes(q)))
    );
});

// Storage keys for persistent cart and voucher across page visits
const CART_STORAGE_KEY = 'dova_kitchen_cart_v1';
const VOUCHER_STORAGE_KEY = 'dova_kitchen_voucher_v1';

const loadSavedCart = () => {
    try {
        const saved = localStorage.getItem(CART_STORAGE_KEY);
        return saved ? JSON.parse(saved) : {};
    } catch {
        return {};
    }
};

// Cart State (Persisted in localStorage so items are never lost on reload or return)
const cart = ref(loadSavedCart());

watch(cart, (newVal) => {
    try {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(newVal));
    } catch {}
}, { deep: true });

const getQuantity = (menuId) => cart.value[menuId] || 0;

// Menambah jumlah porsi menu di keranjang; jika menu melanggar alergi user, munculkan konfirmasi SweetAlert dulu
const increment = async (menu) => {
    if (!menu.is_orderable) return;

    if (!menu.is_recommended && !cart.value[menu.daily_menu_id]) {
        const result = await Swal.fire({
            icon: 'warning',
            title: 'Menu tidak direkomendasikan',
            text: `${menu.name} mengandung ${(menu.dietary_warnings || []).join(', ')}, yang tercatat dalam profil dietary Anda. Tetap tambahkan ke keranjang?`,
            showCancelButton: true,
            confirmButtonText: 'Ya, tetap tambahkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#d97706',
        });

        if (!result.isConfirmed) return;
    }

    cart.value[menu.daily_menu_id] = (cart.value[menu.daily_menu_id] || 0) + 1;
};

const decrement = (menu) => {
    if (cart.value[menu.daily_menu_id] > 0) {
        cart.value[menu.daily_menu_id]--;
    }
};

const totalCartItems = computed(() => {
    return Object.values(cart.value).reduce((sum, qty) => sum + qty, 0);
});

const totalCartPrice = computed(() => {
    return cartItems.value.reduce((sum, item) => sum + (item.menu.price * item.quantity), 0);
});

const cartItems = computed(() => {
    return Object.keys(cart.value)
        .filter(id => cart.value[id] > 0)
        .map(id => {
            const menu = props.menus.find(m => m.daily_menu_id == id);
            return { menu, quantity: cart.value[id] };
        })
        .filter(item => item.menu); // Ensure menu exists
});

// State form Inertia untuk mengirim data keranjang ke endpoint Checkout
const checkoutForm = useForm({
    items: [],
    voucher_code: '',
    dietary_warnings_confirmed: false,
    in_modal: true,
});

const checkoutRecommendations = computed(() => {
    const inCartMenuIds = new Set(cartItems.value.map(item => item.menu?.daily_menu_id || item.menu?.id));

    const candidates = [
        ...(props.personalizedRecommendations || []),
        ...(props.bestSellerMenus || []),
        ...(props.menus || [])
    ];

    const uniqueMap = new Map();
    for (const menu of candidates) {
        if (!menu || !menu.is_orderable) continue;
        const key = menu.daily_menu_id || menu.id;
        if (!inCartMenuIds.has(key) && !uniqueMap.has(key)) {
            uniqueMap.set(key, menu);
        }
    }

    return Array.from(uniqueMap.values()).slice(0, 6);
});

// Voucher selection state (Maksimal 1 voucher per transaksi, disimpan di localStorage)
const loadSavedVoucher = () => {
    if (props.autoClaimedVoucher) return props.autoClaimedVoucher;
    if (props.birthdayReward?.is_claimed) return 'KADO-ULTAH';
    try {
        return localStorage.getItem(VOUCHER_STORAGE_KEY) || '';
    } catch {
        return '';
    }
};

const selectedVoucherCode = ref(loadSavedVoucher());

watch(selectedVoucherCode, (newVal) => {
    try {
        if (newVal) {
            localStorage.setItem(VOUCHER_STORAGE_KEY, newVal);
        } else {
            localStorage.removeItem(VOUCHER_STORAGE_KEY);
        }
    } catch {}
});

const toggleVoucher = (discount) => {
    if (!discount || !discount.code) return;

    if (selectedVoucherCode.value === discount.code) {
        selectedVoucherCode.value = '';
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: `Voucher ${discount.code} dibatalkan`,
            showConfirmButton: false,
            timer: 1500
        });
        return;
    }

    selectedVoucherCode.value = discount.code;
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: `Voucher ${discount.code} aktif! (1 voucher per transaksi)`,
        showConfirmButton: false,
        timer: 1800
    });
};

// Payment Pop Up Modal State
const isPaymentModalOpen = ref(Boolean(props.openPaymentModal && props.activePendingOrder));
const currentPaymentOrder = ref(props.activePendingOrder || null);

watch(() => props.openPaymentModal, (val) => {
    if (val && props.activePendingOrder) {
        isPaymentModalOpen.value = true;
        currentPaymentOrder.value = props.activePendingOrder;
    }
});

watch(() => props.activePendingOrder, (val) => {
    if (val) {
        currentPaymentOrder.value = val;
    }
});

const openExistingPaymentModal = () => {
    if (currentPaymentOrder.value || props.activePendingOrder) {
        currentPaymentOrder.value = currentPaymentOrder.value || props.activePendingOrder;
        isPaymentModalOpen.value = true;
    }
};

// Blok Checkout: mengirim [POST] ke route 'checkout.store' (/checkout -> CheckoutController@store).
// Setelah order tersimpan di tabel 'orders' & 'order_items', bersihkan keranjang lalu buka PaymentModal.
const proceedToCheckout = (payload = {}) => {
    checkoutForm.items = cartItems.value.map(item => ({
        menu_id: item.menu.id,
        service_date: item.menu.service_date,
        portion_quantity: item.quantity
    }));
    checkoutForm.voucher_code = payload?.voucher_code || selectedVoucherCode.value || '';
    checkoutForm.dietary_warnings_confirmed = cartItems.value.some(item => !item.menu.is_recommended);
    checkoutForm.in_modal = true;
    
    checkoutForm.post(route('checkout.store'), {
        preserveScroll: true,
        onSuccess: (page) => {
            isCartOpen.value = false;
            // BEGITU SUDAH CO / PESANAN BERHASIL DIBUAT:
            // Kosongkan keranjang & cache localStorage agar floating bar hijau langsung hilang!
            cart.value = {};
            selectedVoucherCode.value = '';
            try {
                localStorage.removeItem(CART_STORAGE_KEY);
                localStorage.removeItem(VOUCHER_STORAGE_KEY);
                if (page.props.activePendingOrder?.id) {
                    localStorage.setItem('dova_last_cleared_order_id', String(page.props.activePendingOrder.id));
                }
            } catch {}

            isPaymentModalOpen.value = true;
            if (page.props.activePendingOrder) {
                currentPaymentOrder.value = page.props.activePendingOrder;
            }
        }
    });
};

// Kosongkan keranjang secara manual jika diinginkan pelanggan
const clearCartManually = () => {
    cart.value = {};
    selectedVoucherCode.value = '';
    try {
        localStorage.removeItem(CART_STORAGE_KEY);
        localStorage.removeItem(VOUCHER_STORAGE_KEY);
    } catch {}
    isCartOpen.value = false;
};

// Pembersihan saat bukti bayar terkirim
const onPaymentSubmitted = () => {
    cart.value = {};
    selectedVoucherCode.value = '';
    try {
        localStorage.removeItem(CART_STORAGE_KEY);
        localStorage.removeItem(VOUCHER_STORAGE_KEY);
    } catch {}
    isPaymentModalOpen.value = false;
};

// Deteksi jika pesanan sebelumnya sudah di-CO atau sudah diverifikasi
onMounted(() => {
    try {
        const lastCleared = localStorage.getItem('dova_last_cleared_order_id');
        // Jika ada order terakhir yang belum tercatat pembersihannya di browser, bersihkan cache
        if (props.latestOrderId && String(props.latestOrderId) !== lastCleared) {
            cart.value = {};
            selectedVoucherCode.value = '';
            localStorage.removeItem(CART_STORAGE_KEY);
            localStorage.removeItem(VOUCHER_STORAGE_KEY);
            localStorage.setItem('dova_last_cleared_order_id', String(props.latestOrderId));
        }
    } catch {}
});

// Form & handler klaim Kado Ulang Tahun: mengirim [POST] ke route 'birthday-reward.claim' (BirthdayRewardController@claim)
const claimForm = useForm({});
const claimBirthdayReward = () => {
    claimForm.post(route('birthday-reward.claim'), {
        preserveScroll: true,
        onSuccess: () => {
            selectedVoucherCode.value = 'KADO-ULTAH';
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Kado Ulang Tahun 20% aktif di keranjang Anda!',
                showConfirmButton: false,
                timer: 2000
            });
        }
    });
};

// Discount cards scroll tracking
const discountScrollRef = ref(null);
const activeDiscountIndex = ref(0);
const handleDiscountScroll = () => {
    if (!discountScrollRef.value) return;
    const scrollLeft = discountScrollRef.value.scrollLeft;
    const cardWidth = 280;
    activeDiscountIndex.value = Math.min(
        Math.round(scrollLeft / cardWidth),
        (props.availableDiscounts?.length || 1) - 1
    );
};

// Copy voucher promo code
const copiedCode = ref(null);
const copyPromoCode = (code) => {
    if (!code) return;
    navigator.clipboard.writeText(code);
    copiedCode.value = code;
    setTimeout(() => { copiedCode.value = null; }, 2000);
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: `Kode kupon ${code} berhasil disalin!`,
        showConfirmButton: false,
        timer: 1500
    });
};

// Horizontal Carousel Controls for Best Seller
const bestSellerScrollRef = ref(null);
const activeBestSellerIndex = ref(0);
const scrollBestSeller = (direction) => {
    if (!bestSellerScrollRef.value) return;
    const card = bestSellerScrollRef.value.querySelector('.snap-start');
    const step = (card ? card.offsetWidth + 12 : 200) * (direction === 'left' ? -1 : 1);
    bestSellerScrollRef.value.scrollBy({ left: step, behavior: 'smooth' });
};

const handleBestSellerScroll = () => {
    if (!bestSellerScrollRef.value) return;
    const scrollLeft = bestSellerScrollRef.value.scrollLeft;
    const card = bestSellerScrollRef.value.querySelector('.snap-start');
    const cardWidth = card ? card.offsetWidth + 12 : 200;
    activeBestSellerIndex.value = Math.min(
        Math.max(0, Math.round(scrollLeft / cardWidth)),
        (props.bestSellerMenus?.length || 1) - 1
    );
};

// Horizontal Carousel Controls for Personalized Recommendations
const recScrollRef = ref(null);
const activeRecIndex = ref(0);
const scrollRec = (direction) => {
    if (!recScrollRef.value) return;
    const card = recScrollRef.value.querySelector('.snap-start');
    const step = (card ? card.offsetWidth + 12 : 200) * (direction === 'left' ? -1 : 1);
    recScrollRef.value.scrollBy({ left: step, behavior: 'smooth' });
};

const handleRecScroll = () => {
    if (!recScrollRef.value) return;
    const scrollLeft = recScrollRef.value.scrollLeft;
    const card = recScrollRef.value.querySelector('.snap-start');
    const cardWidth = card ? card.offsetWidth + 12 : 200;
    activeRecIndex.value = Math.min(
        Math.max(0, Math.round(scrollLeft / cardWidth)),
        (props.personalizedRecommendations?.length || 1) - 1
    );
};

// Jump to day in daily catalog
const goToDay = (dayId) => {
    if (dayId) {
        selectedDay.value = dayId;
        const catalogEl = document.getElementById('katalog-harian-section');
        if (catalogEl) {
            catalogEl.scrollIntoView({ behavior: 'smooth' });
        }
    }
};
</script>

<template>
    <Head title="Katalog Menu" />
    
    <CustomerLayout>
        <div class="min-h-screen bg-gray-50 pb-24">
        <!-- Desktop Top Header (Hanya di Laptop/PC) -->
        <header class="hidden lg:flex bg-white shadow-xs border-b border-gray-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 w-full flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Katalog Menu Katering</h1>
                    <p class="text-xs text-gray-500">Pilih menu pre-order lezat & higienis untuk mingguan Anda</p>
                </div>
                <button 
                    @click="isCartOpen = true"
                    class="relative p-2.5 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-xl transition-colors cursor-pointer border border-gray-200 shadow-2xs"
                    title="Buka Keranjang"
                >
                    <ShoppingCart class="w-5 h-5" />
                    <span 
                        v-if="totalCartItems > 0"
                        class="absolute -top-1.5 -right-1.5 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-black text-white bg-red-600 rounded-full"
                    >
                        {{ totalCartItems }}
                    </span>
                </button>
            </div>
        </header>

        <main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-5 sm:space-y-8 w-full max-w-full overflow-x-hidden box-border">

            <!-- Greeting Banner (Di atas Search Bar) -->
            <div>
                <h2 class="text-xl sm:text-2xl font-black text-gray-900 break-words">
                    Halo, {{ birthdayReward?.user_name || 'Pelanggan' }}! Selamat Hari {{ currentDayLabel }} 👋
                </h2>
                <p class="mt-0.5 text-xs sm:text-sm text-gray-500">
                    Pilih menu katering lezat & sehat untuk hari ini atau pre-order hari berikutnya.
                </p>
            </div>

            <!-- Search Bar (Responsif di HP & Laptop) -->
            <div class="relative w-full">
                <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input 
                    v-model="searchQuery" 
                    type="text" 
                    placeholder="Cari menu apa?" 
                    class="w-full pl-10 pr-12 py-2.5 bg-white border border-gray-200 rounded-full text-xs sm:text-sm text-gray-900 focus:outline-hidden focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 shadow-2xs transition-all placeholder-gray-400"
                />
                <button 
                    v-if="searchQuery" 
                    type="button"
                    @click="searchQuery = ''" 
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-xs font-bold cursor-pointer"
                >
                    Batal
                </button>
            </div>

            <!-- CRM Streak & Rayuan Banner (Engagement Dinamis per Segmen RFM) -->
            <div 
                v-if="crmEngagement"
                class="rounded-3xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50 via-white to-teal-50/50 p-4 sm:p-5 shadow-xs relative overflow-hidden"
            >
                <div class="flex items-start justify-between gap-3 relative z-10">
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <!-- Streak & Segmen Badges -->
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-600 text-white shadow-2xs">
                                <Flame v-if="crmEngagement.icon_name === 'Flame'" class="w-3.5 h-3.5 fill-white" />
                                <Crown v-else-if="crmEngagement.icon_name === 'Crown'" class="w-3.5 h-3.5" />
                                <Heart v-else-if="crmEngagement.icon_name === 'Heart'" class="w-3.5 h-3.5 fill-white" />
                                <Award v-else-if="crmEngagement.icon_name === 'Award'" class="w-3.5 h-3.5" />
                                <Utensils v-else-if="crmEngagement.icon_name === 'Utensils'" class="w-3.5 h-3.5" />
                                <Sparkles v-else class="w-3.5 h-3.5" />
                                <span>{{ crmEngagement.streak_label }}</span>
                            </span>

                            <span v-if="crmEngagement.recency_days !== null" class="text-[11px] font-bold text-emerald-800 bg-emerald-100/80 px-2.5 py-0.5 rounded-full border border-emerald-200">
                                Terakhir pesan {{ crmEngagement.recency_days }} hari lalu
                            </span>

                            <span v-if="crmEngagement.frequency > 0" class="text-[11px] font-bold text-gray-700 bg-white/90 px-2.5 py-0.5 rounded-full border border-gray-200">
                                {{ crmEngagement.frequency }}x pesanan katering
                            </span>
                        </div>

                        <!-- Greeting Title & Rayuan CRM -->
                        <h2 class="text-sm sm:text-base font-black text-gray-900 leading-snug pt-0.5">
                            {{ crmEngagement.greeting_title }}
                        </h2>
                        <p class="text-xs sm:text-[13px] text-gray-600 leading-relaxed max-w-2xl">
                            {{ crmEngagement.crm_message }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Pending Payment Notification Banner (Bisa dibuka kapan saja via Pop Up) -->
            <div 
                v-if="activePendingOrder && activePendingOrder.payment_status === 'pending_payment'"
                class="bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl p-3.5 sm:p-4 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3"
            >
                <div class="flex items-center space-x-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 border border-amber-200">
                        <CreditCard class="w-5 h-5 stroke-[2.5]" />
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-xs sm:text-sm text-gray-900 truncate">
                            Pesanan {{ activePendingOrder.order_code }} menunggu pembayaran
                        </p>
                        <p class="text-[11px] text-amber-800 font-medium mt-0.5">
                            Total: <strong>{{ formatPrice(activePendingOrder.total_amount) }}</strong> · Silakan selesaikan transfer & unggah bukti bayar.
                        </p>
                    </div>
                </div>
                <button 
                    type="button"
                    @click="openExistingPaymentModal"
                    class="w-full sm:w-auto px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition-colors shrink-0 shadow-2xs cursor-pointer text-center"
                >
                    Upload Bukti Bayar
                </button>
            </div>


            <!-- 1. PROMO & DISKON STRIP (Scrollable Horizontal Cards) -->
            <div v-if="availableDiscounts && availableDiscounts.length > 0" class="space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-1.5 text-xs font-bold text-gray-700">
                        <Tag class="w-4 h-4 text-red-600" />
                        <span>Kupon & Diskon Aktif</span>
                    </div>
                    <span class="text-[11px] text-gray-400 font-medium">Geser untuk melihat &rarr;</span>
                </div>

                <div 
                    ref="discountScrollRef"
                    @scroll="handleDiscountScroll"
                    class="flex overflow-x-auto gap-3 pb-2 pt-1 px-1 pe-4 sm:pe-1 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none] snap-x snap-mandatory scroll-smooth touch-pan-x overscroll-x-contain"
                >
                    <div 
                        v-for="(discount, idx) in availableDiscounts" 
                        :key="discount.id || idx"
                        @click="discount.code ? toggleVoucher(discount) : null"
                        class="snap-start shrink-0 w-[84vw] xs:w-[290px] sm:w-[330px] max-w-[350px] bg-white rounded-2xl border p-3 sm:p-3.5 shadow-2xs hover:shadow-xs transition-all flex items-center space-x-3 box-border"
                        :class="[
                            discount.code ? 'cursor-pointer hover:border-red-300' : '',
                            selectedVoucherCode === discount.code 
                                ? 'border-2 border-emerald-600 bg-emerald-50/40 shadow-xs' 
                                : 'border-gray-200/90'
                        ]"
                    >
                        <!-- Discount Icon Badge -->
                        <div 
                            class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 transition-colors"
                            :class="selectedVoucherCode === discount.code ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-red-50 text-red-600 border-red-200'"
                        >
                            <Check v-if="selectedVoucherCode === discount.code" class="w-5 h-5 text-white stroke-[3]" />
                            <Percent v-else class="w-5 h-5 text-red-600 stroke-[2.5]" />
                        </div>

                        <!-- Discount Text Details -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center space-x-1.5">
                                <p class="text-xs sm:text-sm font-black text-gray-900 truncate">
                                    {{ discount.title }}
                                </p>
                                <span v-if="discount.tag" class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-red-100 text-red-700 shrink-0">
                                    {{ discount.tag }}
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-500 font-medium line-clamp-2 break-words mt-0.5 leading-tight">
                                {{ discount.subtitle }}
                            </p>
                        </div>

                        <!-- Action Button: Klaim / Terpasang (1 Voucher per Transaksi) -->
                        <div v-if="discount.code" class="shrink-0 flex items-center space-x-1">
                            <span 
                                v-if="selectedVoucherCode === discount.code"
                                class="inline-flex items-center px-2 py-1 rounded-full text-[10px] font-black bg-emerald-600 text-white shadow-2xs"
                            >
                                <Check class="w-3 h-3 mr-0.5 stroke-[3]" />
                                Aktif
                            </span>
                            <button 
                                v-else
                                type="button"
                                @click.stop="toggleVoucher(discount)"
                                class="px-2.5 py-1 rounded-full text-[11px] font-bold text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 transition-colors shadow-2xs cursor-pointer"
                            >
                                Klaim
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Carousel Dots Indicator -->
                <div v-if="availableDiscounts.length > 1" class="flex justify-center items-center space-x-1.5 pt-1">
                    <span 
                        v-for="(_, dIdx) in availableDiscounts" 
                        :key="'dot-' + dIdx"
                        class="h-1.5 rounded-full transition-all duration-300"
                        :class="activeDiscountIndex === dIdx ? 'w-5 bg-emerald-600' : 'w-1.5 bg-gray-300'"
                    ></span>
                </div>

                <!-- Active Voucher Notification Banner (1 Voucher per Transaksi) -->
                <div v-if="selectedVoucherCode" class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between shadow-2xs">
                    <div class="flex items-center space-x-2 min-w-0">
                        <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                        <span class="truncate">
                            <strong>1 Voucher Aktif ({{ selectedVoucherCode }}):</strong> Siap digunakan saat checkout pesanan.
                        </span>
                    </div>
                    <button 
                        @click="selectedVoucherCode = ''" 
                        type="button" 
                        class="text-xs text-red-600 font-bold hover:underline shrink-0 ml-2 cursor-pointer"
                    >
                        Batal
                    </button>
                </div>
            </div>
            
            <!-- CRM Birthday Celebration & Reward Card (Anti-Cutoff & 100% Responsif HP) -->
            <div v-if="birthdayReward?.is_birthday" 
                 class="w-full box-border relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br from-red-600 via-rose-600 to-amber-600 text-white p-4 sm:p-7 shadow-xl shadow-red-200/50 border border-red-500">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
                <div class="absolute -bottom-12 -left-12 w-48 h-48 bg-amber-400/20 rounded-full blur-2xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 sm:gap-6">
                    <div class="space-y-2 sm:space-y-3 max-w-2xl min-w-0 flex-1">
                        <div class="inline-flex items-center space-x-1.5 bg-white/20 backdrop-blur-md px-2.5 py-1 sm:px-3.5 sm:py-1.5 rounded-full text-[10px] sm:text-xs font-bold uppercase tracking-wider text-amber-200 border border-white/20 max-w-full truncate">
                            <Sparkles class="w-3.5 h-3.5 text-amber-300 shrink-0" />
                            <span class="truncate">Spesial Hari Ulang Tahun Anda! 🎂</span>
                        </div>
                        <h2 class="text-xl sm:text-3xl font-black text-white tracking-tight leading-tight break-words">
                            Selamat Ulang Tahun, {{ birthdayReward.user_name }}! 🎉
                        </h2>
                        <p class="text-xs sm:text-base text-red-50 font-medium leading-relaxed break-words">
                            Semoga panjang umur, sehat selalu, dan penuh kebahagiaan. Dova Kitchen ingin merayakan hari istimewa ini bersama Anda! ❤️
                        </p>
                        
                        <div class="pt-1 flex items-center space-x-2 text-[11px] sm:text-xs font-bold text-amber-200">
                            <Gift class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" />
                            <span>Kado Spesial: Diskon 20% (Min. Belanja Rp 50.000)</span>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="shrink-0 w-full md:w-auto">
                        <div v-if="birthdayReward.has_used_this_year" 
                             class="w-full md:w-auto inline-flex items-center justify-center px-4 py-3 rounded-xl sm:rounded-2xl bg-white/20 backdrop-blur-md text-white text-xs sm:text-sm font-bold border border-white/30 text-center">
                            <CheckCircle2 class="w-4 h-4 mr-2 text-green-300 shrink-0" />
                            Kado Tahun Ini Telah Digunakan
                        </div>
                        
                        <div v-else-if="birthdayReward.is_claimed" 
                             class="flex flex-col sm:flex-row items-start sm:items-center gap-2 sm:gap-3 w-full md:w-auto">
                            <div class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-3 rounded-xl sm:rounded-2xl bg-white text-red-600 text-xs sm:text-sm font-black shadow-lg text-center">
                                <CheckCircle2 class="w-4 h-4 mr-2 text-green-600 shrink-0" />
                                Voucher 20% Aktif di Keranjang!
                            </div>
                            <button @click="isCartOpen = true" class="text-xs font-bold text-white underline hover:text-amber-200 cursor-pointer text-center w-full sm:w-auto py-1">
                                Buka Keranjang &rarr;
                            </button>
                        </div>

                        <button v-else 
                                @click="claimBirthdayReward" 
                                :disabled="claimForm.processing"
                                class="w-full md:w-auto inline-flex items-center justify-center px-5 py-3 sm:px-7 sm:py-3.5 rounded-xl sm:rounded-2xl bg-yellow-400 hover:bg-yellow-300 active:scale-95 text-gray-900 text-xs sm:text-sm md:text-base font-black shadow-xl shadow-yellow-500/40 transition-all cursor-pointer box-border">
                            <Gift class="w-4 h-4 sm:w-5 sm:h-5 mr-2 text-gray-900 shrink-0" />
                            <span>{{ claimForm.processing ? 'Mengklaim...' : 'Klaim Kado Ultah Sekarang' }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. REKOMENDASI MENU KHUSUS PENGGUNA LAMA (Histori Transaksi & Selera Bahan) -->
            <section v-if="personalizedRecommendations && personalizedRecommendations.length > 0" class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 shrink-0">
                                <Sparkles class="w-3 h-3 mr-1 text-amber-500 shrink-0" />
                                Rekomendasi Personal
                            </span>
                            <span class="text-[11px] font-bold text-gray-400">
                                {{ personalizedRecommendations.length }} menu
                            </span>
                        </div>
                        <h3 class="text-base sm:text-xl font-black text-gray-900 tracking-tight mt-1 truncate">
                            Menu Sesuai Selera Anda
                        </h3>
                        <p class="text-xs text-gray-500 line-clamp-1">
                            Berdasarkan histori menu & bahan kesukaan Anda
                        </p>
                    </div>

                    <!-- Navigation Controls (Bisa di-slide dengan usap atau tap panah) -->
                    <div class="flex items-center space-x-1 shrink-0">
                        <button 
                            @click="scrollRec('left')" 
                            type="button"
                            class="p-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 active:bg-gray-200 text-gray-700 transition-colors cursor-pointer shadow-2xs"
                            title="Geser Kiri"
                            aria-label="Geser Kiri"
                        >
                            <ChevronLeft class="w-4 h-4" />
                        </button>
                        <button 
                            @click="scrollRec('right')" 
                            type="button"
                            class="p-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 active:bg-gray-200 text-gray-700 transition-colors cursor-pointer shadow-2xs"
                            title="Geser Kanan"
                            aria-label="Geser Kanan"
                        >
                            <ChevronRight class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Horizontal Cards Strip (Touch Swipeable di HP & Smooth Scroll di Laptop) -->
                <div 
                    ref="recScrollRef" 
                    @scroll="handleRecScroll"
                    class="flex overflow-x-auto gap-3 pb-2 pt-1 px-1 pe-4 sm:pe-1 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none] snap-x snap-mandatory scroll-smooth touch-pan-x overscroll-x-contain"
                >
                    <div 
                        v-for="menu in personalizedRecommendations" 
                        :key="'rec-' + menu.daily_menu_id"
                        class="snap-start shrink-0 w-[200px] xs:w-[225px] sm:w-[255px] bg-white rounded-2xl border border-gray-200/90 p-3 shadow-2xs hover:shadow-xs transition-all flex flex-col justify-between box-border"
                    >
                        <div>
                            <!-- Image with Badges -->
                            <div class="relative w-full h-28 sm:h-34 rounded-xl overflow-hidden bg-gray-100 mb-2">
                                <img 
                                    v-if="menu.photo_path" 
                                    :src="menu.photo_path" 
                                    :alt="menu.name" 
                                    class="w-full h-full object-cover" 
                                />
                                <div v-else class="w-full h-full flex items-center justify-center text-gray-300">
                                    <Utensils class="w-7 h-7" />
                                </div>

                                <!-- Day Tag -->
                                <button 
                                    type="button" 
                                    @click="goToDay(menu.service_day)" 
                                    class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-lg bg-black/80 backdrop-blur-xs text-white text-[9px] font-bold shadow-xs hover:bg-black transition-colors cursor-pointer max-w-[85%] truncate"
                                    title="Klik untuk buka hari ini di daftar menu"
                                >
                                    📅 {{ menu.service_day_label }}
                                </button>

                                <!-- Reason Badge -->
                                <span class="absolute bottom-1.5 right-1.5 px-1.5 py-0.5 rounded-lg bg-amber-500 text-white text-[8px] font-black shadow-xs flex items-center">
                                    ✨ {{ menu.recommendation_badge || 'Favorit' }}
                                </span>
                            </div>

                            <!-- Title -->
                            <h4 class="font-bold text-xs sm:text-sm text-gray-900 line-clamp-2 leading-snug break-words" :title="menu.name">
                                {{ menu.name }}
                            </h4>

                            <!-- Reason Description Card Kecil (Tidak Terpotong) -->
                            <div 
                                v-if="menu.recommendation_reason"
                                class="mt-2 p-2 rounded-xl bg-amber-50/90 border border-amber-200/90 text-[11px] leading-snug text-amber-900 break-words flex items-start gap-1.5 shadow-2xs"
                            >
                                <Sparkles class="w-3.5 h-3.5 text-amber-600 shrink-0 mt-0.5" />
                                <span class="flex-1 font-semibold leading-tight">
                                    {{ menu.recommendation_reason }}
                                </span>
                            </div>
                        </div>

                        <!-- Price & Add Button -->
                        <div class="mt-2.5 pt-2 border-t border-gray-100 flex items-center justify-between gap-1">
                            <span class="font-black text-xs sm:text-sm text-gray-900 shrink-0">{{ formatPrice(menu.price) }}</span>

                            <div v-if="getQuantity(menu.daily_menu_id) > 0" class="shrink-0 flex items-center space-x-1 border-2 border-emerald-600 bg-white text-emerald-700 px-1.5 py-0.5 rounded-full text-xs font-bold">
                                <button @click.stop="decrement(menu)" class="hover:text-red-500 p-0.5 cursor-pointer"><Minus class="w-3.5 h-3.5 stroke-[2.5]" /></button>
                                <span class="text-xs font-black px-1">{{ getQuantity(menu.daily_menu_id) }}</span>
                                <button @click.stop="increment(menu)" class="hover:text-emerald-500 p-0.5 cursor-pointer"><Plus class="w-3.5 h-3.5 stroke-[2.5]" /></button>
                            </div>
                            <button 
                                v-else
                                @click.stop="increment(menu)"
                                type="button"
                                class="shrink-0 px-3 py-1 bg-white border-2 border-emerald-600 hover:bg-emerald-50 active:scale-95 text-emerald-700 rounded-full text-xs font-black shadow-2xs transition-all flex items-center cursor-pointer"
                            >
                                Tambah
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Carousel Dots Indicator if multiple -->
                <div v-if="personalizedRecommendations.length > 1" class="flex justify-center items-center space-x-1.5 pt-0.5">
                    <span 
                        v-for="(_, rIdx) in personalizedRecommendations" 
                        :key="'r-dot-' + rIdx"
                        class="h-1.5 rounded-full transition-all duration-300"
                        :class="activeRecIndex === rIdx ? 'w-5 bg-amber-500' : 'w-1.5 bg-gray-300'"
                    ></span>
                </div>
            </section>

            <!-- 3. REKOMENDASI MENU BEST SELLER (Slideable Carousel) -->
            <section v-if="bestSellerMenus && bestSellerMenus.length > 0" class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200 shrink-0">
                                <Flame class="w-3 h-3 mr-1 text-red-600 fill-red-600 shrink-0" />
                                Terpopuler
                            </span>
                            <span class="text-[11px] font-bold text-gray-400">
                                {{ bestSellerMenus.length }} menu
                            </span>
                        </div>
                        <h3 class="text-base sm:text-xl font-black text-gray-900 tracking-tight mt-1 truncate">
                            Menu Best Seller Minggu Ini
                        </h3>
                        <p class="text-xs text-gray-500 line-clamp-1">
                            Dipesan oleh lebih dari 20 pelanggan berbeda
                        </p>
                    </div>

                    <!-- Navigation Controls (Bisa di-slide dengan usap atau tap panah) -->
                    <div class="flex items-center space-x-1 shrink-0">
                        <button 
                            @click="scrollBestSeller('left')" 
                            type="button"
                            class="p-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 active:bg-gray-200 text-gray-700 transition-colors cursor-pointer shadow-2xs"
                            title="Geser Kiri"
                            aria-label="Geser Kiri"
                        >
                            <ChevronLeft class="w-4 h-4" />
                        </button>
                        <button 
                            @click="scrollBestSeller('right')" 
                            type="button"
                            class="p-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 active:bg-gray-200 text-gray-700 transition-colors cursor-pointer shadow-2xs"
                            title="Geser Kanan"
                            aria-label="Geser Kanan"
                        >
                            <ChevronRight class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Best Seller Smooth Scrolling Strip (Touch Swipeable di HP & Berjalan di Laptop) -->
                <div 
                    ref="bestSellerScrollRef" 
                    @scroll="handleBestSellerScroll"
                    class="flex overflow-x-auto gap-3 pb-2 pt-1 px-1 pe-4 sm:pe-1 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none] snap-x snap-mandatory scroll-smooth touch-pan-x overscroll-x-contain"
                >
                    <div 
                        v-for="menu in bestSellerMenus" 
                        :key="'bestseller-' + menu.daily_menu_id"
                        class="snap-start shrink-0 w-[170px] xs:w-[190px] sm:w-[225px] bg-white rounded-2xl border border-gray-200/90 p-3 shadow-2xs hover:shadow-xs transition-all flex flex-col justify-between box-border"
                    >
                        <div>
                            <!-- Image Container with badges -->
                            <div class="relative w-full h-28 sm:h-34 rounded-xl overflow-hidden bg-gray-100 mb-2">
                                <img 
                                    v-if="menu.photo_path" 
                                    :src="menu.photo_path" 
                                    :alt="menu.name" 
                                    class="w-full h-full object-cover" 
                                />
                                <div v-else class="w-full h-full flex items-center justify-center text-gray-300">
                                    <Utensils class="w-7 h-7" />
                                </div>

                                <!-- Day Tag -->
                                <button 
                                    type="button" 
                                    @click="goToDay(menu.service_day)" 
                                    class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-lg bg-black/80 backdrop-blur-xs text-white text-[9px] font-bold shadow-xs hover:bg-black transition-colors cursor-pointer max-w-[85%] truncate"
                                    title="Klik untuk buka hari ini di daftar menu"
                                >
                                    📅 {{ menu.service_day_label }}
                                </button>

                                <!-- Best Seller Badge -->
                                <span class="absolute bottom-1.5 right-1.5 px-1.5 py-0.5 rounded-lg bg-red-600 text-white text-[8px] font-black shadow-xs flex items-center">
                                    <Flame class="w-2.5 h-2.5 mr-0.5 fill-white shrink-0" />
                                    {{ Number(menu.total_sold || menu.unique_buyers || 0).toLocaleString('id-ID') }} Kali Dipesan
                                </span>
                            </div>

                            <!-- Title & Description -->
                            <h4 class="font-bold text-xs sm:text-sm text-gray-900 line-clamp-2 leading-snug break-words min-h-[2rem]" :title="menu.name">
                                {{ menu.name }}
                            </h4>
                            <p class="text-[10px] text-gray-500 mt-1 line-clamp-2 leading-tight break-words min-h-[1.75rem]">
                                {{ menu.description || 'Pilihan lezat favorit pelanggan setia Dova Kitchen' }}
                            </p>
                        </div>

                        <!-- Price & Add Button -->
                        <div class="mt-2.5 pt-2 border-t border-gray-100 flex items-center justify-between gap-1">
                            <span class="font-black text-xs sm:text-sm text-gray-900 shrink-0">{{ formatPrice(menu.price) }}</span>

                            <div v-if="getQuantity(menu.daily_menu_id) > 0" class="shrink-0 flex items-center space-x-1 border-2 border-emerald-600 bg-white text-emerald-700 px-1.5 py-0.5 rounded-full text-xs font-bold">
                                <button @click.stop="decrement(menu)" class="hover:text-red-500 p-0.5 cursor-pointer"><Minus class="w-3.5 h-3.5 stroke-[2.5]" /></button>
                                <span class="text-xs font-black px-1">{{ getQuantity(menu.daily_menu_id) }}</span>
                                <button @click.stop="increment(menu)" class="hover:text-emerald-500 p-0.5 cursor-pointer"><Plus class="w-3.5 h-3.5 stroke-[2.5]" /></button>
                            </div>
                            <button 
                                v-else
                                @click.stop="increment(menu)"
                                type="button"
                                class="shrink-0 px-3 py-1 bg-white border-2 border-emerald-600 hover:bg-emerald-50 active:scale-95 text-emerald-700 rounded-full text-xs font-black shadow-2xs transition-all flex items-center cursor-pointer"
                            >
                                Tambah
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Carousel Dots Indicator if multiple -->
                <div v-if="bestSellerMenus.length > 1" class="flex justify-center items-center space-x-1.5 pt-0.5">
                    <span 
                        v-for="(_, bIdx) in bestSellerMenus" 
                        :key="'b-dot-' + bIdx"
                        class="h-1.5 rounded-full transition-all duration-300"
                        :class="activeBestSellerIndex === bIdx ? 'w-5 bg-red-600' : 'w-1.5 bg-gray-300'"
                    ></span>
                </div>
            </section>

            <!-- 4. PILIH JADWAL HARI & DAFTAR MENU HARIAN (Main Layer di Bawah Best Seller) -->
            <section id="katalog-harian-section" class="pt-2 space-y-4">
                <!-- Day Selector Card in Main Layer -->
                <div class="bg-white rounded-2xl border border-gray-200/90 p-3 sm:p-4 shadow-2xs space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shrink-0">
                                    <Calendar class="w-3.5 h-3.5 mr-1 text-blue-600 shrink-0" />
                                    Jadwal Layanan
                                </span>
                                <span 
                                    v-if="props.isNextWeek" 
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 shrink-0"
                                >
                                    Minggu Depan
                                </span>
                            </div>
                            <h3 class="text-base sm:text-xl font-black text-gray-900 tracking-tight mt-1">
                                Pilih Hari Pengiriman
                            </h3>
                            <p class="text-xs text-gray-500">
                                Ketuk hari untuk melihat daftar menu catering yang tersedia
                            </p>
                        </div>

                        <!-- Week Range & Switcher -->
                        <div class="flex items-center self-start sm:self-auto bg-gray-50 px-2 py-1 rounded-xl border border-gray-200 shadow-2xs">
                            <Link 
                                :href="getPrevWeekUrl()" 
                                class="p-1 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-200/60 transition-colors cursor-pointer"
                                title="Minggu Sebelumnya"
                            >
                                <ChevronLeft class="w-4 h-4" />
                            </Link>
                            <span class="text-xs font-bold text-gray-700 px-2 whitespace-nowrap">
                                {{ dayjs(props.currentWeekStart).format('DD MMM') }} - {{ dayjs(props.currentWeekEnd || dayjs(props.currentWeekStart).add(4, 'day')).format('DD MMM YYYY') }}
                            </span>
                            <Link 
                                :href="getNextWeekUrl()" 
                                class="p-1 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-200/60 transition-colors cursor-pointer"
                                title="Minggu Berikutnya"
                            >
                                <ChevronRight class="w-4 h-4" />
                            </Link>
                        </div>
                    </div>

                    <!-- Komponen Tab Pemilih Hari (Senin-Jumat): sinkron dua arah (v-model) dengan selectedDay -->
                    <DayTabSelector :days="days" v-model="selectedDay" :current-day="props.currentDay" />
                </div>

                <!-- Selected Day Menu List Header -->
                <div class="flex items-center justify-between border-b border-gray-200 pb-3 pt-1">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 rounded-xl bg-red-50 flex items-center justify-center text-red-600 border border-red-200 shrink-0">
                            <Tag class="w-4 h-4 text-red-600" />
                        </div>
                        <div>
                            <h3 class="text-base sm:text-xl font-black text-gray-900 leading-tight flex items-center gap-1.5 flex-wrap">
                                <span>Menu Hari {{ selectedDayLabel }}</span>
                                <span v-if="selectedDay === props.currentDay" class="text-[10px] font-black text-red-600 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">
                                    Hari Ini
                                </span>
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <span v-if="selectedDay === props.currentDay">
                                    Menu katering yang disajikan hari ini. Silakan ketuk hari berikutnya di atas untuk pesan jadwal besok (H-1).
                                </span>
                                <span v-else>
                                    Menu lezat & higienis, silakan pre-order sebelum jam 17:00 WIB (H-1).
                                </span>
                            </p>
                        </div>
                    </div>

                    <span v-if="filteredActiveDayMenus.length > 0" class="text-xs font-bold text-gray-400">
                        {{ filteredActiveDayMenus.length }} menu
                    </span>
                </div>

                <!-- Empty State -->
                <div v-if="filteredActiveDayMenus.length === 0" class="flex flex-col items-center justify-center py-16 bg-white rounded-2xl border border-dashed border-gray-300">
                    <Utensils class="w-10 h-10 text-gray-300 mb-2" />
                    <p class="text-base font-bold text-gray-800 mb-1">
                        {{ searchQuery ? 'Tidak ada menu yang sesuai pencarian' : 'Belum ada menu yang tersedia' }}
                    </p>
                    <p class="text-xs text-gray-500 text-center max-w-md px-4">
                        {{ searchQuery ? 'Coba cari dengan kata kunci nama menu atau bahan masakan lainnya.' : 'Menu untuk hari yang dipilih belum diterbitkan atau telah melewati batas pemesanan.' }}
                    </p>
                </div>
                
                <!-- Grid Kartu Menu: menampilkan komponen MenuCard per item & menghubungkan event tambah/kurang keranjang -->
                <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    <MenuCard 
                        v-for="menu in filteredActiveDayMenus" 
                        :key="menu.daily_menu_id" 
                        :menu="menu"
                        :quantity="getQuantity(menu.daily_menu_id)"
                        @increment="increment"
                        @decrement="decrement"
                    />
                </div>
            </section>
        </main>

        <!-- Floating Bottom Cart Bar on Mobile (Sesuai Referensi Gambar) -->
        <div 
            v-if="totalCartItems > 0" 
            class="fixed bottom-4 left-4 right-4 z-40 lg:hidden"
        >
            <div 
                @click="isCartOpen = true"
                class="bg-emerald-700 hover:bg-emerald-800 text-white p-3.5 rounded-2xl shadow-xl flex items-center justify-between cursor-pointer active:scale-[0.99] transition-all border border-emerald-600"
            >
                <div class="flex items-center space-x-3 min-w-0">
                    <div class="bg-emerald-800/90 border border-emerald-600/70 px-2.5 py-1 rounded-xl text-xs font-black shrink-0">
                        {{ totalCartItems }} item
                    </div>
                    <div class="text-left min-w-0">
                        <p class="text-xs font-bold leading-tight truncate">Keranjang Katering</p>
                        <p class="text-[10px] text-emerald-200 truncate">Ketuk untuk lihat & checkout</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2.5 shrink-0">
                    <span class="text-sm font-black">{{ formatPrice(totalCartPrice) }}</span>
                    <div class="w-8 h-8 rounded-full bg-white text-emerald-700 flex items-center justify-center shrink-0 shadow-xs">
                        <ShoppingBag class="w-4 h-4 text-emerald-700" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Drawer Keranjang Belanja: menampilkan isi keranjang, hitung estimasi diskon voucher, & tombol checkout -->
        <CartDrawer 
            :is-open="isCartOpen" 
            :items="cartItems" 
            :birthday-reward="birthdayReward"
            :vouchers="userVouchers"
            :rfm-reward="rfmReward"
            :selected-voucher-code="selectedVoucherCode"
            :recommendations="checkoutRecommendations"
            :is-submitting="checkoutForm.processing"
            @close="isCartOpen = false"
            @increment="increment"
            @decrement="decrement"
            @clear-cart="clearCartManually"
            @checkout="proceedToCheckout"
        />

        <!-- Pop Up Modal Pembayaran & Upload Bukti Transfer (mengirim ke [POST] /orders/{id}/payment-proof) -->
        <PaymentModal 
            :is-open="isPaymentModalOpen"
            :order="currentPaymentOrder"
            :customer-email="customerEmail"
            @close="isPaymentModalOpen = false"
            @payment-submitted="onPaymentSubmitted"
        />
        </div>
    </CustomerLayout>
</template>
