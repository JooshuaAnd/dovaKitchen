<script setup>
import { Minus, Plus, TriangleAlert, Utensils, Tag, Flame } from 'lucide-vue-next';

// Komponen Kartu Menu di Catalog/Index.vue:
// Menampilkan info menu, badge peringatan pantangan/alergi (dari is_recommended & dietary_warnings),
// status cut-off (is_orderable), dan tombol Tambah / (+) (-) yang memancarkan event ke Catalog/Index.vue.
const props = defineProps({
    menu: {
        type: Object,
        required: true
    },
    quantity: {
        type: Number,
        default: 0
    }
});

const emit = defineEmits(['increment', 'decrement']);

// Memformat harga menu ke format Rupiah
const formattedPrice = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0
}).format(props.menu.price);
</script>

<template>
    <div 
        :class="[
            'relative bg-white rounded-2xl p-3 sm:p-4 border transition-all flex items-start justify-between gap-2.5 sm:gap-3 shadow-2xs hover:shadow-xs box-border overflow-hidden',
            menu.is_recommended ? 'border-gray-200/90' : 'border-amber-300 bg-amber-50/20'
        ]"
    >
        <!-- Left Side: Tag, Title, Price, Description, Allergens -->
        <div class="flex-1 min-w-0 flex flex-col justify-between self-stretch">
            <div>
                <!-- Status Badges -->
                <div class="flex items-center space-x-1.5 mb-1 flex-wrap gap-y-1">
                    <span 
                        v-if="!menu.is_recommended" 
                        class="inline-flex items-center text-[10px] font-bold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full border border-amber-200"
                    >
                        <TriangleAlert class="w-3 h-3 mr-1 text-amber-600" />
                        Pantangan
                    </span>
                    <span 
                        v-else-if="menu.is_best_seller" 
                        class="inline-flex items-center text-[10px] font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded-full border border-red-100"
                    >
                        <Flame class="w-2.5 h-2.5 mr-0.5 fill-red-600" />
                        Paling Laku
                    </span>
                    <span 
                        v-else 
                        class="inline-flex items-center text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100"
                    >
                        <Tag class="w-2.5 h-2.5 mr-1 text-emerald-600" />
                        Menu Pilihan
                    </span>
                </div>

                <!-- Menu Title -->
                <h4 class="font-bold text-sm sm:text-base text-gray-900 leading-snug line-clamp-2" :title="menu.name">
                    {{ menu.name }}
                </h4>

                <!-- Description -->
                <p v-if="menu.description" class="text-xs text-gray-500 mt-1 line-clamp-2 leading-relaxed">
                    {{ menu.description }}
                </p>

                <!-- Dietary Warning Box if not recommended -->
                <div v-if="!menu.is_recommended" class="mt-1.5 rounded-lg border border-amber-200 bg-amber-50 p-2 text-amber-900">
                    <p class="text-[11px] font-medium leading-tight">
                        ⚠️ Pantangan: {{ (menu.dietary_warnings || []).join(', ') }}
                    </p>
                </div>

                <!-- Allergens Chips -->
                <div v-if="menu.allergens && menu.allergens.length > 0" class="flex flex-wrap gap-1 mt-2">
                    <span 
                        v-for="allergen in menu.allergens" 
                        :key="allergen.id"
                        class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-600"
                    >
                        {{ allergen.name }}
                    </span>
                </div>
            </div>

            <!-- Price Display (Sesuai Referensi Gambar) -->
            <div class="mt-3 pt-2 border-t border-gray-100/80 flex items-baseline space-x-2">
                <span class="font-black text-sm sm:text-base text-gray-900">
                    {{ formattedPrice }}
                </span>
            </div>
        </div>

        <!-- Right Side: Square Photo & Action Button Underneath (Sesuai Referensi Gambar) -->
        <div class="w-24 xs:w-28 sm:w-32 shrink-0 flex flex-col items-center">
            <!-- Photo Container -->
            <div class="relative w-full aspect-square rounded-2xl overflow-hidden bg-gray-100 shadow-2xs mb-2">
                <img 
                    v-if="menu.photo_path" 
                    :src="menu.photo_path" 
                    :alt="menu.name" 
                    class="w-full h-full object-cover" 
                />
                <div v-else class="w-full h-full flex items-center justify-center text-gray-300">
                    <Utensils class="w-7 h-7" />
                </div>

                <!-- Unavailable / Sold Out Overlay -->
                <div 
                    v-if="!menu.is_orderable" 
                    class="absolute inset-0 bg-black/60 backdrop-blur-[1px] flex items-center justify-center text-[10px] font-bold text-white text-center p-1"
                >
                    Pemesanan Ditutup
                </div>
            </div>

            <!-- Action Button Underneath Photo (Sesuai Referensi GoFood/Rocket Chicken) -->
            <div v-if="menu.is_orderable" class="w-full">
                <!-- Quantity Counter (-) Qty (+) -->
                <div 
                    v-if="quantity > 0" 
                    class="w-full flex items-center justify-between border-2 border-emerald-600 bg-white rounded-full py-1 px-2.5 text-emerald-700 shadow-2xs"
                >
                    <button 
                        type="button"
                        @click.stop="emit('decrement', menu)" 
                        class="p-0.5 hover:text-red-500 transition-colors cursor-pointer"
                        title="Kurangi"
                    >
                        <Minus class="w-3.5 h-3.5 stroke-[2.5]" />
                    </button>
                    <span class="text-xs font-black px-1">{{ quantity }}</span>
                    <button 
                        type="button"
                        @click.stop="emit('increment', menu)" 
                        class="p-0.5 hover:text-emerald-500 transition-colors cursor-pointer"
                        title="Tambah"
                    >
                        <Plus class="w-3.5 h-3.5 stroke-[2.5]" />
                    </button>
                </div>

                <!-- Green Outline Tambah Button -->
                <button 
                    v-else
                    type="button"
                    @click.stop="emit('increment', menu)"
                    class="w-full py-1.5 px-3 bg-white border-2 border-emerald-600 hover:bg-emerald-50 active:scale-95 text-emerald-700 rounded-full text-xs font-black shadow-2xs transition-all text-center cursor-pointer"
                >
                    Tambah
                </button>
            </div>
            <span v-else class="text-[10px] font-bold text-gray-400 py-1">
                Tidak tersedia
            </span>
        </div>
    </div>
</template>
