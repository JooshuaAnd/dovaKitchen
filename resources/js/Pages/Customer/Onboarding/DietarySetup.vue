<script setup>
import { computed, ref, onMounted } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ChefHat, ChevronDown, ChevronUp } from 'lucide-vue-next';
import AllergenBadge from '@/Components/Customer/AllergenBadge.vue';

// Props dari route GET /dietary-setup (routes/web.php):
// - allergens: daftar semua bahan/alergen dari tabel 'allergens'
// - userAllergens: alergen yang sudah pernah dipilih pelanggan ini
const props = defineProps({
    allergens: {
        type: Array,
        required: true,
    },
    userAllergens: {
        type: Array,
        default: () => []
    }
});

// State form Inertia berisi array ID alergen pilihan pelanggan
const form = useForm({
    allergen_ids: props.userAllergens.map(a => a.id) || [],
});

// Mengelompokkan daftar alergen berdasarkan kategori untuk ditampilkan sebagai dropdown terpisah
const groupedAllergens = computed(() => {
    return props.allergens.reduce((acc, allergen) => {
        if (!acc[allergen.category]) {
            acc[allergen.category] = [];
        }
        acc[allergen.category].push(allergen);
        return acc;
    }, {});
});

const expandedCategory = ref(null);
const searchQueries = ref({});

const toggleCategory = (category) => {
    if (expandedCategory.value === category) {
        expandedCategory.value = null;
    } else {
        expandedCategory.value = category;
        // Focus or initialize search query if needed
        if (!searchQueries.value[category]) {
            searchQueries.value[category] = '';
        }
    }
};

const filteredItems = (category, items) => {
    const query = searchQueries.value[category] || '';
    if (!query) return items;
    return items.filter(i => i.name.toLowerCase().includes(query.toLowerCase()));
};

const getSelectedText = (category, items) => {
    const selected = items.filter(item => form.allergen_ids.includes(item.id));
    if (selected.length === 0) return `Pilih dari ${category}...`;
    if (selected.length === 1) return selected[0].name;
    return `${selected.length} item dipilih`;
};

const getSelectedItems = (items) => {
    return items.filter(item => form.allergen_ids.includes(item.id));
};

// Menambah/menghapus ID alergen di form.allergen_ids saat checkbox atau chip diklik
const toggleAllergen = (allergen) => {
    const index = form.allergen_ids.indexOf(allergen.id);
    if (index === -1) {
        form.allergen_ids.push(allergen.id);
    } else {
        form.allergen_ids.splice(index, 1);
    }
};

