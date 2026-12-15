<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Ticket, Users, Trash2, Sliders, Edit, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

// Props dari VoucherController@index ([GET] /admin/vouchers):
// - segments: daftar 6 nama segmen RFM
// - templates: daftar template voucher dari tabel 'voucher_templates'
// - criteria: daftar aturan ambang batas dari tabel 'rfm_segment_criteria'
const props = defineProps({
    segments: { type: Array, default: () => [] },
    selectedSegment: { type: String, default: '' },
    templates: { type: Array, default: () => [] },
    criteria: { type: Array, default: () => [] },
});

// Form Buat Template Voucher -> dikirim via [POST] ke 'admin.vouchers.store' (VoucherController@storeSegment)
const form = useForm({
    title: '', rfm_segment: '', discount_type: 'percentage',
    discount_value: '', min_purchase: 0, valid_until: '', notes: '',
});
const submit = () => form.post(route('admin.vouchers.store'), {
    onSuccess: () => form.reset(),
});
// Handler Hapus Template: kirim [DELETE] ke 'admin.voucher-templates.destroy' (VoucherController@destroyTemplate)
const remove = (template) => {
    if (confirm(`Hapus template ${template.title}?`)) form.delete(route('admin.voucher-templates.destroy', template.id));
};

// State & Form Edit Kriteria RFM -> dikirim via [PUT] ke 'admin.vouchers.criteria.update' (VoucherController@updateCriteria)
const editingCriterion = ref(null);
const criteriaForm = useForm({
    behavior_label: '',
    account_age_days: null,
    inactive_days: null,
    min_frequency: null,
    min_monetary: null,
    description: '',
    crm_recommendation: '',
});

const openEditCriteria = (item) => {
    editingCriterion.value = item;
    criteriaForm.behavior_label = item.behavior_label || '';
    criteriaForm.account_age_days = item.account_age_days;
    criteriaForm.inactive_days = item.inactive_days;
    criteriaForm.min_frequency = item.min_frequency;
    criteriaForm.min_monetary = item.min_monetary ? Number(item.min_monetary) : null;
    criteriaForm.description = item.description || '';
    criteriaForm.crm_recommendation = item.crm_recommendation || '';
};

const closeEditCriteria = () => {
    editingCriterion.value = null;
    criteriaForm.reset();
};

const submitCriteria = () => {
    if (!editingCriterion.value) return;
    criteriaForm.put(route('admin.vouchers.criteria.update', editingCriterion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeEditCriteria();
        },
    });
};

const formatPrice = (value) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
const formatDate = (value) => new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
// Filter Template via Query URL: kirim [GET] /admin/vouchers?rfm_segment=... ke VoucherController@index
const rfmFilter = ref(props.selectedSegment);
const filterTemplates = () => router.get(
    route('admin.vouchers.index'),
    rfmFilter.value ? { rfm_segment: rfmFilter.value } : {},
    { preserveState: true, preserveScroll: true, replace: true }
);
const filteredTemplates = computed(() => rfmFilter.value
    ? props.templates.filter(template => template.rfm_segment === rfmFilter.value)
    : props.templates
);
</script>

