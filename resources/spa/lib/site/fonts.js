// The fonts the tattoome.net pages use (tattoome-next components/wp/fonts.ts). Google fonts load from
// fonts.googleapis.com (one stylesheet; the browser only downloads the faces a page uses); the uploaded
// tattoo lettering is self-hosted in public/spa/site/fonts (see components/site/fonts.css).

const GOOGLE = [
    'Yeseva+One',
    'Josefin+Sans:ital,wght@0,300;0,400;0,600;0,700;1,300;1,400;1,600;1,700',
    'Mulish:wght@300;400;500;600;700',
    'Open+Sans:wght@300..800',
    'Roboto:wght@300;400;500;700;900',
    'Syne:wght@400..800',
    'Syncopate:wght@400;700',
    'Poppins:wght@300;400;500;600;700;900',
    'Carter+One',
    'Abril+Fatface',
    'Orelega+One',
    'Urbanist:wght@100..900',
    'Playfair+Display:wght@600;700',
    'Pirata+One',
    'UnifrakturMaguntia',
    'Manrope:wght@200..800',
    'Fraunces:ital,opsz,wght@0,9..144,100..900;1,9..144,100..900',
    'UnifrakturCook:wght@700',
    'Italiana',
    'Cormorant+Garamond:wght@500;600;700',
    'Mrs+Saint+Delafield',
    'Grenze+Gotisch:wght@100..900',
    'Great+Vibes',
    'Cinzel:wght@500;600;700',
    'DM+Serif+Display:ital@0;1',
    'Roboto+Slab:wght@400;500;600;700;900',
];

let loaded = false;
/** Adds the Google Fonts stylesheet once (public site and the admin preview). */
export function loadSiteFonts() {
    if (loaded || typeof document === 'undefined') return;
    loaded = true;
    const pre = document.createElement('link');
    pre.rel = 'preconnect';
    pre.href = 'https://fonts.gstatic.com';
    pre.crossOrigin = '';
    document.head.appendChild(pre);
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = `https://fonts.googleapis.com/css2?${GOOGLE.map((f) => `family=${f}`).join('&')}&display=swap`;
    document.head.appendChild(link);
}

/** Real font-family value of each font by name (a theme can point one font's variable at another). */
export const FONT_FAMILY = {
    'Yeseva One': "'Yeseva One', serif",
    'Josefin Sans': "'Josefin Sans', sans-serif",
    Mulish: "'Mulish', sans-serif",
    'Open Sans': "'Open Sans', sans-serif",
    Roboto: "'Roboto', sans-serif",
    Syne: "'Syne', sans-serif",
    Syncopate: "'Syncopate', sans-serif",
    Poppins: "'Poppins', sans-serif",
    'Carter One': "'Carter One', cursive",
    'Abril Fatface': "'Abril Fatface', serif",
    'Orelega One': "'Orelega One', serif",
    Urbanist: "'Urbanist', sans-serif",
    'Playfair Display': "'Playfair Display', serif",
    'Pirata One': "'Pirata One', serif",
    UnifrakturMaguntia: "'UnifrakturMaguntia', serif",
    Manrope: "'Manrope', sans-serif",
    UnifrakturCook: "'UnifrakturCook', serif",
    Italiana: "'Italiana', serif",
    'Cormorant Garamond': "'Cormorant Garamond', serif",
    'Mrs Saint Delafield': "'Mrs Saint Delafield', cursive",
    'Grenze Gotisch': "'Grenze Gotisch', serif",
    'Great Vibes': "'Great Vibes', cursive",
    Fraunces: "'Fraunces', serif",
    Cinzel: "'Cinzel', serif",
    'DM Serif Display': "'DM Serif Display', serif",
    Chomsky: "'TM Chomsky', serif",
    'Berkahi Blackletter': "'TM Berkahi', serif",
    Killigrew: "'TM Killigrew', serif",
    'Killigrew Stacatto': "'TM Killigrew Stacatto', serif",
    Ahganirya: "'TM Ahganirya', serif",
    'Biqaby Goku': "'TM Biqaby Goku', serif",
    'Riday Parcia': "'TM Riday Parcia', serif",
    'Scribe Tales': "'TM Scribe Tales', serif",
    Obituary: "'TM Obituary', serif",
    Bayone: "'TM Bayone', serif",
    'Alter Bridge': "'TM Alter Bridge', serif",
};
