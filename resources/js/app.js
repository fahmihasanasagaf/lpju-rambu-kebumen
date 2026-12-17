import axios from 'axios';
import L from './leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import Alpine from 'alpinejs';
import { buildXlsx } from './xlsx';

window.axios = axios;
window.buildXlsx = buildXlsx;

// Nama jalan dan desa dari titik di peta (OpenStreetMap lewat server aplikasi). Gagal atau tanpa internet: null.
window.cariNamaJalan = (lat, lng) => axios.get('/referensi/nama-jalan', { params: { lat, lng } }).then((response) => response.data).catch(() => null);
// Aset lain dalam 10 m dari titik (peringatan titik ganda); kecuali: aset yang sedang diubah, misalnya "lpju-12". Gagal: [].
window.cariAsetDekat = (lat, lng, kecuali = null) => axios.get('/referensi/aset-terdekat', { params: { lat, lng, kecuali: kecuali || undefined } }).then((response) => response.data || []).catch(() => []);

// Koordinat dari link Google Maps (…/@-7.67,109.65,17z, ?q=-7.67,109.65, !3d…!4d…) atau teks "-7.67, 109.65"; null bila tidak terbaca.
/** Daftar desa yang ikut dikirim bersama halaman lewat <x-referensi-desa />; null bila halaman tidak memuatnya. */
window.referensiDesa = () => {
    const data = document.getElementById('referensi-desa')?.textContent;
    return data ? Promise.resolve({ data: JSON.parse(data) }) : null;
};

window.bacaKoordinat = (teks) => {
    const text = String(teks || '');
    const match = text.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/) || text.match(/(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/);
    if (!match) return null;
    const [lat, lng] = [Number(match[1]), Number(match[2])];
    return Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? [lat, lng] : null;
};

// Dipakai form tambah/edit aset: setiap titik dipilih atau dipindah di peta, ruas jalan dan desa langsung mengikuti titik itu.
// Alamat (patokan lokasi) hanya diisi bila masih kosong. Form pemakainya menyediakan setLocation() dan locationError.
window.isiAlamatDariPeta = () => ({
    mencariJalan: false,
    asetDekat: [],
    async isiDariPeta(lat, lng) {
        this.mencariJalan = true;
        // Form edit menyediakan kunciAset ("lpju-12") agar aset itu sendiri tidak dianggap titik ganda.
        window.cariAsetDekat(lat, lng, this.kunciAset).then((list) => { this.asetDekat = list; });
        // Klik cepat berturut-turut: hanya jawaban untuk klik terakhir yang dipakai.
        const klik = this.klikTerakhir = (this.klikTerakhir || 0) + 1;
        const hasil = await window.cariNamaJalan(lat, lng);
        if (klik !== this.klikTerakhir) return;
        this.mencariJalan = false;
        // Ruas jalan selalu mengikuti titik terakhir; alamat (patokan) diisi sendiri oleh petugas. hasil null = gagal memuat, isian lama dibiarkan.
        if (hasil) this.form.ruas_jalan = hasil.nama_jalan || '';
        if (hasil?.desa_id) this.form.desa_id = String(hasil.desa_id);
    },
    /** Titik dari link Google Maps atau koordinat yang ditempel di kolom input. */
    pakaiLink(input) {
        const text = input.value.trim();
        if (!text) return;
        const titik = window.bacaKoordinat(text);
        if (!titik) {
            this.locationError = /goo\.gl|maps\.app/.test(text)
                ? 'Link pendek belum bisa dibaca. Buka link itu di browser, lalu salin alamat lengkapnya atau koordinatnya.'
                : 'Koordinat tidak ditemukan. Contoh yang bisa dibaca: -7.6786, 109.6565 atau link Google Maps lengkap.';
            return;
        }
        this.setLocation(...titik);
        this.isiDariPeta(...titik);
        input.value = '';
    },
});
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

// Tombol Back setelah keluar: browser menampilkan lagi halaman panel dari memorinya tanpa bertanya ke server.
// Bila sudah ada logout sejak halaman ini dimuat, muat ulang agar server mengarahkan ke login.
const waktuKeluar = () => {
    try { return window.localStorage.getItem('lpju_waktu_keluar'); } catch { return null; }
};
const waktuKeluarSaatDimuat = waktuKeluar();
window.addEventListener('pageshow', (event) => {
    if (event.persisted && window.authUser && waktuKeluar() !== waktuKeluarSaatDimuat) {
        document.documentElement.style.visibility = 'hidden';
        window.location.reload();
    }
});

// Pengguna yang sedang masuk dikirim server lewat layout (window.authUser); null di halaman publik.
Alpine.store('auth', {
    user: window.authUser ?? null,
    get role() { return this.user?.role ?? null; },
    async logout() {
        try {
            await axios.post('/logout');
        } catch { /* tetap kembali ke halaman login */ }
        try { window.localStorage.setItem('lpju_waktu_keluar', String(Date.now())); } catch { /* storage can be unavailable in private browsing */ }
        window.location.href = '/login';
    },
});

window.Alpine = Alpine;
window.Leaflet = L;
Alpine.start();
