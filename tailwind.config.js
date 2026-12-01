import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Enhanced, bold, rich palette tones (less pale, high contrast):
                palladian: '#F7F4EC',
                oatmeal: '#B8AE9C',
                'blue-fantastic': '#223142',
                'burning-flame': '#F59E0B',
                'truffle-trouble': '#B34728',
                'abyssal-blue': '#141E28',
                abyssal: '#141E28',
                flame: '#F59E0B',
                truffle: '#B34728',

                // Full cohesive brand scale:
                brand: {
                    palladian: '#F7F4EC',
                    oatmeal: '#B8AE9C',
                    bluefantastic: '#223142',
                    burningflame: '#F59E0B',
                    truffletrouble: '#B34728',
                    abyssal: '#141E28',
                    50: '#FDFBF7',
                    100: '#F7F4EC',
                    200: '#EBE5D8',
                    300: '#D5CCBC',
                    400: '#F59E0B',
                    500: '#D95A2B',
                    600: '#B34728',
                    700: '#96371B',
                    800: '#223142',
                    900: '#141E28',
                    950: '#0D151D',
                },

                // Aliased to the palette to harmonize any remaining template classes:
                violet: {
                    50: '#FDF9F5',
                    100: '#F7F4EC',
                    200: '#F2DEC9',
                    300: '#E4BE9E',
                    400: '#F59E0B',
                    500: '#D95A2B',
                    600: '#B34728',
                    700: '#96371B',
                    800: '#223142',
                    900: '#141E28',
                    950: '#0D151D',
                },
                purple: {
                    50: '#FDF9F5',
                    100: '#F7F4EC',
                    200: '#FEE7D0',
                    300: '#FDBA74',
                    400: '#F59E0B',
                    500: '#D95A2B',
                    600: '#B34728',
                    700: '#96371B',
                    800: '#223142',
                    900: '#141E28',
                    950: '#0D151D',
                },
                indigo: {
                    50: '#F8FAFC',
                    100: '#EEF2F6',
                    200: '#DCE3EC',
                    300: '#B0C1D4',
                    400: '#4D6E91',
                    500: '#344F6D',
                    600: '#223142',
                    700: '#1A2634',
                    800: '#141E28',
                    900: '#0F1720',
                    950: '#0A0F15',
                },
            },
            boxShadow: {
                soft: '0 4px 24px -4px rgba(20, 30, 40, 0.10), 0 8px 32px -8px rgba(179, 71, 40, 0.08)',
            },
        },
    },

    plugins: [forms],
};