<template>
    <Head title="Manajemen Voucher" />
    <AdminLayout>
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-5 sm:px-6 sm:py-8 lg:px-8">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gray-900 text-white"><Ticket class="h-5 w-5" /></div>
                <div><h1 class="text-2xl font-black text-gray-900 sm:text-3xl">Manajemen Voucher</h1><p class="mt-1 text-sm text-gray-500">Buat template voucher berdasarkan kategori RFM, lalu terbitkan dari detail pelanggan yang sesuai.</p></div>
            </div>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]">
                <form @submit.prevent="submit" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
                    <h2 class="font-bold text-gray-900">Buat Template Voucher</h2>
                    <div>
                        <label for="voucher-title" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                            Nama Voucher <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="voucher-title"
                            v-model="form.title"
                            type="text"
                            placeholder="Promo Pelanggan Loyal"
                            required
                            class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                        >
                    </div>

                    <div>
                        <label for="voucher-segment" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                            Kategori RFM <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="voucher-segment"
                            v-model="form.rfm_segment"
                            required
                            class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                        >
                            <option value="">Pilih kategori</option>
                            <option v-for="segment in segments" :key="segment" :value="segment">{{ segment }}</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="discount-type" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                Jenis Potongan <span class="text-red-500">*</span>
                            </label>
                            <select
                                id="discount-type"
                                v-model="form.discount_type"
                                required
                                class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                            >
                                <option value="percentage">Persentase</option>
                                <option value="fixed">Nominal</option>
                            </select>
                        </div>
                        <div>
                            <label for="discount-value" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                Besaran Potongan <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="discount-value"
                                v-model="form.discount_value"
                                type="number"
                                min="1"
                                required
                                class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="min-purchase" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                Minimal Belanja
                            </label>
                            <input
                                id="min-purchase"
                                v-model="form.min_purchase"
                                type="number"
                                min="0"
                                class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                            >
                        </div>
                        <div>
                            <label for="valid-until" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                Berlaku Sampai <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="valid-until"
                                v-model="form.valid_until"
                                type="date"
                                required
                                class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="voucher-notes" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                            Catatan
                        </label>
                        <textarea
                            id="voucher-notes"
                            v-model="form.notes"
                            rows="2"
                            class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                        ></textarea>
                    </div>
                    <p v-if="form.errors.rfm_segment" class="text-sm text-red-600">{{ form.errors.rfm_segment }}</p>
                    <button :disabled="form.processing" class="w-full rounded-xl bg-gray-900 px-4 py-3 font-bold text-white disabled:opacity-50">{{ form.processing ? 'Menyimpan...' : 'Simpan Template' }}</button>
                </form>

                <div class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 border-b border-gray-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div><h2 class="font-bold text-gray-900">Template Voucher</h2><p class="text-sm text-gray-500">{{ filteredTemplates.length }} template ditampilkan</p></div>
                        <div class="flex items-center gap-2"><label for="rfm-filter" class="text-sm font-medium text-gray-700">Kategori</label><select id="rfm-filter" v-model="rfmFilter" @change="filterTemplates" class="rounded-lg border-gray-300 text-sm"><option value="">Semua kategori</option><option v-for="segment in segments" :key="segment" :value="segment">{{ segment }}</option></select><Users class="h-5 w-5 text-gray-400" /></div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                            <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-600">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Voucher</th>
                                    <th class="px-4 py-3 font-bold">Kategori RFM</th>
                                    <th class="px-4 py-3 font-bold">Potongan</th>
                                    <th class="px-4 py-3 font-bold">Min. belanja</th>
                                    <th class="px-4 py-3 font-bold">Berlaku sampai</th>
                                    <th class="px-4 py-3 text-right font-bold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="template in filteredTemplates" :key="template.id" class="align-top hover:bg-gray-50">
                                    <td class="px-4 py-4"><p class="font-bold text-gray-900">{{ template.title }}</p><p class="mt-1 font-mono text-xs text-gray-600">{{ template.code_prefix }}-ID-XXXXXX</p></td>
                                    <td class="px-4 py-4 text-gray-700">{{ template.rfm_segment }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-gray-700">{{ template.discount_type === 'percentage' ? Math.round(template.discount_value) + '%' : formatPrice(template.discount_value) }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-gray-700">{{ formatPrice(template.min_purchase) }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-gray-700">{{ formatDate(template.valid_until) }}</td>
                                    <td class="px-4 py-4 text-right"><button @click="remove(template)" class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus template"><Trash2 class="h-4 w-4" /></button></td>
                                </tr>
                                <tr v-if="filteredTemplates.length === 0">
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">{{ rfmFilter ? 'Belum ada template untuk kategori ini.' : 'Belum ada template voucher.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 2. Pengaturan Kriteria & Ambang Batas Segmen RFM (Database) -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm p-4 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-100 pb-4">
                    <div class="flex items-center space-x-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                            <Sliders class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="font-bold text-gray-900 text-base sm:text-lg">Kriteria Perilaku Belanja Segmen RFM (Database)</h2>
                            <p class="text-xs text-gray-500">Ambang batas (hari, frekuensi, belanja) tersimpan di database dan dapat diatur oleh Admin kapan saja.</p>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs sm:text-sm">
                        <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-600 font-bold">
                            <tr>
                                <th class="px-4 py-3">Kategori Segmen</th>
                                <th class="px-4 py-3">Kriteria & Batasan Belanja</th>
                                <th class="px-4 py-3">Deskripsi</th>
                                <th class="px-4 py-3">Rekomendasi CRM</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="c in criteria" :key="c.id" class="hover:bg-gray-50/75">
                                <td class="px-4 py-3.5 font-bold text-gray-900 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold"
                                        :class="{
                                            'bg-emerald-100 text-emerald-800': c.segment_name === 'Pelanggan Baru',
                                            'bg-blue-100 text-blue-800': c.segment_name === 'Pelanggan Loyal',
                                            'bg-purple-100 text-purple-800': c.segment_name === 'Big Spender',
                                            'bg-red-100 text-red-800': c.segment_name === 'Tidak Aktif',
                                            'bg-amber-100 text-amber-800': c.segment_name === 'Belum Pernah Belanja',
                                            'bg-gray-100 text-gray-800': c.segment_name === 'Pembeli Reguler',
                                        }"
                                    >
                                        {{ c.segment_name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 font-medium text-gray-800">
                                    <span class="inline-block bg-gray-50 border border-gray-200 px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-900">
                                        {{ c.behavior_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-gray-600 text-xs max-w-xs">{{ c.description || '-' }}</td>
                                <td class="px-4 py-3.5 text-gray-600 text-xs max-w-xs">{{ c.crm_recommendation || '-' }}</td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <button 
                                        @click="openEditCriteria(c)"
                                        class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 hover:bg-gray-200 text-gray-800 transition-colors cursor-pointer"
                                    >
                                        <Edit class="w-3.5 h-3.5 mr-1" />
                                        <span>Ubah Kriteria</span>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!criteria || criteria.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada kriteria di database.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Ubah Kriteria Segmen RFM -->
        <div v-if="editingCriterion" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-200 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="font-bold text-gray-900 text-base sm:text-lg">Ubah Kriteria: {{ editingCriterion.segment_name }}</h3>
                        <p class="text-xs text-gray-500">Perubahan kriteria disimpan di database dan memengaruhi pengelompokan pelanggan.</p>
                    </div>
                    <button @click="closeEditCriteria" class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitCriteria" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Label / Ringkasan Kriteria</label>
                        <input 
                            v-model="criteriaForm.behavior_label"
                            type="text" 
                            required 
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:border-emerald-600 outline-none"
                        />
                    </div>

                    <div v-if="editingCriterion.account_age_days !== null">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Batas Maksimal Usia Akun (Hari)</label>
                        <input 
                            v-model.number="criteriaForm.account_age_days"
                            type="number" 
                            min="1" 
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:border-emerald-600 outline-none"
                        />
                        <p class="text-[11px] text-gray-400 mt-0.5">Misal: 14 hari</p>
                    </div>

                    <div v-if="editingCriterion.inactive_days !== null">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Batas Hari Tidak Ada Transaksi (Hari)</label>
                        <input 
                            v-model.number="criteriaForm.inactive_days"
                            type="number" 
                            min="1" 
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:border-emerald-600 outline-none"
                        />
                        <p class="text-[11px] text-gray-400 mt-0.5">Misal: 30 hari tanpa transaksi</p>
                    </div>

                    <div v-if="editingCriterion.min_frequency !== null">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Minimal Frekuensi Transaksi Lunas</label>
                        <input 
                            v-model.number="criteriaForm.min_frequency"
                            type="number" 
                            min="1" 
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:border-emerald-600 outline-none"
                        />
                        <p class="text-[11px] text-gray-400 mt-0.5">Misal: 3 kali belanja</p>
                    </div>

                    <div v-if="editingCriterion.min_monetary !== null">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Minimal Rata-rata Belanja per Order (Rp)</label>
                        <input 
                            v-model.number="criteriaForm.min_monetary"
                            type="number" 
                            min="0" 
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:border-emerald-600 outline-none"
                        />
                        <p class="text-[11px] text-gray-400 mt-0.5">Misal: 150000</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Segmen</label>
                        <textarea 
                            v-model="criteriaForm.description"
                            rows="2" 
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:border-emerald-600 outline-none"
                        ></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Rekomendasi Tindakan CRM</label>
                        <textarea 
                            v-model="criteriaForm.crm_recommendation"
                            rows="2" 
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:border-emerald-600 outline-none"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-gray-100">
                        <button 
                            type="button" 
                            @click="closeEditCriteria"
                            class="px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 rounded-xl cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="criteriaForm.processing"
                            class="px-5 py-2 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-xs disabled:opacity-50 cursor-pointer"
                        >
                            {{ criteriaForm.processing ? 'Menyimpan...' : 'Simpan Kriteria' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
