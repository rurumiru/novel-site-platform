import typography from '@tailwindcss/typography'
import forms from '@tailwindcss/forms'

export default {
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                sans: ['Manrope', 'Inter', 'sans-serif'],
                serif: ['"Source Serif Pro"', 'Merriweather', 'serif'],
                display: ['Fraunces', 'serif'],
                mono: ['"JetBrains Mono"', 'monospace'],
            },
            colors: {
                slate: { 850: '#1e2028', 900: '#16181d', 950: '#0e0f13' },
                accent: { DEFAULT: '#1b1b1b', light: '#444', dark: '#111' },
                eriiba: { DEFAULT: '#1b1b1b', light: '#444', dark: '#111' }
            }
        }
    },
    plugins: [typography, forms],
}
