import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
        './vendor/livewire/livewire/dist/livewire.js',
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#fef7ee',
                    100: '#fdecd3',
                    200: '#fad6a5',
                    300: '#f6b96d',
                    400: '#f19233',
                    500: '#ed750c',
                    600: '#de5c07',
                    700: '#b84409',
                    800: '#92370f',
                    900: '#762f10',
                    950: '#401505',
                },
            },
            fontFamily: {
                sans: ['Figtree', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
        },
    },
    plugins: [forms, typography],
};
