import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                wap: {
                    'green-dark':  '#1B5E20',
                    'green':       '#2E7D32',
                    'green-mid':   '#43A047',
                    'green-light': '#E8F5E9',
                    'silver':      '#ECEFF1',
                    'silver-border': '#B0BEC5',
                    'silver-dark': '#607D8B',
                    'white':       '#FFFFFF',
                    'text':        '#1B2E1C',
                    'text-muted':  '#546E57',
                },
            },
        },
    },

    plugins: [forms],
};
