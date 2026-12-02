/** Load a script / stylesheet from a CDN once (no npm packages for the public pages' map tools). */
const loaded = new Map();

export function loadScript(src, { globalName } = {}) {
    if (globalName && window[globalName]) return Promise.resolve(window[globalName]);
    if (!loaded.has(src)) {
        loaded.set(
            src,
            new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = src;
                s.async = true;
                s.onload = () => resolve(globalName ? window[globalName] : true);
                s.onerror = () => {
                    loaded.delete(src);
                    reject(new Error(`Could not load ${src}`));
                };
                document.head.appendChild(s);
            }),
        );
    }
    return loaded.get(src);
}

export function loadStyle(href) {
    if (document.querySelector(`link[data-src="${href}"]`)) return;
    const l = document.createElement('link');
    l.rel = 'stylesheet';
    l.href = href;
    l.dataset.src = href;
    document.head.appendChild(l);
}

/** Leaflet 1.9.4 from cdnjs (artist locator map over OpenStreetMap tiles). */
export async function loadLeaflet() {
    loadStyle('https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css');
    return loadScript('https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js', { globalName: 'L' });
}

/** Google Maps JS with Places (the Blade convention form's address autocomplete). */
export function loadGooglePlaces(key) {
    if (window.google?.maps?.places) return Promise.resolve(window.google);
    const cb = '__tmPlacesReady';
    return new Promise((resolve, reject) => {
        window[cb] = () => resolve(window.google);
        loadScript(`https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&libraries=places&callback=${cb}`).catch(reject);
    });
}

/**
 * US address autocomplete on an <input>. onPlace({ street, city, state, zip, lat, lng }).
 * Returns a cleanup function.
 */
export function attachAddressAutocomplete(google, input, onPlace) {
    const ac = new google.maps.places.Autocomplete(input, { types: ['address'], componentRestrictions: { country: 'us' } });
    const listener = ac.addListener('place_changed', () => {
        const place = ac.getPlace();
        if (!place?.geometry) return;
        const part = {};
        for (const c of place.address_components ?? []) part[c.types[0]] = c.long_name;
        onPlace({
            street: [part.street_number, part.route].filter(Boolean).join(' ') || null,
            city: part.locality ?? null,
            state: part.administrative_area_level_1 ?? null,
            zip: part.postal_code ?? null,
            lat: place.geometry.location.lat(),
            lng: place.geometry.location.lng(),
        });
    });
    return () => google.maps.event.removeListener(listener);
}
