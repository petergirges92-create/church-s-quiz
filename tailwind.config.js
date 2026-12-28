/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Livewire/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                serif: ['Amiri', 'Georgia', 'serif'],
                sans: ['Cairo', 'system-ui', 'sans-serif'],
            },
            colors: {
                ink: {
                    DEFAULT: '#15213A',
                    soft: '#2A3655',
                    50: '#EEF1F6',
                },
                gold: {
                    50: '#FAF4E4',
                    300: '#E3C483',
                    400: '#D2AD5F',
                    500: '#C89A4A',
                    600: '#A9803C',
                    700: '#8A6730',
                },
                parchment: {
                    DEFAULT: '#FBF6EA',
                    deep: '#F1E9D8',
                },
                burgundy: {
                    DEFAULT: '#7C2F33',
                    600: '#692628',
                },
                sage: {
                    DEFAULT: '#4F7A5B',
                },
            },
            boxShadow: {
                soft: '0 1px 2px rgba(21,33,58,0.06), 0 12px 28px -10px rgba(21,33,58,0.16)',
            },
        },
    },
    plugins: [],
};
