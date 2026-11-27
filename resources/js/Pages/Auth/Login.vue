<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ChefHat, AlertCircle } from 'lucide-vue-next';

const page = usePage();

const form = useForm({
    email: '',
    password: '',
});

const submit = () => {
    form.post(route('login.post'), {
        onFinish: () => form.reset('password'),
    });
};

const errorMessage = computed(() => {
    // 1. From form errors (Inertia useForm)
    if (form.errors.email) return Array.isArray(form.errors.email) ? form.errors.email[0] : form.errors.email;
    if (form.errors.password) return Array.isArray(form.errors.password) ? form.errors.password[0] : form.errors.password;
    
    // 2. From page props errors (session errors)
    const pageErrors = page.props?.errors;
    if (pageErrors?.email) return Array.isArray(pageErrors.email) ? pageErrors.email[0] : pageErrors.email;
    if (pageErrors?.password) return Array.isArray(pageErrors.password) ? pageErrors.password[0] : pageErrors.password;

    // 3. From flash error
    if (page.props?.flash?.error) return page.props.flash.error;

    return null;
});
</script>

<template>
    <Head title="Masuk Admin" />
    <div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <div class="flex justify-center">
                <Link :href="route('home')" title="Kembali ke Beranda" class="inline-flex text-red-600 hover:text-red-700 hover:scale-105 transition-all p-2 rounded-2xl hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500">
                    <ChefHat class="w-12 h-12" />
                </Link>
            </div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">Masuk Admin</h2>
            <p class="mt-2 text-center text-xs text-gray-500">
                Khusus administrator pengelola Dova Kitchen
            </p>
        </div>

        <div class="mt-6 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white py-8 px-4 shadow sm:rounded-2xl sm:px-10 border border-gray-100">
                <!-- Alert Notifikasi Kesalahan Login -->
                <div 
                    v-if="errorMessage" 
                    class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 flex items-start gap-3 text-red-800"
                >
                    <AlertCircle class="w-5 h-5 text-red-600 shrink-0 mt-0.5" />
                    <div class="text-xs sm:text-sm font-semibold leading-relaxed">
                        {{ errorMessage }}
                    </div>
                </div>

                <form class="space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Alamat Email</label>
                        <div class="mt-1">
                            <input 
                                id="email" 
                                v-model="form.email" 
                                type="email" 
                                autocomplete="email" 
                                required 
                                :class="[
                                    errorMessage ? 'border-red-400 focus:ring-red-500 focus:border-red-500 bg-red-50/20' : 'border-gray-300 focus:ring-red-500 focus:border-red-500',
                                    'appearance-none block w-full px-3.5 py-2.5 border rounded-xl shadow-sm placeholder-gray-400 focus:outline-none text-sm transition-colors'
                                ]"
                                placeholder="admin@dovakitchen.com"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">Kata Sandi</label>
                        <div class="mt-1">
                            <input 
                                id="password" 
                                v-model="form.password" 
                                type="password" 
                                autocomplete="current-password" 
                                required 
                                :class="[
                                    errorMessage ? 'border-red-400 focus:ring-red-500 focus:border-red-500 bg-red-50/20' : 'border-gray-300 focus:ring-red-500 focus:border-red-500',
                                    'appearance-none block w-full px-3.5 py-2.5 border rounded-xl shadow-sm placeholder-gray-400 focus:outline-none text-sm transition-colors'
                                ]"
                                placeholder="••••••••"
                            >
                        </div>
                    </div>

                    <div class="pt-2">
                        <button 
                            type="submit" 
                            :disabled="form.processing" 
                            class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 disabled:opacity-50 transition-colors"
                        >
                            {{ form.processing ? 'Memproses...' : 'Masuk ke Dashboard' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
