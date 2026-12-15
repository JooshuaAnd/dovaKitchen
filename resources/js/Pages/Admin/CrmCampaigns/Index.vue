<script setup>
import { ref } from 'vue';
import { Head, router, useForm, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { 
    Sparkles, 
    Send, 
    Users, 
    Ticket, 
    Save, 
    Info, 
    CheckCircle2, 
    Clock, 
    Flame, 
    Award, 
    Crown, 
    Heart, 
    Utensils,
    Plus,
    Calendar,
    ChevronDown,
    ChevronUp,
    Mail,
    Phone,
    Trash2,
    X,
    ExternalLink,
    AlertCircle,
    Check
} from 'lucide-vue-next';
import Swal from 'sweetalert2';

// Props dari CrmCampaignController@index ([GET] /admin/crm-campaigns):
// - campaigns: daftar 6 segmen RFM beserta template pesan, pelanggan di segmen tsb, & voucher terpasang
// - allVoucherTemplates: semua template voucher aktif untuk modal pilih voucher
const props = defineProps({
    campaigns: {
        type: Array,
        default: () => []
    },
    totalCustomers: {
        type: Number,
        default: 0
    },
    totalWithEmail: {
        type: Number,
        default: 0
    },
    allVoucherTemplates: {
        type: Array,
        default: () => []
    }
});

// Editing forms mapped by segment id
const forms = ref({});
props.campaigns.forEach(c => {
    forms.value[c.id] = useForm({
        greeting_title: c.greeting_title || '',
        crm_message: c.crm_message || '',
        streak_label: c.streak_label || '',
        icon_name: c.icon_name || 'Sparkles',
    });
});

// Handler Simpan Pesan Segmen: kirim [PUT] ke /admin/crm-campaigns/{id} (CrmCampaignController@update)
const saveCampaign = (campaignId) => {
    forms.value[campaignId].put(`/admin/crm-campaigns/${campaignId}`, {
        preserveScroll: true,
        onSuccess: () => {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Pesan rayuan CRM berhasil disimpan',
                showConfirmButton: false,
                timer: 2000
            });
        }
    });
};

// Expandable customer list state
const openCustomers = ref({});
const toggleCustomerList = (id) => {
    openCustomers.value[id] = !openCustomers.value[id];
};

// Voucher connection modal state
const activeVoucherModalSegment = ref(null);
const openVoucherModal = (campaign) => {
    activeVoucherModalSegment.value = campaign;
};
const closeVoucherModal = () => {
    activeVoucherModalSegment.value = null;
};

// Handler Hubungkan Voucher: kirim [POST] ke /admin/crm-campaigns/{id}/attach-voucher (CrmCampaignController@attachVoucher)
const attachVoucher = (campaignId, voucherTemplateId) => {
    router.post(`/admin/crm-campaigns/${campaignId}/attach-voucher`, {
        voucher_template_id: voucherTemplateId
    }, {
        preserveScroll: true,
        onSuccess: () => {
            closeVoucherModal();
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Voucher berhasil dihubungkan ke segmen!',
                showConfirmButton: false,
                timer: 2000
            });
        }
    });
};

// Handler Lepas Voucher: kirim [POST] ke /admin/crm-campaigns/{voucher.id}/detach-voucher (CrmCampaignController@detachVoucher)
const detachVoucher = (voucher) => {
    Swal.fire({
        title: 'Lepas Voucher ini?',
        text: `Voucher "${voucher.title}" tidak lagi terhubung ke segmen ini. Template tetap tersimpan di Gudang Voucher.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Lepas',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#d33',
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/admin/crm-campaigns/${voucher.id}/detach-voucher`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Voucher berhasil dilepas',
                        showConfirmButton: false,
                        timer: 2000
                    });
                }
            });
        }
    });
};

