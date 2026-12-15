import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

// Peta daftar nama route -> URL path agar komponen Vue bisa memanggil route('nama.route')
// mirip seperti helper route() di Laravel (pengganti Ziggy versi sederhana).
const routes = {
    'home': '/',
    'login': '/login',
    'login.post': '/login',
    'register': '/register',
    'logout': '/logout',
    'customer-access.start': '/order/start',
    'customer-access.identify': '/order/access',
    'customer-access.register.form': '/order/access/register',
    'customer-access.register': '/order/access/register',
    'dietary-setup': '/dietary-setup',
    'dietary-profile.update': '/dietary-profile',
    'catalog': '/catalog',
    'birthday-reward.claim': '/birthday-reward/claim',
    'checkout.store': '/checkout',
    'history.index': '/history',
    'orders.voucher.apply': '/orders',
    'profile.edit': '/profile',
    'profile.update': '/profile',
    
    // Admin Routes
    'admin.dashboard': '/admin',
    'admin.menus.index': '/admin/menus',
    'admin.menus.create': '/admin/menus/create',
    'admin.menus.store': '/admin/menus',
    'admin.weekly-management.index': '/admin/weekly-management',
    'admin.weekly-management.update': '/admin/weekly-management',
    'admin.users.index': '/admin/users',
    'admin.users.export': '/admin/users/export',
    'admin.users.destroy': '/admin/users',
    'admin.vouchers.index': '/admin/vouchers',
    'admin.vouchers.store': '/admin/vouchers',
    'admin.orders.index': '/admin/orders',
    'admin.kitchen-report.index': '/admin/kitchen-report',
    'admin.allergens.index': '/admin/allergens',
    'admin.allergens.store': '/admin/allergens',
    'admin.crm-campaigns.index': '/admin/crm-campaigns',
    'admin.crm-campaigns.broadcast-all': '/admin/crm-campaigns/broadcast-all',
};

// Fungsi global window.route(name, params):
// 1. Jika dipanggil tanpa argumen -> mengembalikan nama route aktif saat ini (route().current)
// 2. Jika ada parameter dinamis (misal ID order/menu/user) -> sisipkan ke path URL
// 3. Jika params berupa object -> ubah menjadi query string (?key=val)
window.route = (name, params) => {
    if (!name) {
        const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';
        const found = Object.keys(routes).find(key => routes[key] === currentPath);
        return {
            current: found || ''
        };
    }
    
    if (name === 'orders.show') return `/orders/${params}`;
    if (name === 'orders.voucher.apply') return `/orders/${params}/voucher`;
    if (name === 'payment-proof.store') return `/orders/${params}/payment-proof`;
    if (name === 'admin.menus.edit') return `/admin/menus/${params}/edit`;
    if (name === 'admin.menus.update') return `/admin/menus/${params}`;
    if (name === 'admin.menus.destroy') return `/admin/menus/${params}`;
    if (name === 'admin.users.update') return `/admin/users/${params}`;
    if (name === 'admin.users.destroy') return `/admin/users/${params}`;
    if (name === 'admin.vouchers.destroy') return `/admin/vouchers/${params}`;
    if (name === 'admin.voucher-templates.destroy') return `/admin/voucher-templates/${params}`;
    if (name === 'admin.users.vouchers.store') return `/admin/users/${params}/vouchers`;
    if (name === 'admin.users.vouchers.assign') return `/admin/users/${params[0]}/vouchers/${params[1]}`;
    if (name === 'admin.orders.verify') return `/admin/orders/${params}/verify`;
    if (name === 'admin.crm-campaigns.update') return `/admin/crm-campaigns/${params}`;
    if (name === 'admin.crm-campaigns.broadcast') return `/admin/crm-campaigns/${params}/broadcast`;
    if (name === 'admin.crm-campaigns.broadcast-all') return '/admin/crm-campaigns/broadcast-all';
    if (name === 'admin.crm-campaigns.attach-voucher') return `/admin/crm-campaigns/${params}/attach-voucher`;
    if (name === 'admin.crm-campaigns.detach-voucher') return `/admin/crm-campaigns/${params}/detach-voucher`;
    if (name === 'admin.crm-campaigns.send-user') {
        const id = Array.isArray(params) ? params[0] : (params?.id || params);
        const user = Array.isArray(params) ? params[1] : (params?.user || params);
        return `/admin/crm-campaigns/${id}/send-user/${user}`;
    }
    
    let path = routes[name] || (typeof name === 'string' && name.startsWith('/') ? name : '/');
    
    if (params && typeof params === 'object') {
        const qs = new URLSearchParams(params).toString();
        if (qs) {
            path += `?${qs}`;
        }
    }
    
    return path;
};

// Pintu Masuk Aplikasi Inertia + Vue 3 (dibaca oleh resources/views/app.blade.php):
// - resolve(): memetakan string dari Controller (misal 'Admin/Menus/Index') ke file './Pages/Admin/Menus/Index.vue'
// - setup(): me-mount aplikasi Vue ke elemen #app sekaligus mendaftarkan plugin Inertia & helper route()
createInertiaApp({
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mixin({ methods: { route: window.route } })
            .mount(el);
    },
});
