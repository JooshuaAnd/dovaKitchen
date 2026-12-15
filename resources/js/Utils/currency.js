/**
 * Normalisasi nilai harga awal dari backend/DB (misal "35000.00" atau 35000) menjadi string digit bulat.
 */
export function normalizeInitialPrice(value) {
    if (value === null || value === undefined || value === '') return '';
    const num = Number(value);
    return Number.isFinite(num) ? String(Math.trunc(num)) : '';
}

/**
 * Ambil hanya digit angka dari input rupiah (contoh: "35.000" -> "35000").
 */
export function parseRupiahDigits(value) {
    return String(value ?? '').replace(/\D/g, '');
}

/**
 * Format digit angka menjadi string ribuan bertitik (contoh: "35000" -> "35.000").
 */
export function formatRupiahDigits(value) {
    const digits = parseRupiahDigits(value);
    return digits ? Number(digits).toLocaleString('id-ID') : '';
}