const broadcastingId = ref(null);
// Handler Broadcast 1 Segmen: kirim [POST] ke /admin/crm-campaigns/{id}/broadcast (CrmCampaignController@broadcast -> antrean Job)
const broadcastSegment = (campaign) => {
    Swal.fire({
        title: `Kirim Email CRM ke ${campaign.segment_name}?`,
        text: `Pesan rayuan dan benefit voucher akan dikirimkan ke ${campaign.email_count} pelanggan ber-email di antrean background worker.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Kirim Sekarang',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0D542B',
    }).then((result) => {
        if (result.isConfirmed) {
            broadcastingId.value = campaign.id;
            router.post(`/admin/crm-campaigns/${campaign.id}/broadcast`, {}, {
                preserveScroll: true,
                onFinish: () => {
                    broadcastingId.value = null;
                },
                onSuccess: () => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Antrean Email Berhasil Dibuat!',
                        text: `Email sedang diproses secara asinkron oleh 4 background queue worker.`,
                    });
                }
            });
        }
    });
};

const isBroadcastingAll = ref(false);
// Handler Broadcast Semua Segmen: kirim [POST] ke /admin/crm-campaigns/broadcast-all (CrmCampaignController@broadcastAll)
const broadcastAll = () => {
    Swal.fire({
        title: 'Kirim Email CRM ke SELURUH Pelanggan Ber-email?',
        text: `Pesan rayuan tiap segmen beserta voucher benefitnya akan dijadwalkan ke ${props.totalWithEmail} pelanggan via background worker.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Kirim Sekarang',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0D542B',
    }).then((result) => {
        if (result.isConfirmed) {
            isBroadcastingAll.value = true;
            router.post('/admin/crm-campaigns/broadcast-all', {}, {
                preserveScroll: true,
                onFinish: () => {
                    isBroadcastingAll.value = false;
                },
                onSuccess: () => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Pengiriman Berhasil!',
                        text: 'Seluruh antrean email sedang diproses di background oleh 4 worker.',
                    });
                }
            });
        }
    });
};

