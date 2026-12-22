CookieShift admin fonts (self-hosted)

- Mulish — SIL Open Font License 1.1 (see mulish/OFL.txt)
- Instrument Sans — SIL Open Font License 1.1 (see instrument-sans/OFL.txt)
- Spline Sans Mono — SIL Open Font License 1.1 (see spline-sans-mono/OFL.txt)

WOFF2 latin and latin-ext subsets are used by assets/admin-dashboard.css via
@font-face (with unicode-range). CSS font stacks fall back to system UI fonts.
Do not load these fonts from Google Fonts or any CDN.
