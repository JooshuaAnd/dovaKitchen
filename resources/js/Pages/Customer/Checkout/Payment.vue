<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { UploadCloud, CheckCircle, Ticket, ChevronDown, Check, ArrowLeft, Utensils } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// Props dari route [GET] /orders/{order} (routes/web.php):
// Berisi detail order + relasi 'orderItems.menu', daftar voucher tersedia, & status reward ulang tahun
const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
    vouchers: {
        type: Array,
        default: () => [],
    },
    customerEmail: {
        type: String,
        default: null,
    },
    canUseBirthdayReward: {
        type: Boolean,
        default: false,
    },
});

// Form Inertia untuk upload bukti pembayaran + email penerima struk
const form = useForm({
    payment_proof: null,
    email: props.customerEmail || '',
});

// Form terpisah untuk menerapkan 1 kode voucher ke pesanan ini
const voucherForm = useForm({ voucher_code: '' });

const previewUrl = ref(null);
const voucherMenuOpen = ref(false);

const allAvailableVouchers = computed(() => {
    const list = [...props.vouchers];
    if (props.canUseBirthdayReward && (props.order.subtotal_amount >= 50000 || props.order.total_amount >= 50000)) {
        list.unshift({
            id: 'bday-reward',
            code: 'KADO-ULTAH',
            title: 'Kado Ulang Tahun (Diskon 20%)',
            formatted_discount: '20% OFF',
            min_purchase: 50000,
        });
    }
    return list;
});

const selectedVoucher = computed(() => allAvailableVouchers.value.find(voucher => voucher.code === voucherForm.voucher_code));

const chooseVoucher = (code) => {
    voucherForm.voucher_code = code;
    voucherMenuOpen.value = false;
};

const handleFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.clearErrors('payment_proof');
        if (file.size > 10 * 1024 * 1024) {
            form.setError('payment_proof', 'Ukuran file terlalu besar (maksimal 10MB).');
            return;
        }
        form.payment_proof = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

// Handler Kirim Bukti Bayar: mengirim [POST] (FormData) ke 'payment-proof.store' (/orders/{id}/payment-proof -> PaymentProofController@store)
const submit = () => {
    if (!form.payment_proof) return;
    form.post(route('payment-proof.store', props.order.id), {
        preserveScroll: true,
        forceFormData: true,
    });
};

// Handler Terapkan Voucher: mengirim [PUT] ke 'orders.voucher.apply' (/orders/{id}/voucher -> CheckoutController@applyVoucher)
const applyVoucher = () => {
    voucherMenuOpen.value = false;
    voucherForm.put(route('orders.voucher.apply', props.order.id), { preserveScroll: true });
};

const formatPrice = (price) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(price);
};
</script>

