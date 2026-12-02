export const FONT_OPTIONS = [
    { value: '', label: 'Default (Josefin Sans)' },
    ...['Fraunces', 'Berkahi Blackletter', 'Ahganirya', 'Biqaby Goku', 'Riday Parcia', 'Scribe Tales', 'Obituary', 'Bayone', 'Alter Bridge', 'DM Serif Display', 'Cinzel', 'Chomsky', 'Killigrew', 'Killigrew Stacatto', 'UnifrakturCook', 'Italiana', 'Cormorant Garamond', 'Mrs Saint Delafield', 'Grenze Gotisch', 'Great Vibes', 'Pirata One', 'UnifrakturMaguntia', 'Manrope', 'Josefin Sans', 'Yeseva One', 'Mulish', 'Open Sans', 'Roboto', 'Poppins', 'Syne', 'Syncopate', 'Urbanist', 'Playfair Display', 'Abril Fatface', 'Carter One', 'Orelega One'].map((f) => ({ value: f, label: f })),
];
export const WEIGHTS = [{ value: '', label: 'Default' }, ...['300', '400', '500', '600', '700', '800', '900'].map((w) => ({ value: w, label: w }))];
export const ALIGN = [
    { value: '', label: 'Default' },
    { value: 'left', label: 'Left' },
    { value: 'center', label: 'Center' },
    { value: 'right', label: 'Right' },
    { value: 'justify', label: 'Justify' },
];
export const TRANSFORM = [
    { value: '', label: 'None' },
    { value: 'uppercase', label: 'UPPERCASE' },
    { value: 'capitalize', label: 'Capitalize' },
    { value: 'lowercase', label: 'lowercase' },
];
export const BG_POSITIONS = [
    { value: '', label: 'Center' },
    { value: 'top', label: 'Top' },
    { value: 'bottom', label: 'Bottom' },
    { value: 'left', label: 'Left' },
    { value: 'right', label: 'Right' },
];
