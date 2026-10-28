import L from 'leaflet';

// leaflet.markercluster (UMD) memasang dirinya ke variabel global `L`,
// jadi `window.L` harus ada sebelum plugin itu dievaluasi.
window.L = L;

export default L;
