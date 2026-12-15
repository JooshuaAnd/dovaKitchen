<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3';
import CustomerLayout from '@/Layouts/CustomerLayout.vue';

// Props dari ProfileController@edit ([GET] /profile): data akun pelanggan yang sedang login
const props = defineProps({
    user: Object,
});

// State form Inertia untuk memperbarui nama, email, & tanggal lahir
const profileForm = useForm({
    name: props.user.name,
    email: props.user.email || '',
    date_of_birth: props.user.date_of_birth ? props.user.date_of_birth.substring(0, 10) : '',
});

// Handler Submit: mengirim [PUT] ke route 'profile.update' (/profile -> ProfileController@update)
const updateProfile = () => {
    profileForm.put(route('profile.update'), {
        preserveScroll: true,
    });
};

</script>

<template>
    <Head title="Profil Saya" />

    <CustomerLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <h1 class="text-3xl font-black text-gray-900 mb-8">Profil Saya</h1>

            <div class="space-y-6">
                
                <!-- Pintasan Pengaturan Alergen: link [GET] ke halaman /dietary-setup (DietarySetup.vue) -->
                <div class="bg-blue-50 rounded-2xl p-6 border border-blue-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-blue-900">Preferensi Diet</h2>
                        <p class="text-sm text-blue-700 mt-1">Kelola alergen Anda untuk menyaring katalog.</p>
                    </div>
                    <Link :href="route('dietary-setup')" class="px-5 py-2.5 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition-colors shadow-sm">
                        Edit Alergen
                    </Link>
                </div>

                <!-- Profile Info -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
                    <h2 class="text-xl font-bold text-gray-900 mb-6">Informasi Profil</h2>
                    
                    <!-- Form Edit Profil -> [PUT] /profile (ProfileController@update) -->
                    <form @submit.prevent="updateProfile" class="space-y-6 max-w-xl">
                        <div>
                            <label for="profile-name" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                Nama Lengkap <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="profile-name"
                                v-model="profileForm.name"
                                type="text"
                                required
                                class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-red-500 focus:ring-1 focus:ring-red-500 outline-none"
                            >
                            <div v-if="profileForm.errors.name" class="text-red-500 text-xs font-semibold mt-1">{{ profileForm.errors.name }}</div>
                        </div>

                        <div>
                            <label for="profile-phone" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                No. Telepon / WhatsApp
                            </label>
                            <input
                                id="profile-phone"
                                :value="props.user.phone || '-'"
                                type="tel"
                                disabled
                                class="block w-full border border-gray-200 bg-gray-50 text-gray-600 rounded-xl shadow-xs px-4 py-3 text-sm font-medium outline-none"
                            >
                            <p class="text-xs text-gray-500 mt-1">Nomor WhatsApp digunakan sebagai identitas akses customer.</p>
                        </div>

                        <div>
                            <label for="profile-email" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                Email
                            </label>
                            <input
                                id="profile-email"
                                v-model="profileForm.email"
                                type="email"
                                placeholder="nama@email.com"
                                class="block w-full border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-red-500 focus:ring-1 focus:ring-red-500 outline-none"
                            >
                            <p class="text-xs text-gray-500 mt-1">Digunakan untuk pengiriman struk pemesanan otomatis setelah nota di-ACC.</p>
                            <div v-if="profileForm.errors.email" class="text-red-500 text-xs font-semibold mt-1">{{ profileForm.errors.email }}</div>
                        </div>

                        <div>
                            <label for="profile-date-of-birth" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5">
                                Tanggal Lahir
                            </label>
                            <input
                                id="profile-date-of-birth"
                                v-model="profileForm.date_of_birth"
                                type="date"
                                class="block w-full max-w-full box-border min-w-0 appearance-none border border-gray-300 bg-white text-gray-900 rounded-xl shadow-xs px-4 py-3 text-sm font-medium transition-colors focus:border-red-500 focus:ring-1 focus:ring-red-500 outline-none [color-scheme:light]"
                            >
                            <p class="text-xs text-gray-500 mt-1">Digunakan untuk klaim kado voucher ulang tahun 20%.</p>
                            <div v-if="profileForm.errors.date_of_birth" class="text-red-500 text-xs font-semibold mt-1">{{ profileForm.errors.date_of_birth }}</div>
                        </div>

                        <div class="flex items-center space-x-4">
                            <button type="submit" :disabled="profileForm.processing" class="bg-gray-900 text-white px-5 py-2.5 rounded-xl font-bold text-sm hover:bg-gray-800 disabled:opacity-50">
                                Simpan Perubahan
                            </button>
                            <span v-if="profileForm.recentlySuccessful" class="text-sm text-green-600 font-medium">Tersimpan.</span>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </CustomerLayout>
</template>