<template>
    <Head title="Verifikasi Pembayaran" />

    <div class="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto space-y-8">
            
            <div v-if="order.payment_status === 'awaiting_verification'" class="bg-blue-50 border border-blue-200 text-blue-800 rounded-xl p-4 flex items-center shadow-sm">
                <CheckCircle class="w-6 h-6 mr-3 text-blue-600" />
                <div>
                    <h4 class="font-bold">Bukti Pembayaran Diunggah</h4>
                    <p class="text-sm">Kami sedang memverifikasi pembayaran Anda. Pesanan Anda akan segera dikonfirmasi.</p>
                </div>
            </div>

            <!-- Header & Order Detail -->
            <div class="bg-white shadow-sm rounded-2xl p-6 md:p-8 border border-gray-100">
                <div class="flex items-center justify-between flex-wrap gap-2 mb-2">
                    <div class="flex items-center gap-3">
                        <Link :href="route('catalog')" class="p-1.5 rounded-full text-gray-500 hover:text-gray-900 hover:bg-gray-100 transition-colors" title="Kembali ke Katalog">
                            <ArrowLeft class="w-5 h-5 stroke-[2.5]" />
                        </Link>
                        <div>
                            <h2 class="text-xl sm:text-2xl font-black text-gray-900">Detail Pembayaran</h2>
                            <p class="text-xs sm:text-sm text-gray-500">ID Pesanan: <span class="font-mono font-bold text-gray-900">{{ order.order_code }}</span></p>
                        </div>
                    </div>
                    <span 
                        class="text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider"
                        :class="{
                            'bg-amber-100 text-amber-800 border border-amber-200': order.payment_status === 'pending_payment',
                            'bg-blue-100 text-blue-800 border border-blue-200': order.payment_status === 'awaiting_verification',
                            'bg-emerald-100 text-emerald-800 border border-emerald-200': order.payment_status === 'paid',
                            'bg-red-100 text-red-800 border border-red-200': order.payment_status === 'rejected'
                        }"
                    >
                        {{ 
                            order.payment_status === 'pending_payment' ? 'Menunggu Pembayaran' : 
                            order.payment_status === 'awaiting_verification' ? 'Menunggu Verifikasi' : 
                            order.payment_status === 'paid' ? 'Lunas' : 'Ditolak'
                        }}
                    </span>
                </div>

                <!-- Ordered Items List if loaded -->
                <div v-if="order.order_items && order.order_items.length > 0" class="mt-5 border-t border-gray-100 pt-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Item Katering</h4>
                    <div class="space-y-2.5">
                        <div 
                            v-for="item in order.order_items" 
                            :key="item.id" 
                            class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-gray-50/70 border border-gray-100"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-lg overflow-hidden bg-gray-100 shrink-0 border border-gray-200/80">
                                    <img v-if="item.menu?.photo_path" :src="item.menu.photo_path" :alt="item.menu?.name" class="w-full h-full object-cover" />
                                    <div v-else class="w-full h-full flex items-center justify-center text-gray-300">
                                        <Utensils class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-xs sm:text-sm text-gray-900 truncate">{{ item.menu?.name || 'Menu Katering' }}</p>
                                    <p class="text-[11px] text-gray-500">{{ formatPrice(item.unit_price) }} &times; {{ item.portion_quantity }} porsi</p>
                                </div>
                            </div>
                            <span class="font-bold text-xs sm:text-sm text-gray-900 shrink-0">{{ formatPrice(item.subtotal) }}</span>
                        </div>
                    </div>
                </div>
                
                <div class="mt-5 border-t border-gray-100 pt-4 space-y-2 text-sm">
                    <div class="flex justify-between items-center text-gray-600">
                        <span>Subtotal Tagihan</span>
                        <span class="font-bold text-gray-900">{{ formatPrice(order.subtotal_amount || (parseFloat(order.total_amount) + parseFloat(order.discount_amount))) }}</span>
                    </div>
                    
                    <div v-if="order.discount_amount > 0" class="flex justify-between items-center text-emerald-700 font-bold bg-emerald-50 p-2.5 rounded-xl border border-emerald-100">
                        <div class="flex items-center space-x-2">
                            <CheckCircle class="w-4 h-4 text-emerald-600" />
                            <span>{{ order.discount_type || 'Potongan Diskon' }}</span>
                            <span class="text-[10px] bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-bold">1 Voucher Terpasang</span>
                        </div>
                        <span>-{{ formatPrice(order.discount_amount) }}</span>
                    </div>

                    <div class="flex justify-between items-end pt-2 border-t border-gray-100">
                        <span class="text-gray-700 font-bold text-sm sm:text-base">Total Tagihan Yang Harus Ditransfer</span>
                        <span class="text-2xl sm:text-3xl font-black text-emerald-700">{{ formatPrice(order.total_amount) }}</span>
                    </div>
                </div>
            </div>

            <div v-if="allAvailableVouchers.length > 0 && order.discount_amount == 0 && order.payment_status === 'pending_payment'" class="rounded-2xl border border-indigo-200 bg-indigo-50 p-6 shadow-sm">
                <div class="flex items-start gap-3">
                    <Ticket class="mt-0.5 h-6 w-6 shrink-0 text-indigo-600" />
                    <div class="flex-1">
                        <h3 class="font-bold text-indigo-950">Anda memiliki voucher yang bisa digunakan (1 Voucher per Transaksi)</h3>
                        <p class="mt-1 text-sm text-indigo-800">Pilih voucher untuk menghitung ulang total pembayaran pesanan ini.</p>
                        <form @submit.prevent="applyVoucher" class="mt-4 flex flex-col gap-2 sm:flex-row">
                            <div class="relative min-w-0 flex-1" @keydown.esc="voucherMenuOpen = false">
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-white px-4 py-3 text-left shadow-sm transition hover:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-300"
                                    :aria-expanded="voucherMenuOpen"
                                    aria-haspopup="listbox"
                                    @click="voucherMenuOpen = !voucherMenuOpen"
                                >
                                    <span v-if="selectedVoucher" class="min-w-0">
                                        <span class="block truncate font-mono text-sm font-bold text-gray-900">{{ selectedVoucher.code }}</span>
                                        <span class="block truncate text-xs text-indigo-700">{{ selectedVoucher.formatted_discount || (selectedVoucher.discount_type === 'percentage' ? selectedVoucher.discount_value + '% OFF' : formatPrice(selectedVoucher.discount_value)) }} · min. {{ formatPrice(selectedVoucher.min_purchase) }}</span>
                                    </span>
                                    <span v-else class="text-sm font-semibold text-gray-500">Pilih voucher</span>
                                    <ChevronDown class="h-5 w-5 shrink-0 text-indigo-500 transition-transform" :class="{ 'rotate-180': voucherMenuOpen }" />
                                </button>

                                <div v-if="voucherMenuOpen" role="listbox" class="absolute left-0 right-0 z-20 mt-2 overflow-hidden rounded-xl border border-indigo-100 bg-white p-1.5 shadow-xl shadow-indigo-950/10">
                                    <p class="px-3 pb-1.5 pt-2 text-[11px] font-bold uppercase tracking-wider text-indigo-400">Voucher tersedia</p>
                                    <button
                                        v-for="voucher in allAvailableVouchers"
                                        :key="voucher.id"
                                        type="button"
                                        role="option"
                                        :aria-selected="voucher.code === voucherForm.voucher_code"
                                        class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left transition hover:bg-indigo-50"
                                        :class="voucher.code === voucherForm.voucher_code ? 'bg-indigo-50' : ''"
                                        @click="chooseVoucher(voucher.code)"
                                    >
                                        <span class="min-w-0">
                                            <span class="flex items-center gap-2">
                                                <span class="truncate font-mono text-sm font-bold text-gray-900">{{ voucher.code }}</span>
                                                <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">
                                                    {{ voucher.formatted_discount || (voucher.discount_type === 'percentage' ? voucher.discount_value + '% OFF' : formatPrice(voucher.discount_value)) }}
                                                </span>
                                            </span>
                                            <span class="mt-1 block text-xs text-gray-500">Minimal belanja {{ formatPrice(voucher.min_purchase) }}</span>
                                        </span>
                                        <Check v-if="voucher.code === voucherForm.voucher_code" class="h-4 w-4 shrink-0 text-indigo-600" />
                                    </button>
                                </div>
                            </div>
                            <button type="submit" :disabled="!voucherForm.voucher_code || voucherForm.processing" class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">{{ voucherForm.processing ? 'Memproses...' : 'Gunakan' }}</button>
                        </form>
                        <p v-if="voucherForm.errors.voucher_code" class="mt-2 text-xs font-medium text-red-600">{{ voucherForm.errors.voucher_code }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Bank Info -->
                <div class="bg-white shadow-sm rounded-2xl p-6 border border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Detail Transfer Bank</h3>
                    <p class="text-sm text-gray-600 mb-6">Silakan transfer sejumlah nominal di atas ke rekening bank berikut:</p>
                    
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 space-y-3">
                        <div>
                            <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Nama Bank</p>
                            <p class="font-bold text-gray-900">BCA (Bank Central Asia)</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Nomor Rekening</p>
                            <p class="font-mono font-bold text-xl text-blue-600">8930 1234 5678</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Nama Rekening</p>
                            <p class="font-bold text-gray-900">PT Dova Kitchen Catering</p>
                        </div>
                    </div>
                </div>

                <!-- Upload Section -->
                <div class="bg-white shadow-sm rounded-2xl p-6 border border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Unggah Bukti Pembayaran</h3>
                    
                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- Email Input / Info for Receipt -->
                        <div v-if="!customerEmail" class="space-y-1.5">
                            <label for="customer-email" class="block text-xs sm:text-sm font-bold text-gray-700">
                                Email Penerima Struk <span class="text-gray-400 font-normal">(Opsional)</span>
                            </label>
                            <input 
                                id="customer-email"
                                type="email" 
                                v-model="form.email" 
                                placeholder="nama@email.com (opsional)"
                                class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none"
                                :disabled="order.payment_status === 'awaiting_verification' || order.payment_status === 'paid'"
                            />
                            <p class="text-[11px] text-gray-500">
                                Jika diisi, nota pesanan & struk resmi otomatis dikirimkan ke email ini.
                            </p>
                            <p v-if="form.errors.email" class="text-xs font-semibold text-red-600">
                                {{ form.errors.email }}
                            </p>
                        </div>
                        <div v-else class="text-xs text-gray-600 bg-gray-50 p-3 rounded-xl border border-gray-200">
                            Struk pemesanan otomatis akan dikirim ke: <strong class="text-gray-900">{{ customerEmail }}</strong>
                        </div>

                        <div class="relative border-2 border-dashed border-gray-300 rounded-xl p-6 hover:bg-gray-50 transition-colors text-center" :class="{ 'border-blue-400 bg-blue-50': previewUrl }">
                            <input 
                                type="file" 
                                @change="handleFileChange" 
                                accept="image/*" 
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                :disabled="order.payment_status === 'awaiting_verification' || order.payment_status === 'paid'"
                            />
                            
                            <div v-if="previewUrl" class="space-y-3">
                                <img :src="previewUrl" class="max-h-40 mx-auto rounded-lg shadow-sm" />
                                <p class="text-sm font-medium text-blue-600">File dipilih</p>
                                <p class="text-xs text-gray-400">Klik untuk mengganti gambar</p>
                            </div>
                            <div v-else class="space-y-2">
                                <UploadCloud class="w-10 h-10 text-gray-400 mx-auto" />
                                <p class="text-sm font-semibold text-gray-700">Klik atau seret gambar ke sini</p>
                                <p class="text-xs text-gray-500">PNG, JPG, WEBP hingga 10MB</p>
                            </div>
                        </div>

                        <p v-if="form.errors.payment_proof" class="text-xs font-semibold text-red-600 text-center">
                            {{ form.errors.payment_proof }}
                        </p>

                        <button 
                            type="submit" 
                            :disabled="!form.payment_proof || (!customerEmail && !form.email) || form.processing || order.payment_status === 'awaiting_verification' || order.payment_status === 'paid'"
                            class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-xl shadow-sm hover:bg-blue-700 disabled:opacity-50 transition-colors"
                        >
                            {{ form.processing ? 'Mengunggah...' : 'Kirim Bukti Pembayaran' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
