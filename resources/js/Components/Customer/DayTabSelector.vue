<script setup>
defineProps({
    days: {
        type: Array,
        required: true,
        // Example: [{ id: 'monday', label: 'Senin', disabled: false }]
    },
    modelValue: {
        type: String,
        required: true
    }
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="flex overflow-x-auto gap-1.5 px-1 pb-1 sm:pb-0 pe-6 sm:pe-0 sm:grid sm:grid-cols-7 touch-pan-x snap-x scroll-smooth [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
        <button
            v-for="day in days"
            :key="day.id"
            @click="!day.disabled && $emit('update:modelValue', day.id)"
            :disabled="day.disabled"
            :class="[
                'snap-start shrink-0 sm:shrink min-w-[70px] sm:min-w-0 rounded-xl border px-2.5 py-2 text-xs font-bold transition-all text-center cursor-pointer whitespace-nowrap',
                modelValue === day.id && !day.disabled
                    ? 'bg-red-600 text-white border-red-600 shadow-xs ring-1 ring-red-600'
                    : 'bg-white text-gray-700 border-gray-200 shadow-2xs',
                !day.disabled && modelValue !== day.id ? 'hover:bg-gray-50 hover:border-gray-300' : '',
                day.disabled ? 'cursor-not-allowed bg-gray-100 text-gray-400 opacity-60' : ''
            ]"
        >
            {{ day.label }}
        </button>
    </div>
</template>
