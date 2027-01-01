/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    DEFAULT: '#0f766e',
                    dark: '#115e59',
                    deep: '#0b3b38',
                    soft: '#ccfbf1',
                },
            },
            fontFamily: {
                sans: ['system-ui', '-apple-system', '"Segoe UI"', 'Roboto',
                    'sans-serif'],
            },
        },
    },
    plugins: [],
};
