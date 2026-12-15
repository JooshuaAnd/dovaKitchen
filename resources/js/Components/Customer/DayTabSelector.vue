<script setup>
// Komponen Tab Pemilih Hari (Senin-Jumat) di Catalog/Index.vue:
// Menerima daftar 'days' & 'modelValue' (hari terpilih), lalu memancarkan 'update:modelValue' saat tab diklik.
defineProps({
    days: {
        type: Array,
        required: true,
        // Example: [{ id: 'monday', label: 'Senin' }]
    },
    modelValue: {
        type: String,
        required: true
    },
    currentDay: {
        type: String,
        default: ''
    }
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="flex overflow-x-auto gap-1.5 px-1 pb-1 sm:pb-0 pe-6 sm:pe-0 sm:grid sm:grid-cols-5 touch-pan-x snap-x scroll-smooth [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
        <button
            v-for="day in days"
            :key="day.id"
            type="button"
            @click="$emit('update:modelValue', day.id)"
            :class="[
                'snap-start shrink-0 sm:shrink min-w-[76px] sm:min-w-0 rounded-xl border px-2.5 py-2 text-xs font-bold transition-all text-center cursor-pointer whitespace-nowrap flex flex-col items-center justify-center gap-0.5',
                modelValue === day.id
                    ? 'bg-red-600 text-white border-red-600 shadow-xs ring-1 ring-red-600'
                    : 'bg-white text-gray-700 border-gray-200 shadow-2xs hover:bg-gray-50 hover:border-gray-300'
            ]"
        >
            <span>{{ day.label }}</span>
            <span 
                v-if="day.id === currentDay" 
                :class="[
                    'text-[9px] font-black px-1.5 py-0.2 rounded-full leading-tight',
                    modelValue === day.id 
                        ? 'bg-white/20 text-white' 
                        : 'bg-red-100 text-red-600'
                ]"
            >
                Hari Ini
            </span>
        </button>
    </div>
</template>