// Handler Submit: mengirim [POST] ke route 'dietary-profile.update' (/dietary-profile -> DietaryProfileController@update)
// untuk menyimpan relasi 'user_allergens' lalu otomatis redirect ke Katalog (/catalog)
const submit = () => {
    form.post(route('dietary-profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Profil Diet" />
    
    <div class="min-h-screen bg-white flex flex-col justify-start px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <div class="mx-auto w-full max-w-md text-center">
            <ChefHat class="mx-auto h-12 w-12 text-red-600" />
            <h2 class="mx-auto mt-5 max-w-sm text-3xl leading-tight font-black text-gray-900">Apakah Anda memiliki alergi atau pantangan makanan?</h2>
            <p class="mx-auto mt-3 max-w-sm text-sm leading-6 text-gray-600">
                Pilih bahan makanan yang tidak bisa Anda makan. Kami akan menyembunyikan menu yang mengandung alergen ini.
            </p>
        </div>

        <div class="mx-auto mt-6 w-full max-w-xl sm:mt-8">
            <div class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-6 shadow-sm sm:px-10 sm:py-8">
                <form @submit.prevent="submit">
                    <div class="relative mb-8 space-y-5 text-left">
                        <!-- Full screen overlay to close dropdowns -->
                        <div v-if="expandedCategory" @click="expandedCategory = null" class="fixed inset-0 z-0"></div>
                        
                        <div 
                            v-for="(items, category) in groupedAllergens" 
                            :key="category" 
                            class="relative"
                            :class="expandedCategory === category ? 'z-50' : 'z-10'"
                        >
                            <label class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">{{ category }}</label>
                            
                            <div class="relative">
                                <button 
                                    type="button"
                                    @click="toggleCategory(category)"
                                    class="w-full rounded-xl border border-gray-300 bg-white py-3.5 pl-4 pr-10 text-left text-base font-medium text-gray-900 shadow-xs transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 sm:text-sm"
                                    :class="{'border-blue-500 ring-2 ring-blue-500': expandedCategory === category}"
                                >
                                    <span class="block truncate text-gray-700 font-medium">
                                        {{ getSelectedText(category, items) }}
                                    </span>
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                        <ChevronDown class="h-5 w-5 text-gray-400 transition-transform duration-200" :class="{'transform rotate-180': expandedCategory === category}" aria-hidden="true" />
                                    </span>
                                </button>
                                
                                <transition
                                    enter-active-class="transition ease-out duration-100"
                                    enter-from-class="transform opacity-0 scale-95"
                                    enter-to-class="transform opacity-100 scale-100"
                                    leave-active-class="transition ease-in duration-75"
                                    leave-from-class="transform opacity-100 scale-100"
                                    leave-to-class="transform opacity-0 scale-95"
                                >
                                    <div v-show="expandedCategory === category" class="absolute z-20 mt-1 flex max-h-60 w-full flex-col rounded-xl bg-white py-2 text-base shadow-xl ring-1 ring-black/5 focus:outline-none sm:text-sm">
                                        <div class="px-3 pb-2 border-b border-gray-100">
                                            <input 
                                                type="text" 
                                                v-model="searchQueries[category]" 
                                                placeholder="Ketik untuk mencari..." 
                                                class="w-full rounded-lg border-gray-300 py-2 text-base focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                                @click.stop
                                            >
                                        </div>
                                        <div class="overflow-y-auto flex-1">
                                            <div 
                                                v-for="allergen in filteredItems(category, items)" 
                                                :key="allergen.id" 
                                                class="text-gray-900 cursor-pointer select-none relative py-2.5 pl-4 pr-4 hover:bg-gray-50 flex items-center transition-colors" 
                                                @click="toggleAllergen(allergen)"
                                            >
                                                <input 
                                                    type="checkbox" 
                                                    :checked="form.allergen_ids.includes(allergen.id)" 
                                                    class="h-4 w-4 text-blue-600 border-gray-300 rounded mr-3 pointer-events-none focus:ring-0"
                                                >
                                                <span class="font-normal block truncate" :class="{'font-medium text-blue-700': form.allergen_ids.includes(allergen.id)}">
                                                    {{ allergen.name }}
                                                </span>
                                            </div>
                                            <div v-if="filteredItems(category, items).length === 0" class="px-4 py-3 text-sm text-gray-500 text-center">
                                                Tidak ditemukan
                                            </div>
                                        </div>
                                    </div>
                                </transition>
                            </div>

                            <!-- Selected items chips -->
                            <div v-if="getSelectedItems(items).length > 0" class="flex flex-wrap gap-1.5 mt-2">
                                <span 
                                    v-for="sel in getSelectedItems(items)" 
                                    :key="sel.id"
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200"
                                >
                                    {{ sel.name }}
                                    <button 
                                        type="button" 
                                        @click="toggleAllergen(sel)" 
                                        class="ml-1.5 text-red-400 hover:text-red-700 font-bold focus:outline-none"
                                        title="Hapus"
                                    >
                                        &times;
                                    </button>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-8 flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <button 
                            type="button" 
                            @click="form.allergen_ids = []" 
                            class="text-sm font-semibold text-gray-500 hover:text-gray-900"
                        >
                            Hapus semua
                        </button>
                        <button 
                            type="submit" 
                            :disabled="form.processing"
                            class="inline-flex w-full justify-center rounded-xl border border-transparent bg-blue-600 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition-colors hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 sm:w-auto"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan & Lanjutkan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
