<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { 
    X, 
    UploadCloud, 
    CheckCircle2, 
    Copy, 
    Check, 
    CreditCard, 
    Mail, 
    Tag, 
    Utensils, 
    AlertCircle,
    ArrowLeft
} from 'lucide-vue-next';
import Swal from 'sweetalert2';

// Komponen Modal Pembayaran (dipanggil di Catalog/Index.vue setelah checkout berhasil):
// Menampilkan total tagihan, info rekening transfer, & form upload bukti bayar langsung tanpa pindah halaman.
const props = defineProps({
    isOpen: {
        type: Boolean,
        required: true,
    },
    order: {
        type: Object,
        default: () => null,
    },
    customerEmail: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['close', 'payment-submitted']);

const form = useForm({
    payment_proof: null,
    email: props.customerEmail || '',
});

const previewUrl = ref(null);
const copiedAccount = ref(false);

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

const copyAccountNumber = (accountNumber) => {
    navigator.clipboard.writeText(accountNumber);
    copiedAccount.value = true;
    setTimeout(() => { copiedAccount.value = false; }, 2000);
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Nomor rekening berhasil disalin!',
        showConfirmButton: false,
        timer: 1500
    });
};

// Handler Submit Bukti Bayar: mengirim [POST] (FormData) ke 'payment-proof.store' (/orders/{id}/payment-proof -> PaymentProofController@store)
// Setelah sukses -> tutup modal, tampilkan SweetAlert, lalu arahkan ke Riwayat Pesanan (/history)
const submitPaymentProof = () => {
    if (!props.order) return;
    if (!form.payment_proof) {
        form.setError('payment_proof', 'Silakan pilih file bukti transfer pembayaran.');
        return;
    }

    form.post(route('payment-proof.store', props.order.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            emit('payment-submitted');
            Swal.fire({
                icon: 'success',
                title: 'Bukti Pembayaran Terkirim! 🎉',
                text: 'Pesanan Anda sedang diverifikasi oleh admin. Struk resmi akan dikirim otomatis ke email Anda.',
                confirmButtonColor: '#059669',
                confirmButtonText: 'Lihat Riwayat Pesanan',
            }).then(() => {
                router.visit(route('history.index'));
            });
        },
    });
};

const formatPrice = (price) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(price || 0);
};
</script>

