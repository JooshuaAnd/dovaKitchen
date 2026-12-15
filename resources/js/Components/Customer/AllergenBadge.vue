<script setup>
// Komponen Tombol Badge Alergen (dipakai di halaman pilihan pantangan/alergi):
// Menerima object 'allergen' & status 'active', lalu memancarkan event 'toggle' ke parent saat diklik.
defineProps({
    allergen: {
        type: Object,
        required: true
    },
    active: {
        type: Boolean,
        default: false
    }
});

defineEmits(['toggle']);
</script>

<template>
    <button
        type="button"
        @click="$emit('toggle', allergen)"
        :class="[
            'px-4 py-2 rounded-full text-sm font-medium transition-colors border outline-none focus:ring-2 focus:ring-offset-2',
            active 
                ? 'bg-red-50 text-red-700 border-red-200 focus:ring-red-500 hover:bg-red-100' 
                : 'bg-white text-gray-700 border-gray-300 focus:ring-gray-300 hover:bg-gray-50'
        ]"
    >
        {{ allergen.name }}
    </button>
</template>
