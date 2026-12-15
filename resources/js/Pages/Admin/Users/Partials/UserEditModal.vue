<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { X, UserCheck, AlertCircle, Search, Check } from 'lucide-vue-next';
import dayjs from 'dayjs';

// Komponen Modal Edit Pelanggan (dipanggil di Admin/Users/Index.vue):
// Mengubah nama, no WhatsApp, email, tanggal lahir, dan pantangan alergi milik pelanggan.
const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    user: {
        type: Object,
        default: null,
    },
    allergens: {
        type: Array,
        default: () => [],
    }
});

const emit = defineEmits(['close']);

const allergenSearch = ref('');

const form = useForm({
    name: '',
    phone: '',
    email: '',
    date_of_birth: '',
    allergen_ids: [],
});

watch(() => props.user, (u) => {
    if (u) {
        form.name = u.name || '';
        form.phone = u.phone || '';
        form.email = u.email || '';
        form.date_of_birth = u.date_of_birth ? dayjs(u.date_of_birth).format('YYYY-MM-DD') : '';
        form.allergen_ids = Array.isArray(u.allergens) ? u.allergens.map(a => a.id) : [];
        form.clearErrors();
    }
}, { immediate: true });

const close = () => {
    form.clearErrors();
    emit('close');
};

const toggleAllergen = (id) => {
    const idx = form.allergen_ids.indexOf(id);
    if (idx > -1) {
        form.allergen_ids.splice(idx, 1);
    } else {
        form.allergen_ids.push(id);
    }
};

const removeAllergen = (id) => {
    form.allergen_ids = form.allergen_ids.filter(item => item !== id);
};

const clearAllAllergens = () => {
    form.allergen_ids = [];
};

// Filtered allergens by search query
const filteredAllergens = computed(() => {
    const q = allergenSearch.value.trim().toLowerCase();
    if (!q) return props.allergens;
    return props.allergens.filter(a => 
        (a.name && a.name.toLowerCase().includes(q)) ||
        (a.category && a.category.toLowerCase().includes(q))
    );
});

// Group filtered allergens by category
const groupedFilteredAllergens = computed(() => {
    const groups = {};
    for (const a of filteredAllergens.value) {
        const cat = a.category || 'Lainnya';
        if (!groups[cat]) groups[cat] = [];
        groups[cat].push(a);
    }
    return groups;
});

// Selected allergens objects for chips
const selectedAllergensList = computed(() => {
    return props.allergens.filter(a => form.allergen_ids.includes(a.id));
});

