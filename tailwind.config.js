/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/**/*.blade.php', './app/**/*.php', './config/**/*.php'],
    theme: { extend: { colors: { navy: { 900: '#0b1220', 800: '#101a2e' } } } },
    plugins: [],
};
