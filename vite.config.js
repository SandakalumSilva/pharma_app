import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/dashboard.css',
                'resources/js/app.js',
                'resources/js/branch.js',
                'resources/js/dashboard.js',
                'resources/js/user.js',
                'resources/js/role.js',
                'resources/js/activitylog.js',
                'resources/js/setting.js',
                'resources/js/unit.js',
                'resources/js/category.js',
                'resources/js/product.js',
                'resources/js/customer.js',
            ],
            refresh: true,
        }),
    ],
});
