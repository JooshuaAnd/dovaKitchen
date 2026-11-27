<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChefHat } from 'lucide-vue-next';

const form = useForm({
    phone: '',
});

const submit = () => {
    form.post(route('customer-access.identify'));
};
</script>

<template>
    <Head title="Mulai Memesan" />

    <div class="min-h-screen bg-gray-50 flex flex-col justify-center px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <div class="mx-auto w-full max-w-md text-center">
            <Link :href="route('home')" class="inline-flex text-red-600 p-2 rounded-2xl">
                <ChefHat class="w-12 h-12" />
            </Link>
            <h1 class="mx-auto mt-5 max-w-xs text-3xl leading-tight font-black text-gray-900 sm:max-w-md">Mulai Pesan di Dova Kitchen</h1>
            <p class="mx-auto mt-3 max-w-sm break-words text-sm leading-6 text-gray-600">Masukkan nomor WhatsApp untuk melanjutkan pemesanan.</p>
        </div>

        <div class="mx-auto mt-6 w-full max-w-md sm:mt-8">
            <form class="space-y-5 rounded-2xl border border-gray-100 bg-white px-4 py-7 shadow-xl shadow-gray-100 sm:px-10 sm:py-8" @submit.prevent="submit">
                <div>
                    <label for="phone" class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">
                        Nomor WhatsApp <span class="text-red-500">*</span>
                    </label>
                    <input id="phone" v-model="form.phone" type="tel" autocomplete="tel" required placeholder="08xxxxxxxxxx" class="block w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-base font-medium text-gray-900 shadow-xs outline-none transition-colors focus:border-red-500 focus:ring-1 focus:ring-red-500">
                    <p class="mt-1.5 text-xs text-gray-500">Contoh: 081234567890</p>
                    <p v-if="form.errors.phone" class="mt-1 text-xs font-semibold text-red-600">{{ form.errors.phone }}</p>
                </div>

                <button type="submit" :disabled="form.processing" class="flex w-full justify-center rounded-xl bg-red-600 px-4 py-3.5 text-sm font-black text-white transition-colors hover:bg-red-700 disabled:opacity-50">
                    {{ form.processing ? 'Memeriksa...' : 'Lanjutkan' }}
                </button>
            </form>
        </div>
    </div>
</template>