// Send directly to individual customer
const sendingUserId = ref(null);
// Handler Kirim Email ke 1 Pelanggan: kirim [POST] ke /admin/crm-campaigns/{id}/send-user/{userId} (CrmCampaignController@sendToUser)
const sendToCustomer = (campaign, customer) => {
    if (!customer.email) {
        Swal.fire({
            icon: 'warning',
            title: 'Email Belum Ada',
            text: `Pelanggan ${customer.name} belum memiliki email.`,
        });
        return;
    }

    Swal.fire({
        title: `Kirim Rayuan ke ${customer.name}?`,
        text: `Pesan rayuan segmen "${campaign.segment_name}" beserta voucher benefitnya akan langsung dikirimkan ke ${customer.email}.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Kirim Email',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0D542B',
    }).then((result) => {
        if (result.isConfirmed) {
            sendingUserId.value = `${campaign.id}-${customer.id}`;
            router.post(`/admin/crm-campaigns/${campaign.id}/send-user/${customer.id}`, {}, {
                preserveScroll: true,
                onFinish: () => {
                    sendingUserId.value = null;
                },
                onSuccess: () => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Email Terkirim!',
                        text: `Pesan rayuan CRM berhasil dijadwalkan dan dikirim ke ${customer.email}.`,
                    });
                }
            });
        }
    });
};

const insertTag = (campaignId, field, tag) => {
    forms.value[campaignId][field] = (forms.value[campaignId][field] || '') + ' ' + tag;
};

const formatPrice = (price) => new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0
}).format(price || 0);

const formatDate = (dateStr) => {
    if (!dateStr) return 'Belum pernah';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
    }) + ' WIB';
};

const formatSimpleDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric', month: 'short', year: 'numeric'
    });
};

const getBadgeClasses = (segment) => {
    switch (segment) {
        case 'Pelanggan Baru':
            return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        case 'Pembeli Reguler':
            return 'bg-blue-50 text-blue-800 border-blue-200';
        case 'Pelanggan Loyal':
            return 'bg-purple-50 text-purple-800 border-purple-200';
        case 'Big Spender':
            return 'bg-amber-50 text-amber-800 border-amber-200';
        case 'Tidak Aktif':
            return 'bg-rose-50 text-rose-800 border-rose-200';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
};
</script>

<template>
    <Head title="Kampanye CRM & Personalisasi" />

    <AdminLayout>
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-5 sm:px-6 sm:py-8 lg:px-8">
            
            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#0D542B] text-white shadow-xs">
                        <Sparkles class="h-6 w-6 stroke-[2.2]" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-black text-gray-900 sm:text-3xl tracking-tight">
                            Kampanye CRM & Personalisasi Segmen
                        </h1>
                        <p class="mt-1 text-xs sm:text-sm text-gray-600">
                            Kelola rayuan persuasif RFM dan hubungkan voucher langsung dari gudang. Sistem background otomatis mengirimkan email secara berkala.
                        </p>
                    </div>
                </div>

                <!-- Global Action: Broadcast All -->
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        @click="broadcastAll"
                        :disabled="isBroadcastingAll"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0D542B] hover:bg-[#0a4222] text-white font-bold text-xs sm:text-sm shadow-sm transition-all active:scale-95 disabled:opacity-50 cursor-pointer"
                    >
                        <Send class="w-4 h-4" />
                        <span>{{ isBroadcastingAll ? 'Menjadwalkan...' : 'Kirim ke Semua Segmen' }}</span>
                    </button>
                </div>
            </div>

            <!-- Background Automation & Queue Worker Status Banner -->
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 sm:p-5 text-gray-800 shadow-xs">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 font-black text-emerald-900 text-sm sm:text-base">
                            <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-600 animate-pulse"></span>
                            Background System & Otomatisasi Email Aktif (4 Worker Berjalan)
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed max-w-4xl">
                            <strong>Aturan Pengiriman Otomatis:</strong> 
                            &bull; <strong>Pelanggan Baru:</strong> Otomatis dikirimi voucher sambutan langsung setelah pendaftaran / input email.
                            &bull; <strong>Pembeli Reguler, Loyal & Big Spender:</strong> Otomatis dikirimi kampanye berkala mingguan oleh sistem background jika tidak memiliki voucher aktif.
                            &bull; <strong>Voucher Sekali Pakai:</strong> Setiap voucher berbatas periode (berlaku s/d tanggal tertentu). Jika pelanggan masih memegang voucher aktif yang belum terpakai, sistem tidak akan mengirim duplikat.
                        </p>
                    </div>

                    <div class="flex items-center gap-4 shrink-0 bg-white px-4 py-2.5 rounded-xl border border-emerald-200 text-xs shadow-2xs">
                        <div class="text-center">
                            <div class="font-black text-gray-900 text-base">{{ totalCustomers }}</div>
                            <div class="text-[11px] text-gray-500 font-medium">Total Pelanggan</div>
                        </div>
                        <div class="h-6 w-px bg-gray-200"></div>
                        <div class="text-center">
                            <div class="font-black text-emerald-700 text-base">{{ totalWithEmail }}</div>
                            <div class="text-[11px] text-gray-500 font-medium">Memiliki Email</div>
                        </div>
                        <div class="h-6 w-px bg-gray-200"></div>
                        <Link 
                            :href="route('admin.vouchers.index')" 
                            class="inline-flex items-center gap-1 font-bold text-[#0D542B] hover:underline text-xs"
                        >
                            Gudang Voucher <ExternalLink class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Dynamic Metrik Helper Guide -->
            <div class="rounded-xl border border-gray-200 bg-white p-3.5 text-xs text-gray-600 flex flex-wrap items-center gap-2 shadow-2xs">
                <span class="font-bold text-gray-900 flex items-center gap-1.5 shrink-0">
                    <Info class="w-4 h-4 text-emerald-600" />
                    Tag Metrik Dinamis (Klik untuk sisipkan):
                </span>
                <span class="font-mono bg-gray-100 text-emerald-800 px-2 py-0.5 rounded border border-gray-200 font-bold">{nama}</span>
                <span class="text-gray-500">Nama Pelanggan</span>
                <span class="text-gray-300">&bull;</span>
                <span class="font-mono bg-gray-100 text-emerald-800 px-2 py-0.5 rounded border border-gray-200 font-bold">{hari_terakhir}</span>
                <span class="text-gray-500">Hari Sejak Order Terakhir</span>
                <span class="text-gray-300">&bull;</span>
                <span class="font-mono bg-gray-100 text-emerald-800 px-2 py-0.5 rounded border border-gray-200 font-bold">{jumlah_pesan}</span>
                <span class="text-gray-500">Total Transaksi</span>
            </div>

            <!-- Segments Grid (6 Segmen RFM) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div 
                    v-for="campaign in campaigns" 
                    :key="campaign.id"
                    class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden flex flex-col justify-between"
                >
                    <!-- Segment Card Header -->
                    <div class="p-5 sm:p-6 border-b border-gray-100 bg-gray-50/70">
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div class="flex items-center gap-2.5">
                                <span 
                                    :class="[
                                        'px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider border',
                                        getBadgeClasses(campaign.segment_name)
                                    ]"
                                >
                                    {{ campaign.segment_name }}
                                </span>
                                <span class="text-xs font-bold text-gray-700 bg-white px-2.5 py-1 rounded-full border border-gray-200 shadow-2xs">
                                    {{ campaign.customer_count }} Pelanggan
                                </span>
                                <span 
                                    v-if="campaign.email_count > 0"
                                    class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200"
                                >
                                    {{ campaign.email_count }} Siap Email
                                </span>
                            </div>

                            <span class="text-[11px] text-gray-500 flex items-center gap-1 font-medium">
                                <Clock class="w-3.5 h-3.5 text-gray-400" />
                                Terakhir: {{ formatDate(campaign.last_broadcast_at) }}
                            </span>
                        </div>

                        <p class="text-xs text-gray-600 mt-2.5 leading-relaxed">
                            <strong class="text-gray-900 font-semibold">Karakteristik:</strong> {{ campaign.behavior_label }} &bull; {{ campaign.description }}
                        </p>

                        <!-- Expandable Customer List in this Segment -->
                        <div class="mt-3 pt-3 border-t border-gray-200/60">
                            <button
                                type="button"
                                @click="toggleCustomerList(campaign.id)"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-700 hover:text-emerald-700 transition-colors cursor-pointer"
                            >
                                <Users class="w-3.5 h-3.5 text-gray-500" />
                                <span>{{ openCustomers[campaign.id] ? 'Sembunyikan Daftar Pelanggan' : 'Lihat Pelanggan di Segmen Ini (' + campaign.customer_count + ' orang)' }}</span>
                                <ChevronUp v-if="openCustomers[campaign.id]" class="w-3.5 h-3.5" />
                                <ChevronDown v-else class="w-3.5 h-3.5" />
                            </button>

                            <!-- Customer List Drawer/Panel -->
                            <div v-if="openCustomers[campaign.id]" class="mt-2.5 rounded-xl border border-gray-200 bg-white overflow-hidden shadow-2xs">
                                <div v-if="campaign.customers.length === 0" class="p-4 text-center text-xs text-gray-500">
                                    Belum ada pelanggan pada segmen ini.
                                </div>
                                <div v-else class="max-h-64 overflow-y-auto divide-y divide-gray-100 text-xs">
                                    <div 
                                        v-for="cust in campaign.customers" 
                                        :key="cust.id" 
                                        class="p-3 flex items-center justify-between gap-3 hover:bg-gray-50"
                                    >
                                        <div class="min-w-0">
                                            <div class="font-bold text-gray-900 truncate">{{ cust.name }}</div>
                                            <div class="flex items-center gap-2 text-[11px] text-gray-500 mt-0.5">
                                                <span>{{ cust.phone || '-' }}</span>
                                                <span>&bull;</span>
                                                <span>{{ cust.orders_count }} Transaksi</span>
                                            </div>
                                        </div>
                                        <div class="shrink-0 flex items-center gap-2">
                                            <span 
                                                v-if="cust.email" 
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md font-medium text-[11px] bg-emerald-50 text-emerald-800 border border-emerald-200"
                                            >
                                                <Mail class="w-3 h-3 text-emerald-600" />
                                                {{ cust.email }}
                                            </span>
                                            <span 
                                                v-else 
                                                class="text-[11px] text-gray-400 italic px-2 py-1"
                                            >
                                                Belum ada email
                                            </span>

                                            <!-- Tombol Kirim Rayuan Per Pelanggan -->
                                            <button
                                                v-if="cust.email"
                                                type="button"
                                                @click="sendToCustomer(campaign, cust)"
                                                :disabled="sendingUserId === `${campaign.id}-${cust.id}`"
                                                title="Kirim pesan rayuan CRM langsung ke pelanggan ini"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0D542B] hover:bg-[#0a4222] text-white text-[11px] font-bold shadow-2xs transition-all active:scale-95 disabled:opacity-50 cursor-pointer"
                                            >
                                                <Send class="w-3 h-3" />
                                                <span>{{ sendingUserId === `${campaign.id}-${cust.id}` ? 'Mengirim...' : 'Kirim' }}</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Body: Voucher Benefits & Rayuan CRM Editor -->
                    <div class="p-5 sm:p-6 space-y-5 flex-1">
                        
                        <!-- Voucher Terhubung dari Gudang Voucher -->
                        <div class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-xs font-bold text-gray-800 flex items-center gap-1.5">
                                    <Ticket class="w-4 h-4 text-emerald-700" />
                                    Voucher Benefit Segmen (Dari Gudang Voucher)
                                </label>
                                <button
                                    type="button"
                                    @click="openVoucherModal(campaign)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-gray-300 hover:bg-gray-50 hover:border-emerald-600 text-[11px] font-bold text-gray-700 hover:text-emerald-800 shadow-2xs transition-colors cursor-pointer"
                                >
                                    <Plus class="w-3.5 h-3.5 text-emerald-700" />
                                    Hubungkan Voucher
                                </button>
                            </div>

                            <!-- List of Attached Voucher Templates -->
                            <div v-if="campaign.voucher_templates.length === 0" class="rounded-lg border border-dashed border-gray-300 p-3 text-center text-xs text-gray-500 bg-white">
                                Belum ada voucher yang terhubung ke segmen ini.
                                <div class="mt-1">
                                    <button 
                                        type="button" 
                                        @click="openVoucherModal(campaign)" 
                                        class="text-emerald-700 font-bold hover:underline"
                                    >
                                        Pilih dari Gudang Voucher
                                    </button>
                                </div>
                            </div>

                            <div v-else class="space-y-2">
                                <div 
                                    v-for="v in campaign.voucher_templates" 
                                    :key="v.id"
                                    class="flex items-center justify-between p-3 rounded-xl bg-white border border-gray-200 shadow-2xs gap-3"
                                >
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-900 text-xs sm:text-sm truncate">
                                            {{ v.title }}
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-gray-600">
                                            <span class="font-bold text-emerald-700">
                                                {{ v.discount_type === 'percentage' ? 'Diskon ' + Number(v.discount_value) + '%' : 'Potongan ' + formatPrice(v.discount_value) }}
                                            </span>
                                            <span>&bull;</span>
                                            <span>Min. {{ formatPrice(v.min_purchase) }}</span>
                                            <span>&bull;</span>
                                            <span class="text-gray-500">Berlaku s/d {{ formatSimpleDate(v.valid_until) }}</span>
                                        </div>
                                    </div>

                                    <button 
                                        type="button" 
                                        @click="detachVoucher(v)" 
                                        title="Lepas voucher dari segmen ini"
                                        class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer shrink-0"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Form Copywriting Rayuan CRM -->
                        <form @submit.prevent="saveCampaign(campaign.id)" class="space-y-4">
                            <!-- Judul Sapaan Rayuan -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-bold text-gray-800">
                                        Judul Sapaan Rayuan (Di Web & Subjek Email)
                                    </label>
                                    <div class="flex gap-1 text-[10px]">
                                        <button 
                                            type="button" 
                                            @click="insertTag(campaign.id, 'greeting_title', '{nama}')"
                                            class="text-emerald-700 hover:underline font-bold"
                                        >
                                            +{nama}
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="insertTag(campaign.id, 'greeting_title', '{hari_terakhir}')"
                                            class="text-emerald-700 hover:underline font-bold"
                                        >
                                            +{hari}
                                        </button>
                                    </div>
                                </div>
                                <input
                                    v-model="forms[campaign.id].greeting_title"
                                    type="text"
                                    required
                                    placeholder="Contoh: Eh {nama}, Terakhir Beli {hari_terakhir} Hari Lalu Nih!"
                                    class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 placeholder-gray-400 focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                                />
                            </div>

                            <!-- Pesan Rayuan CRM (Deskripsi) -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-bold text-gray-800">
                                        Pesan Rayuan Persuasif (Copywriting CRM)
                                    </label>
                                    <div class="flex gap-1 text-[10px]">
                                        <button 
                                            type="button" 
                                            @click="insertTag(campaign.id, 'crm_message', '{nama}')"
                                            class="text-emerald-700 hover:underline font-bold"
                                        >
                                            +{nama}
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="insertTag(campaign.id, 'crm_message', '{jumlah_pesan}')"
                                            class="text-emerald-700 hover:underline font-bold"
                                        >
                                            +{transaksi}
                                        </button>
                                    </div>
                                </div>
                                <textarea
                                    v-model="forms[campaign.id].crm_message"
                                    rows="3"
                                    required
                                    placeholder="Tuliskan kata-kata rayuan dan apresiasi yang manis & ramah..."
                                    class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 placeholder-gray-400 focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none leading-relaxed"
                                ></textarea>
                            </div>

                            <!-- Label Streak Web -->
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">
                                    Label Streak di Header Web Pelanggan
                                </label>
                                <input
                                    v-model="forms[campaign.id].streak_label"
                                    type="text"
                                    placeholder="Contoh: 🔥 {jumlah_pesan}x Pesanan Aktif"
                                    class="w-full bg-white border border-gray-300 rounded-xl px-3.5 py-2 text-xs sm:text-sm text-gray-900 placeholder-gray-400 focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                                />
                            </div>

                            <!-- Actions Footer: Save & Send Broadcast -->
                            <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-3">
                                <button
                                    type="submit"
                                    :disabled="forms[campaign.id].processing"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gray-900 hover:bg-gray-800 text-white font-bold text-xs shadow-2xs transition-all active:scale-95 disabled:opacity-50 cursor-pointer"
                                >
                                    <Save class="w-3.5 h-3.5" />
                                    <span>{{ forms[campaign.id].processing ? 'Menyimpan...' : 'Simpan Rayuan' }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="broadcastSegment(campaign)"
                                    :disabled="broadcastingId === campaign.id || campaign.email_count === 0"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 font-bold text-xs transition-all active:scale-95 disabled:opacity-50 cursor-pointer"
                                >
                                    <Send class="w-3.5 h-3.5" />
                                    <span>{{ broadcastingId === campaign.id ? 'Mengirim...' : 'Kirim ke Segmen (' + campaign.email_count + ' email)' }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal: Pilih Voucher dari Gudang Voucher -->
            <div 
                v-if="activeVoucherModalSegment"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-xs"
            >
                <div class="relative w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl border border-gray-200 space-y-5 animate-in fade-in zoom-in-95 duration-150">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <div class="flex items-center gap-2">
                            <Ticket class="w-5 h-5 text-emerald-700" />
                            <div>
                                <h3 class="font-bold text-base text-gray-900">
                                    Hubungkan Voucher ke Segmen: {{ activeVoucherModalSegment.segment_name }}
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Pilih template voucher dari Gudang Voucher tanpa perlu meninggalkan halaman ini.
                                </p>
                            </div>
                        </div>
                        <button 
                            type="button" 
                            @click="closeVoucherModal" 
                            class="p-1 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors"
                        >
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- List of Templates in Gudang Voucher -->
                    <div class="max-h-80 overflow-y-auto space-y-2.5 pr-1">
                        <div 
                            v-if="allVoucherTemplates.length === 0" 
                            class="p-6 text-center text-xs text-gray-500"
                        >
                            Belum ada template voucher aktif di Gudang Voucher.
                            <div class="mt-2">
                                <Link :href="route('admin.vouchers.index')" class="text-emerald-700 font-bold underline">
                                    Buat template baru di Manajemen Voucher &rarr;
                                </Link>
                            </div>
                        </div>

                        <div 
                            v-for="tpl in allVoucherTemplates" 
                            :key="tpl.id"
                            class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200 hover:border-emerald-300 bg-white hover:bg-emerald-50/20 transition-all gap-3"
                        >
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-gray-900 truncate">
                                    {{ tpl.title }}
                                </div>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-gray-600">
                                    <span class="font-bold text-emerald-700">
                                        {{ tpl.discount_type === 'percentage' ? 'Diskon ' + Number(tpl.discount_value) + '%' : 'Potongan ' + formatPrice(tpl.discount_value) }}
                                    </span>
                                    <span>&bull;</span>
                                    <span>Min. {{ formatPrice(tpl.min_purchase) }}</span>
                                    <span>&bull;</span>
                                    <span class="text-gray-500">Berlaku s/d {{ formatSimpleDate(tpl.valid_until) }}</span>
                                    <span>&bull;</span>
                                    <span class="text-gray-400">Segmen Saat Ini: {{ tpl.rfm_segment || 'Umum' }}</span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="attachVoucher(activeVoucherModalSegment.id, tpl.id)"
                                :class="[
                                    'px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all shrink-0 cursor-pointer',
                                    tpl.rfm_segment === activeVoucherModalSegment.segment_name
                                        ? 'bg-emerald-100 text-emerald-800 border border-emerald-300'
                                        : 'bg-[#0D542B] hover:bg-[#0a4222] text-white shadow-2xs'
                                ]"
                            >
                                <span v-if="tpl.rfm_segment === activeVoucherModalSegment.segment_name" class="flex items-center gap-1">
                                    <Check class="w-3.5 h-3.5" /> Sudah Terhubung
                                </span>
                                <span v-else>
                                    Pilih & Hubungkan
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                        <Link :href="route('admin.vouchers.index')" class="text-emerald-700 font-bold hover:underline flex items-center gap-1">
                            Kelola / Buat Template Baru di Gudang Voucher &rarr;
                        </Link>
                        <button
                            type="button"
                            @click="closeVoucherModal"
                            class="px-4 py-2 rounded-xl border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </AdminLayout>
</template>
