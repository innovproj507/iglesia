/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './themes/iglesia-base/templates/**/*.php',
        './themes/iglesia-base/src/**/*.js',
        './plugins/**/views/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                // Azul del logo (#2A3381)
                brand: {
                    50: '#eef0fa',
                    100: '#dfe2f4',
                    200: '#c2c7ea',
                    300: '#98a1d8',
                    400: '#6670c0',
                    500: '#2a3381',
                    600: '#242c70',
                    700: '#1f265f',
                    800: '#1a1f4e',
                    900: '#141838',
                    950: '#0b0e22',
                },
                // Acento dorado cálido, complementario del azul (botones y detalles)
                earth: {
                    50: '#fbf7ec',
                    100: '#f5ecd0',
                    200: '#ead69e',
                    300: '#e2bf68',
                    400: '#d4a945',
                    500: '#c2902a',
                    600: '#a57521',
                    700: '#845b1d',
                    800: '#6b491d',
                    900: '#3d2a12',
                },
                // Crema cálido para fondos de secciones alternas
                cream: {
                    50: '#fdfaf4',
                    100: '#f8f1e4',
                    200: '#efe2c8',
                },
                // Terracota: acento secundario para variar tarjetas y bloques
                coral: {
                    50: '#fdf1ec',
                    100: '#fbe0d5',
                    400: '#e0795a',
                    500: '#cf5f3e',
                    600: '#b34a2d',
                    700: '#8f3b25',
                },
            },
            fontFamily: {
                sans: ['Raleway', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                serif: ['"Playfair Display"', 'Georgia', 'serif'],
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(24px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'slow-zoom': {
                    '0%': { transform: 'scale(1.08)' },
                    '100%': { transform: 'scale(1)' },
                },
            },
            animation: {
                'fade-up': 'fade-up .8s ease-out both',
                'slow-zoom': 'slow-zoom 12s ease-out both',
            },
        },
    },
    plugins: [require('@tailwindcss/forms'), require('@tailwindcss/typography')],
};
