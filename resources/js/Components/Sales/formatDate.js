/**
 * formatDate — تنسيق التواريخ بالصيغة الموحدة YYYY-MM-DD
 * @param {string|Date} val
 * @returns {string}
 */
export function formatDate(val) {
    if (!val) return '-';
    // Handle ISO string or date string (e.g., 2026-11-03T00:00:00.000000Z -> 2026-11-03)
    return String(val).split('T')[0];
}