<template>
    <div v-if="isOpen && order" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop Blur -->
        <div 
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
            @click="emit('close')"
        ></div>

        <!-- Pop Up Dialog Container -->
        <div class="flex min-h-full items-center justify-center p-3 sm:p-5">
            <div 
                class="relative w-full max-w-lg transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all border border-gray-100 my-6"
                @click.stop
            >
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-gray-100 bg-white px-5 py-4">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0 border border-red-200">
                            <CreditCard class="w-4 h-4 stroke-[2.5]" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base sm:text-lg font-black text-gray-900 leading-tight truncate">
                                Pembayaran Pesanan
                            </h3>
                            <p class="text-[11px] text-gray-500 font-mono">
                                {{ order.order_code }}
                            </p>
                        </div>
                    </div>

                    <button 
                        type="button" 
                        @click="emit('close')" 
                        class="rounded-full p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition-colors cursor-pointer"
                        title="Tutup (Tetap Simpan Keranjang)"
                    >
                        <X class="w-5 h-5 stroke-[2.5]" />
                    </button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="max-h-[75vh] overflow-y-auto p-5 sm:p-6 space-y-4 text-xs sm:text-sm">
                    
                    <!-- 1. Tagihan & Diskon -->
                    <div class="rounded-2xl bg-gray-50/90 border border-gray-200/80 p-4 space-y-2">
                        <div class="flex justify-between items-center text-gray-600">
                            <span>Subtotal Pesanan</span>
                            <span class="font-bold text-gray-900">{{ formatPrice(order.subtotal_amount) }}</span>
                        </div>

                        <div v-if="order.discount_amount > 0" class="flex justify-between items-center text-emerald-700 font-bold bg-emerald-50 p-2 rounded-xl border border-emerald-100">
                            <div class="flex items-center space-x-1.5 min-w-0">
                                <Tag class="w-3.5 h-3.5 shrink-0" />
                                <span class="truncate">{{ order.discount_type || 'Potongan Diskon' }}</span>
                            </div>
                            <span class="shrink-0">-{{ formatPrice(order.discount_amount) }}</span>
                        </div>

                        <div class="flex justify-between items-baseline pt-2 border-t border-gray-200">
                            <span class="font-bold text-gray-800">Total Yang Harus Ditransfer</span>
                            <span class="text-xl sm:text-2xl font-black text-emerald-700">
                                {{ formatPrice(order.total_amount) }}
                            </span>
                        </div>
                    </div>

                    <!-- 2. Detail Transfer Bank BCA -->
                    <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-4 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-blue-800 uppercase tracking-wider">Transfer Bank</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-600 text-white">BCA</span>
                        </div>

                        <div class="flex items-center justify-between bg-white rounded-xl p-3 border border-blue-200/80 shadow-2xs">
                            <div>
                                <p class="text-[10px] text-gray-500 font-medium">Nomor Rekening</p>
                                <p class="font-mono text-base sm:text-lg font-black text-blue-700">8930 1234 5678</p>
                                <p class="text-[10px] text-gray-600 font-semibold mt-0.5">a.n. PT Dova Kitchen Catering</p>
                            </div>
                            <button 
                                type="button" 
                                @click="copyAccountNumber('893012345678')"
                                class="shrink-0 inline-flex items-center space-x-1 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer"
                                :class="copiedAccount ? 'bg-emerald-600 text-white' : 'bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200'"
                            >
                                <Check v-if="copiedAccount" class="w-3.5 h-3.5 mr-1 stroke-[3]" />
                                <Copy v-else class="w-3.5 h-3.5 mr-1" />
                                <span>{{ copiedAccount ? 'Tersalin' : 'Salin' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- 3. Form Input Email Penerima Struk (Opsional) -->
                    <div class="space-y-1.5">
                        <label class="block font-bold text-gray-900 text-xs">
                            Email Penerima Struk & Bukti <span class="text-gray-400 font-normal">(Opsional)</span>
                        </label>
                        <div class="relative">
                            <Mail class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                            <input 
                                type="email"
                                v-model="form.email"
                                placeholder="nama@email.com (opsional)"
                                class="w-full pl-10 pr-3 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 focus:outline-hidden focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all placeholder-gray-400 shadow-2xs"
                            />
                        </div>
                        <p class="text-[11px] text-gray-500">
                            Jika diisi, nota pesanan & struk resmi otomatis dikirimkan ke email ini.
                        </p>
                        <p v-if="form.errors.email" class="text-[11px] text-red-600 font-semibold">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- 4. Upload Bukti Transfer -->
                    <div class="space-y-1.5">
                        <label class="block font-bold text-gray-900 text-xs">
                            Unggah Bukti Transfer <span class="text-red-500">*</span>
                        </label>

                        <div 
                            v-if="!previewUrl"
                            class="relative border-2 border-dashed border-gray-300 hover:border-emerald-500 rounded-2xl p-5 text-center cursor-pointer transition-colors bg-gray-50/50 hover:bg-emerald-50/30"
                        >
                            <input 
                                type="file" 
                                accept="image/jpeg,image/png,image/jpg,image/webp,image/heic"
                                @change="handleFileChange" 
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                            />
                            <div class="flex flex-col items-center justify-center space-y-2 pointer-events-none">
                                <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                    <UploadCloud class="w-5 h-5" />
                                </div>
                                <div>
                                    <span class="font-bold text-xs text-emerald-700">Pilih foto bukti transfer</span>
                                    <p class="text-[10px] text-gray-400 mt-0.5">JPG, PNG, WEBP maks 10MB</p>
                                </div>
                            </div>
                        </div>

                        <!-- Preview Image -->
                        <div v-else class="relative rounded-2xl overflow-hidden border border-gray-200 bg-gray-50">
                            <img :src="previewUrl" alt="Bukti Transfer" class="w-full max-h-56 object-contain p-2" />
                            <div class="p-2 bg-white/95 border-t border-gray-200 flex items-center justify-between">
                                <span class="text-[11px] text-emerald-700 font-bold flex items-center">
                                    <CheckCircle2 class="w-3.5 h-3.5 mr-1" /> File siap dikirim
                                </span>
                                <label class="text-[11px] font-bold text-blue-600 hover:underline cursor-pointer">
                                    Ganti Foto
                                    <input type="file" accept="image/*" @change="handleFileChange" class="hidden" />
                                </label>
                            </div>
                        </div>

                        <p v-if="form.errors.payment_proof" class="text-[11px] text-red-600 font-semibold">
                            {{ form.errors.payment_proof }}
                        </p>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="border-t border-gray-100 bg-gray-50/80 px-5 py-4 flex flex-col sm:flex-row gap-2.5 justify-end">
                    <button 
                        type="button"
                        @click="emit('close')"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 text-gray-700 font-bold text-xs transition-colors cursor-pointer text-center"
                    >
                        Nanti Saja (Kembali ke Katalog)
                    </button>

                    <button 
                        type="button"
                        @click="submitPaymentProof"
                        :disabled="form.processing || !form.payment_proof || (!form.email && !customerEmail)"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:shadow-none"
                    >
                        <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ form.processing ? 'Mengunggah...' : 'Kirim Bukti Pembayaran' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
