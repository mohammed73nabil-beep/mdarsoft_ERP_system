/**
 * formatCurrency — تنسيق المبالغ بالريال السعودي بالأرقام اللاتينية (ADR-18 / ADR-45)
 * @param {number|string} val
 * @returns {string}
 */
export function formatCurrency(val) {
    return Number(val || 0).toLocaleString('ar-SA-u-nu-latn', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }) + ' ر.س';
}
