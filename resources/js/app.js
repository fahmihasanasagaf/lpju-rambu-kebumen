import axios from 'axios';
import L from './leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import Alpine from 'alpinejs';
import { buildXlsx } from './xlsx';

window.axios = axios;
window.buildXlsx = buildXlsx;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.headers.common['Accept'] = 'application/json';

// Halaman panel memakai sesi login (cookie). Token API tidak lagi disimpan di browser:
// sisa token dari versi lama dibersihkan agar tidak bisa dicuri lewat skrip.
try {
    window.localStorage.removeItem('lpju_auth_token');
    window.localStorage.removeItem('lpju_auth_user');
} catch { /* storage can be unavailable in private browsing */ }

axios.interceptors.response.use(
    (response) => response,
    (error) => {
        // Sesi habis saat halaman panel masih terbuka: minta login ulang.
        if (error.response?.status === 401 && window.authUser && window.location.pathname !== '/login') {
            window.location.href = '/login';
        }
        return Promise.reject(error);
    },
);

// Pengguna yang sedang masuk dikirim server lewat layout (window.authUser); null di halaman publik.
Alpine.store('auth', {
    user: window.authUser ?? null,
    get role() { return this.user?.role ?? null; },
    async logout() {
        try {
            await axios.post('/logout');
        } catch { /* tetap kembali ke halaman login */ }
        window.location.href = '/login';
    },
});

window.Alpine = Alpine;
window.Leaflet = L;
Alpine.start();