// Handler Submit Edit: mengirim [PUT] ke route 'admin.users.update' (/admin/users/{id} -> UserController@update)
const submit = () => {
    if (!props.user) return;
    form.put(route('admin.users.update', props.user.id), {
        preserveScroll: true,
        onSuccess: () => {
            close();
        },
    });
};
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[60] overflow-y-auto" aria-labelledby="edit-user-modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-slate-900/30 transition-opacity backdrop-blur-sm" @click="close" aria-hidden="true"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal Panel -->
            <div class="relative z-10 inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-gray-100">
                <form @submit.prevent="submit">
                    <!-- Header -->
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-white shrink-0">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center font-bold">
                                <UserCheck class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-gray-900" id="edit-user-modal-title">
                                    Edit Profil Pelanggan
                                </h3>
                                <p class="text-xs text-gray-500">Perbarui identitas, kontak, dan pantangan dietary kustomer.</p>
                            </div>
                        </div>
                        <button 
                            type="button" 
                            @click="close" 
                            class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors"
                            title="Tutup"
                        >
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Body -->
                    <div class="px-6 py-5 max-h-[75vh] overflow-y-auto space-y-4 text-xs">
                        <!-- Alert Error jika ada kegagalan validasi umum -->
                        <div v-if="Object.keys(form.errors).length > 0" class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 flex items-start space-x-2">
                            <AlertCircle class="w-4 h-4 shrink-0 mt-0.5 text-red-600" />
                            <div class="space-y-0.5">
                                <div class="font-bold">Mohon periksa kembali input berikut:</div>
                                <ul class="list-disc list-inside text-[11px] text-red-600">
                                    <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                                </ul>
                            </div>
                        </div>

                        <!-- 1. Nama & No HP -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="edit_user_name" class="block font-bold text-gray-700 mb-1">
                                    Nama Lengkap <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    id="edit_user_name"
                                    type="text" 
                                    v-model="form.name" 
                                    required 
                                    placeholder="Contoh: Budi Santoso"
                                    class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors"
                                    :class="{'border-red-400 ring-1 ring-red-400': form.errors.name}"
                                >
                                <p v-if="form.errors.name" class="mt-1 text-[11px] text-red-600 font-semibold">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label for="edit_user_phone" class="block font-bold text-gray-700 mb-1">
                                    No. WhatsApp / Telepon <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    id="edit_user_phone"
                                    type="text" 
                                    v-model="form.phone" 
                                    required 
                                    placeholder="Contoh: 08123456789 atau 628123456789"
                                    class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors"
                                    :class="{'border-red-400 ring-1 ring-red-400': form.errors.phone}"
                                >
                                <p v-if="form.errors.phone" class="mt-1 text-[11px] text-red-600 font-semibold">{{ form.errors.phone }}</p>
                            </div>
                        </div>

                        <!-- 2. Email & Tanggal Lahir -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="edit_user_email" class="block font-bold text-gray-700 mb-1">
                                    Alamat Email <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    id="edit_user_email"
                                    type="email" 
                                    v-model="form.email" 
                                    required 
                                    placeholder="pelanggan@email.com"
                                    class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors"
                                    :class="{'border-red-400 ring-1 ring-red-400': form.errors.email}"
                                >
                                <p v-if="form.errors.email" class="mt-1 text-[11px] text-red-600 font-semibold">{{ form.errors.email }}</p>
                            </div>

                            <div>
                                <label for="edit_user_dob" class="block font-bold text-gray-700 mb-1">
                                    Tanggal Lahir <span class="text-gray-400 font-normal">(Opsional)</span>
                                </label>
                                <input 
                                    id="edit_user_dob"
                                    type="date" 
                                    v-model="form.date_of_birth" 
                                    class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors"
                                    :class="{'border-red-400 ring-1 ring-red-400': form.errors.date_of_birth}"
                                >
                                <p v-if="form.errors.date_of_birth" class="mt-1 text-[11px] text-red-600 font-semibold">{{ form.errors.date_of_birth }}</p>
                            </div>
                        </div>

                        <!-- 3. Profil Pantangan / Dietary Allergens -->
                        <div class="pt-2 border-t border-gray-100">
                            <div class="flex items-center justify-between mb-2">
                                <div>
                                    <label class="block font-bold text-gray-800 text-xs">Pantangan Alergi / Dietary</label>
                                    <p class="text-[11px] text-gray-500">Pilih bahan baku yang dihindari oleh kustomer ini.</p>
                                </div>
                                <button 
                                    v-if="form.allergen_ids.length > 0" 
                                    type="button" 
                                    @click="clearAllAllergens" 
                                    class="text-[11px] text-red-600 hover:text-red-800 font-semibold"
                                >
                                    Hapus Semua ({{ form.allergen_ids.length }})
                                </button>
                            </div>

                            <!-- Selected Chips -->
                            <div v-if="selectedAllergensList.length > 0" class="flex flex-wrap gap-1.5 p-2.5 mb-2.5 bg-gray-50 border border-gray-200 rounded-xl">
                                <span 
                                    v-for="sel in selectedAllergensList" 
                                    :key="sel.id"
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200"
                                >
                                    {{ sel.name }}
                                    <button 
                                        type="button" 
                                        @click="removeAllergen(sel.id)" 
                                        class="ml-1 text-red-400 hover:text-red-700 font-bold focus:outline-none"
                                        title="Hapus"
                                    >
                                        &times;
                                    </button>
                                </span>
                            </div>

                            <!-- Search Allergen Input -->
                            <div class="relative mb-2.5">
                                <Search class="w-3.5 h-3.5 absolute left-3 top-3 text-gray-400" />
                                <input 
                                    type="text" 
                                    v-model="allergenSearch" 
                                    placeholder="Cari nama bahan makanan / alergen..."
                                    class="w-full pl-8 pr-3.5 py-2 bg-white border border-gray-300 rounded-xl text-xs text-gray-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none"
                                >
                            </div>

                            <!-- Category Checklist Box -->
                            <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-xl p-3 bg-white space-y-3">
                                <div v-for="(items, category) in groupedFilteredAllergens" :key="category">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">
                                        {{ category }}
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                                        <div 
                                            v-for="a in items" 
                                            :key="a.id"
                                            @click="toggleAllergen(a.id)"
                                            class="flex items-center space-x-2 p-1.5 rounded-lg border cursor-pointer select-none transition-colors text-xs"
                                            :class="form.allergen_ids.includes(a.id) ? 'bg-red-50 border-red-200 text-red-700 font-bold' : 'bg-gray-50 border-gray-100 text-gray-700 hover:bg-gray-100'"
                                        >
                                            <input 
                                                type="checkbox" 
                                                :checked="form.allergen_ids.includes(a.id)" 
                                                class="rounded border-gray-300 text-red-600 focus:ring-0 pointer-events-none w-3.5 h-3.5"
                                            >
                                            <span class="truncate">{{ a.name }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="filteredAllergens.length === 0" class="text-center py-4 text-gray-400 italic text-[11px]">
                                    Tidak ada bahan makanan yang cocok dengan kata kunci.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-end space-x-3 shrink-0">
                        <button 
                            type="button" 
                            @click="close" 
                            class="px-4 py-2 bg-white border border-gray-300 rounded-xl text-xs font-bold text-gray-700 hover:bg-gray-100 transition-colors shadow-xs"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="form.processing"
                            class="px-5 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold hover:bg-blue-700 disabled:opacity-50 transition-colors shadow-xs flex items-center space-x-1.5"
                        >
                            <Check v-if="!form.processing" class="w-3.5 h-3.5" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>