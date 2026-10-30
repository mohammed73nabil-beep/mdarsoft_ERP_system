import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Safe route() fallback if Ziggy is not installed
if (typeof window !== 'undefined' && !window.route) {
    window.route = function (name, params) {
        if (!name) return '/';
        const map = {
            'products.index': '/products',
            'products.create': '/products/create',
            'products.update_price.index': '/products/update-price',
            'products.update_price.process': '/products/update-price',
            'products.update_price.export': '/products/update-price/export',
            'products.update_price.template': '/products/update-price/template',
            'products.import.index': '/products/import',
            'products.import.process': '/products/import',
            'products.import.template': '/products/import/template',
            'products.import.serials': '/products/import/serials',
            'products.import.serial_template': '/products/import/serial-template',
            'products.import_opening_stock.index': '/products/import-opening-stock',
            'products.import_opening_stock.process': '/products/import-opening-stock',
            'products.import_opening_stock.template': '/products/import-opening-stock/template',
            'dashboard': '/',
        };
        if (map[name]) return map[name];
        return '/' + name.replace(/\./g, '/');
    };
}
