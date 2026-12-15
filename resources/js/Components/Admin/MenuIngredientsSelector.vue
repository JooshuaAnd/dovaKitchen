<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { 
    ChevronDown, 
    Search, 
    Plus, 
    X, 
    Check, 
    ShieldAlert, 
    Sparkles, 
    RotateCcw,
    CheckCircle2,
    Info
} from 'lucide-vue-next';

// Komponen Anak (Dipakai di Menus/Create.vue & Menus/Edit.vue):
// Menerima 'modelValue' (array ID bahan terpilih lewat v-model) & 'allergens' (daftar semua bahan dari Controller)
const props = defineProps({
    modelValue: {
        type: Array,
        default: () => []
    },
    allergens: {
        type: Array,
        default: () => []
    }
});

// Mengirim event ke form induk (Create.vue / Edit.vue) setiap kali pilihan bahan berubah
const emit = defineEmits(['update:modelValue']);

// Salinan lokal daftar bahan baku agar bahan baru yang dibuat lewat modal bisa langsung muncul tanpa reload halaman
const allAllergens = ref([...props.allergens]);

// Category presentation configurations (Monochromatic & Minimalist)
const categoryMeta = {
    'Seafood': {
        label: 'Seafood (Makanan Laut)',
        icon: '🦐',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-300',
        chipBg: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200'
    },
    'Meat': {
        label: 'Daging & Unggas (Meat)',
        icon: '🥩',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-300',
        chipBg: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200'
    },
    'Dairy & Telur': {
        label: 'Dairy & Telur (Susu, Olahan, Telur)',
        icon: '🥛',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-300',
        chipBg: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200'
    },
    'Kacang & Biji': {
        label: 'Kacang & Biji-bijian',
        icon: '🥜',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-300',
        chipBg: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200'
    },
    'Gluten & Gandum': {
        label: 'Gluten & Gandum (Tepung, Mi, Roti)',
        icon: '🌾',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-300',
        chipBg: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200'
    },
    'Seasoning': {
        label: 'Bumbu & Penyedap (Seasoning)',
        icon: '🧂',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-300',
        chipBg: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200'
    },
    'Lainnya': {
        label: 'Preferensi Rasa & Lainnya',
        icon: '🌶️',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-300',
        chipBg: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200'
    }
};

const getCategoryMeta = (category) => {
    return categoryMeta[category] || {
        label: category,
        icon: '🥗',
        accentBg: 'bg-gray-50',
        accentBorder: 'border-gray-200',
        badgeBg: 'bg-gray-100 text-gray-800 border-gray-200',
        chipBg: 'bg-gray-50 text-gray-800 border-gray-300 hover:bg-gray-100'
    };
};

// Desired category display ordering
const orderedCategories = [
    'Seafood',
    'Meat',
    'Dairy & Telur',
    'Kacang & Biji',
    'Gluten & Gandum',
    'Seasoning',
    'Lainnya'
];

// Blok Pengelompokan Data: mengelompokkan array bahan baku berdasarkan kolom 'category' untuk ditampilkan per kartu dropdown
const groupedAllergens = computed(() => {
    const groups = {};
    
    // Initialize ordered categories
    orderedCategories.forEach(cat => {
        groups[cat] = [];
    });

    allAllergens.value.forEach(allergen => {
        const cat = allergen.category || 'Lainnya';
        if (!groups[cat]) {
            groups[cat] = [];
        }
        groups[cat].push(allergen);
    });

    // Remove empty groups if any
    Object.keys(groups).forEach(key => {
        if (groups[key].length === 0 && !orderedCategories.includes(key)) {
            delete groups[key];
        }
    });

    return groups;
});

// Dropdown and search states
const openCategory = ref(null);
const searchQueries = ref({});

const toggleCategory = (category) => {
    if (openCategory.value === category) {
        openCategory.value = null;
    } else {
        openCategory.value = category;
        if (!searchQueries.value[category]) {
            searchQueries.value[category] = '';
        }
    }
};

// Filtered items per category dropdown
const getFilteredItems = (category, items) => {
    const q = (searchQueries.value[category] || '').trim().toLowerCase();
    if (!q) return items;
    return items.filter(item => item.name.toLowerCase().includes(q));
};

// Helper to check selection
const isSelected = (id) => {
    return props.modelValue.includes(id);
};

// Blok Toggle Pilihan: menambah atau menghapus ID bahan dari array modelValue lalu emit ke form induk
const toggleAllergen = (id) => {
    const updated = [...props.modelValue];
    const idx = updated.indexOf(id);
    if (idx === -1) {
        updated.push(id);
    } else {
        updated.splice(idx, 1);
    }
    emit('update:modelValue', updated);
};

