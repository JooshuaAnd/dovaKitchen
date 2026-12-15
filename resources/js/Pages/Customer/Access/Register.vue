<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChefHat } from 'lucide-vue-next';

// Props dari CustomerAccessController@registerForm: nomor WhatsApp yang sebelumnya dimasukkan di Start.vue
const props = defineProps({
    phone: {
        type: String,
        required: true,
    },
});

// State form registrasi pelanggan baru
const form = useForm({
    name: '',
    date_of_birth: '',
    email: '',
});

// Handler Submit: mengirim [POST] ke route 'customer-access.register' (/order/access/register -> CustomerAccessController@register)
// Membuat user baru, kirim email welcome, login otomatis, lalu lanjut ke /dietary-setup
const submit = () => {
    form.post(route('customer-access.register'));
};
</script>

<template>
    <Head title="Data Customer" />

    <div class="min-h-screen bg-gray-50 flex flex-col justify-center px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <div class="mx-auto w-full max-w-md text-center">
            <Link :href="route('home')" class="inline-flex text-red-600 p-2 rounded-2xl">
                <ChefHat class="w-12 h-12" />
            </Link>
            <h1 class="mx-auto mt-5 max-w-xs text-3xl leading-tight font-black text-gray-900 sm:max-w-md">Kenalan Dulu</h1>
            <p class="mx-auto mt-3 max-w-sm break-words text-sm leading-6 text-gray-600">Isi nama, tanggal lahir, dan alamat email sebelum memilih menu.</p>
        </div>

        <div class="mx-auto mt-6 w-full max-w-md sm:mt-8">
            <!-- Form Pendaftaran Pelanggan Baru -> [POST] /order/access/register -->
            <form class="space-y-5 rounded-2xl border border-gray-100 bg-white px-4 py-7 shadow-xl shadow-gray-100 sm:px-10 sm:py-8 overflow-hidden" @submit.prevent="submit">
                <div>
                    <label for="registered-phone" class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">
                        Nomor WhatsApp
                    </label>
                    <input id="registered-phone" :value="props.phone" type="text" disabled class="block w-full h-[50px] box-border rounded-xl border border-gray-200 bg-gray-50 px-4 text-base font-medium text-gray-600 shadow-xs outline-none">
                </div>

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input id="name" v-model="form.name" type="text" autocomplete="name" required placeholder="Contoh: Budi Santoso" class="block w-full h-[50px] box-border rounded-xl border border-gray-300 bg-white px-4 text-base font-medium text-gray-900 shadow-xs outline-none transition-colors focus:border-red-500 focus:ring-1 focus:ring-red-500">
                    <p v-if="form.errors.name" class="mt-1 text-xs font-semibold text-red-600">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="date_of_birth" class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">
                        Tanggal Lahir <span class="text-red-500">*</span>
                    </label>
                    <input id="date_of_birth" v-model="form.date_of_birth" type="date" required class="block w-full max-w-full h-[50px] box-border min-w-0 appearance-none rounded-xl border border-gray-300 bg-white px-4 text-base font-medium text-gray-900 shadow-xs outline-none transition-colors focus:border-red-500 focus:ring-1 focus:ring-red-500 [color-scheme:light]">
                    <p v-if="form.errors.date_of_birth" class="mt-1 text-xs font-semibold text-red-600">{{ form.errors.date_of_birth }}</p>
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-bold text-gray-700 sm:text-sm">
                        Alamat Email <span class="text-red-500">*</span>
                    </label>
                    <input id="email" v-model="form.email" type="email" required placeholder="nama@email.com" class="block w-full h-[50px] box-border rounded-xl border border-gray-300 bg-white px-4 text-base font-medium text-gray-900 shadow-xs outline-none transition-colors focus:border-red-500 focus:ring-1 focus:ring-red-500">
                    <p class="mt-1.5 text-xs text-gray-500">Untuk menerima voucher promo sambutan, rekomendasi menu, dan struk pesanan.</p>
                    <p v-if="form.errors.email" class="mt-1 text-xs font-semibold text-red-600">{{ form.errors.email }}</p>
                </div>

                <button type="submit" :disabled="form.processing" class="flex w-full justify-center rounded-xl bg-red-600 px-4 py-3.5 text-sm font-black text-white transition-colors hover:bg-red-700 disabled:opacity-50">
                    {{ form.processing ? 'Menyimpan...' : 'Lanjut' }}
                </button>
            </form>
        </div>
    </div>
</template>
