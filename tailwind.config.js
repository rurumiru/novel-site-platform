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
                // accent теперь синий, как в дизайне Eriiba
                accent: { DEFAULT: '#2f6df0', light: '#5b8def', dark: '#2459d6' },
                eriiba: { DEFAULT: '#2f6df0', light: '#5b8def', dark: '#2459d6' }
            }
        }
    },
    plugins: [typography, forms],
}
