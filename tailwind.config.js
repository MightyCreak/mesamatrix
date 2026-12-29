/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './templates/**/*.twig',
    './public/js/**/*.js',
  ],
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'paper': 'var(--c-paper)',
        'sheet': 'var(--c-sheet)',
        'subtle': 'var(--c-subtle)',
        'rule': 'var(--c-rule)',
        'rule-strong': 'var(--c-rule-strong)',
        'ink': 'var(--c-ink)',
        'ink-muted': 'var(--c-ink-muted)',
        'link': 'var(--c-link)',
        'done-bg': 'var(--c-done-bg)',
        'done-ink': 'var(--c-done-ink)',
      },
      fontFamily: {
        'sans': ['"IBM Plex Sans"', 'sans-serif'],
        'mono': ['"IBM Plex Mono"', 'monospace'],
      },
      fontSize: {
        'report-title': ['26px', { lineHeight: '32px', letterSpacing: '-0.4px', fontWeight: '600' }],
        'section-title': ['18px', { lineHeight: '24px', letterSpacing: '-0.2px', fontWeight: '600' }],
        'sub-title': ['14px', { lineHeight: '20px', fontWeight: '600' }],
        'prose-sm': ['13px', { lineHeight: '20px', fontWeight: '400' }],
        'ui-sm': ['13px', { lineHeight: '18px', fontWeight: '500' }],
        'ui-xs': ['12px', { lineHeight: '16px', fontWeight: '500' }],
        'code-sm': ['12px', { lineHeight: '18px', fontWeight: '400' }],
        'code-xs': ['11px', { lineHeight: '16px', fontWeight: '400' }],
      },
      borderRadius: {
        'none': '0px',
        'xs': '2px',
        'sm': '4px',
      },
    },
  },
  plugins: [],
};