// Quick select/deselect per category
const selectAllInCategory = (category, items) => {
    const itemIds = items.map(i => i.id);
    const set = new Set([...props.modelValue, ...itemIds]);
    emit('update:modelValue', Array.from(set));
};

const deselectAllInCategory = (category, items) => {
    const itemIds = new Set(items.map(i => i.id));
    const updated = props.modelValue.filter(id => !itemIds.has(id));
    emit('update:modelValue', updated);
};

const getSelectedInCategory = (items) => {
    return items.filter(item => isSelected(item.id));
};

// Summary of all selected allergens
const selectedAllergensList = computed(() => {
    return allAllergens.value.filter(a => isSelected(a.id));
});

const clearAll = () => {
    if (confirm('Apakah Anda yakin ingin menghapus semua bahan baku yang dipilih?')) {
        emit('update:modelValue', []);
    }
};

// Quick Add Ingredient Modal
const showAddModal = ref(false);
const newIngredientName = ref('');
const newIngredientCategory = ref('Seafood');
const isSubmittingNew = ref(false);
const addErrorMsg = ref('');

const openAddModal = (defaultCategory = 'Seafood') => {
    newIngredientName.value = '';
    newIngredientCategory.value = defaultCategory;
    addErrorMsg.value = '';
    showAddModal.value = true;
};

// Blok Tambah Bahan Baru (Modal Quick-Add):
// Mengirim request [POST] via Axios ke route 'admin.allergens.store' (/admin/allergens -> AllergenController@store)
// untuk menyimpan bahan baku baru ke tabel 'allergens' sekaligus langsung memilihnya di form menu.
const submitNewIngredient = async () => {
    if (!newIngredientName.value.trim()) {
        addErrorMsg.value = 'Nama bahan baku wajib diisi.';
        return;
    }

    isSubmittingNew.value = true;
    addErrorMsg.value = '';

    try {
        const response = await window.axios.post(window.route('admin.allergens.store'), {
            name: newIngredientName.value.trim(),
            category: newIngredientCategory.value
        });

        if (response.data && response.data.allergen) {
            const created = response.data.allergen;
            // Add to local list
            allAllergens.value.push(created);
            // Auto-select this newly created ingredient
            const updated = [...props.modelValue, created.id];
            emit('update:modelValue', updated);
            
            showAddModal.value = false;
            newIngredientName.value = '';
        }
    } catch (err) {
        if (err.response && err.response.data && err.response.data.message) {
            addErrorMsg.value = err.response.data.message;
        } else {
            addErrorMsg.value = 'Gagal menambahkan bahan baku. Silakan coba lagi.';
        }
    } finally {
        isSubmittingNew.value = false;
    }
};

// Close dropdown on click outside
const closeOnOutsideClick = (e) => {
    if (openCategory.value && !e.target.closest('.category-combobox-container')) {
        openCategory.value = null;
    }
};

onMounted(() => {
    document.addEventListener('click', closeOnOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener('click', closeOnOutsideClick);
});
</script>

<template>
    <div class="space-y-6">
        <!-- Header Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-gray-200 gap-2">
            <div>
                <label class="block text-base font-bold text-gray-900">
                    Bahan Baku & Profil Dietary
                </label>
                <p class="text-xs text-gray-500 mt-0.5">
                    Pilih bahan baku spesifik berdasarkan kategori untuk pencocokan otomatis dengan pantangan/alergi kustomer.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button 
                    type="button" 
                    @click="openAddModal()" 
                    class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-gray-800 bg-gray-100 hover:bg-gray-200 rounded-lg border border-gray-300 transition-colors shadow-2xs"
                >
                    <Plus class="w-3.5 h-3.5 mr-1" />
                    Tambah Bahan Baru
                </button>
            </div>
        </div>

        <!-- Combo Boxes Grid (Categorized) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div 
                v-for="(items, category) in groupedAllergens" 
                :key="category" 
                class="category-combobox-container relative bg-white rounded-xl border border-gray-200 hover:border-gray-300 transition-all shadow-xs"
                :class="{'ring-2 ring-gray-900/10 border-gray-900': openCategory === category}"
            >
                <!-- Category Box Trigger -->
                <div class="p-3.5">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center text-sm font-bold text-gray-800">
                            <span class="text-base mr-1.5">{{ getCategoryMeta(category).icon }}</span>
                            {{ getCategoryMeta(category).label }}
                        </span>
                        
                        <span 
                            v-if="getSelectedInCategory(items).length > 0" 
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold"
                            :class="getCategoryMeta(category).badgeBg"
                        >
                            {{ getSelectedInCategory(items).length }} dipilih
                        </span>
                        <span v-else class="text-xs text-gray-400 font-medium">
                            0 dipilih
                        </span>
                    </div>

                    <!-- Combo Box Button -->
                    <button 
                        type="button"
                        @click.stop="toggleCategory(category)"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 text-left text-sm bg-gray-50 hover:bg-gray-100/80 border border-gray-200 rounded-lg transition-colors focus:outline-none focus:ring-1 focus:ring-gray-900"
                    >
                        <span class="truncate text-gray-700 font-medium text-xs sm:text-sm">
                            <template v-if="getSelectedInCategory(items).length === 0">
                                Pilih bahan {{ category }}...
                            </template>
                            <template v-else-if="getSelectedInCategory(items).length <= 2">
                                {{ getSelectedInCategory(items).map(i => i.name).join(', ') }}
                            </template>
                            <template v-else>
                                {{ getSelectedInCategory(items).slice(0, 2).map(i => i.name).join(', ') }} +{{ getSelectedInCategory(items).length - 2 }} lainnya
                            </template>
                        </span>
                        <ChevronDown 
                            class="w-4 h-4 text-gray-400 ml-2 shrink-0 transition-transform duration-200"
                            :class="{'rotate-180 text-gray-900': openCategory === category}"
                        />
                    </button>

                    <!-- Selected Chips in this Category -->
                    <div v-if="getSelectedInCategory(items).length > 0" class="flex flex-wrap gap-1.5 mt-2.5">
                        <span 
                            v-for="item in getSelectedInCategory(items)" 
                            :key="item.id"
                            class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium border transition-colors group"
                            :class="getCategoryMeta(category).chipBg"
                        >
                            <span>{{ item.name }}</span>
                            <button 
                                type="button" 
                                @click.stop="toggleAllergen(item.id)" 
                                class="ml-1.5 opacity-60 hover:opacity-100 hover:text-red-700 focus:outline-none cursor-pointer"
                                title="Hapus bahan"
                            >
                                <X class="w-3 h-3" />
                            </button>
                        </span>
                    </div>
                </div>

                <!-- Dropdown Card -->
                <transition
                    enter-active-class="transition ease-out duration-150"
                    enter-from-class="transform opacity-0 scale-95"
                    enter-to-class="transform opacity-100 scale-100"
                    leave-active-class="transition ease-in duration-100"
                    leave-from-class="transform opacity-100 scale-100"
                    leave-to-class="transform opacity-0 scale-95"
                >
                    <div 
                        v-if="openCategory === category" 
                        class="absolute left-0 right-0 top-full mt-1.5 z-40 bg-white rounded-xl shadow-xl border border-gray-300 overflow-hidden"
                    >
                        <!-- Search & Quick Action Header -->
                        <div class="p-2.5 bg-gray-50 border-b border-gray-200 space-y-2">
                            <div class="relative">
                                <Search class="w-3.5 h-3.5 absolute left-2.5 top-2.5 text-gray-400" />
                                <input 
                                    v-model="searchQueries[category]" 
                                    type="text" 
                                    :placeholder="'Cari ' + category + '...'" 
                                    class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-gray-300 rounded-md focus:border-gray-900 focus:ring-1 focus:ring-gray-900 outline-none"
                                    @click.stop
                                >
                            </div>
                            <div class="flex items-center justify-between text-xs px-1">
                                <span class="text-gray-500 font-medium">
                                    {{ getFilteredItems(category, items).length }} bahan tersedia
                                </span>
                                <div class="space-x-2">
                                    <button 
                                        type="button" 
                                        @click.stop="selectAllInCategory(category, items)"
                                        class="text-gray-900 hover:text-black font-bold cursor-pointer"
                                    >
                                        Pilih Semua
                                    </button>
                                    <span class="text-gray-300">|</span>
                                    <button 
                                        type="button" 
                                        @click.stop="deselectAllInCategory(category, items)"
                                        class="text-gray-500 hover:text-gray-700 cursor-pointer"
                                    >
                                        Batal Semua
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Checkbox List -->
                        <div class="max-h-56 overflow-y-auto p-1.5 divide-y divide-gray-100">
                            <label 
                                v-for="item in getFilteredItems(category, items)" 
                                :key="item.id"
                                class="flex items-center px-3 py-2 rounded-lg hover:bg-gray-100 cursor-pointer select-none transition-colors"
                                :class="{'bg-gray-100 text-gray-900 font-semibold': isSelected(item.id)}"
                                @click.stop
                            >
                                <input 
                                    type="checkbox" 
                                    :checked="isSelected(item.id)" 
                                    @change="toggleAllergen(item.id)"
                                    class="w-4 h-4 text-gray-900 rounded border-gray-300 focus:ring-gray-900 cursor-pointer"
                                >
                                <span class="ml-2.5 text-xs sm:text-sm text-gray-700 flex-1" :class="{'text-gray-950 font-bold': isSelected(item.id)}">
                                    {{ item.name }}
                                </span>
                                <Check v-if="isSelected(item.id)" class="w-4 h-4 text-gray-900 ml-2 shrink-0" />
                            </label>

                            <div v-if="getFilteredItems(category, items).length === 0" class="py-6 text-center text-xs text-gray-500">
                                Tidak ada bahan yang cocok dengan pencarian.
                            </div>
                        </div>

                        <!-- Bottom add shortcut -->
                        <div class="p-2 bg-gray-50 border-t border-gray-200 flex items-center justify-between text-xs">
                            <button 
                                type="button" 
                                @click.stop="openAddModal(category)"
                                class="text-gray-900 hover:text-black font-bold flex items-center cursor-pointer"
                            >
                                <Plus class="w-3 h-3 mr-1" /> Tambah bahan di {{ category }}
                            </button>
                            <button 
                                type="button" 
                                @click.stop="openCategory = null"
                                class="px-2.5 py-1 bg-white hover:bg-gray-100 border border-gray-300 rounded font-bold text-gray-700 cursor-pointer"
                            >
                                Selesai
                            </button>
                        </div>
                    </div>
                </transition>
            </div>
        </div>


        <!-- Add Ingredient Modal -->
        <div v-if="showAddModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 sm:p-6">
            <div class="max-h-[calc(100vh-2rem)] w-full max-w-md overflow-y-auto rounded-2xl border border-gray-200 bg-white p-4 shadow-2xl animate-in fade-in zoom-in-95 duration-150 sm:max-h-none sm:p-6">
                <div class="mb-5 flex items-start justify-between gap-3 border-b border-gray-200 pb-4">
                    <h3 class="flex min-w-0 items-center text-base font-bold leading-6 text-gray-900 sm:text-lg">
                        <Plus class="mr-1.5 h-5 w-5 shrink-0 text-gray-800" />
                        <span>Tambah Bahan Baku Baru</span>
                    </h3>
                    <button 
                        type="button" 
                        @click="showAddModal = false" 
                        class="shrink-0 rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 cursor-pointer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div v-if="addErrorMsg" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-medium text-red-700">
                    {{ addErrorMsg }}
                </div>

                <div class="space-y-5">
                    <div>
                        <label for="new-ingredient-name" class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">
                            Nama Bahan Baku <span class="text-red-500">*</span>
                        </label>
                        <input 
                            id="new-ingredient-name"
                            v-model="newIngredientName"
                            type="text"
                            placeholder="Contoh: Lobster, Jamur Enoki, Keju Mozzarella..."
                            class="block w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-base font-medium text-gray-900 shadow-xs outline-none transition-colors focus:border-gray-900 focus:ring-1 focus:ring-gray-900"
                            @keyup.enter="submitNewIngredient"
                        >
                    </div>

                    <div>
                        <label for="new-ingredient-category" class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">
                            Kategori <span class="text-red-500">*</span>
                        </label>
                        <select 
                            id="new-ingredient-category"
                            v-model="newIngredientCategory"
                            class="block w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-base font-medium text-gray-900 shadow-xs outline-none transition-colors focus:border-gray-900 focus:ring-1 focus:ring-gray-900"
                        >
                            <option v-for="cat in orderedCategories" :key="cat" :value="cat">
                                {{ getCategoryMeta(cat).icon }} {{ getCategoryMeta(cat).label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button 
                        type="button" 
                        @click="showAddModal = false" 
                        class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-800 cursor-pointer sm:w-auto"
                    >
                        Batal
                    </button>
                    <button 
                        type="button" 
                        @click="submitNewIngredient" 
                        :disabled="isSubmittingNew || !newIngredientName.trim()"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-gray-900 px-4 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-black disabled:opacity-50 cursor-pointer sm:w-auto"
                    >
                        <span v-if="isSubmittingNew">Menyimpan...</span>
                        <span v-else>Simpan & Gunakan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
