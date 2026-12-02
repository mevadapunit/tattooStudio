/**
 * Google Places address autocomplete, as on the Blade artist create / edit form (same key, types: geocode).
 * attachPlaces(input, key, onPlace) loads the Maps script once and calls onPlace({ address, country,
 * state, city, zipcode, latitude, longitude }) when the user picks a suggestion. Without the
 * script (offline, blocked) the fields stay plain inputs.
 */
let loading = null;

function load(key) {
    if (window.google?.maps?.places) return Promise.resolve(window.google);
    if (loading) return loading;
    loading = new Promise((resolve, reject) => {
        const cb = `__tmPlaces${Date.now()}`;
        window[cb] = () => resolve(window.google);
        const s = document.createElement('script');
        s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&libraries=places&callback=${cb}`;
        s.async = true;
        s.defer = true;
        s.onerror = () => {
            loading = null;
            reject(new Error('Google Maps failed to load'));
        };
        document.head.appendChild(s);
    });
    return loading;
}

export async function attachPlaces(input, key, onPlace, { country = null } = {}) {
    if (!input || !key) return null;
    try {
        const google = await load(key);
        const ac = new google.maps.places.Autocomplete(input, country ? { types: ['address'], componentRestrictions: { country } } : { types: ['geocode'] });
        ac.addListener('place_changed', () => {
            const place = ac.getPlace();
            if (!place?.geometry) return;
            const c = { country: '', state: '', city: '', zipcode: '', streetNumber: '', route: '' };
            for (const comp of place.address_components ?? []) {
                if (comp.types.includes('country')) c.country = comp.long_name;
                if (comp.types.includes('administrative_area_level_1')) c.state = comp.short_name;
                if (comp.types.includes('locality')) c.city = comp.long_name;
                if (comp.types.includes('postal_code')) c.zipcode = comp.long_name;
                if (comp.types.includes('street_number')) c.streetNumber = comp.long_name;
                if (comp.types.includes('route')) c.route = comp.long_name;
            }
            const street = c.streetNumber && c.route ? `${c.streetNumber} ${c.route}` : c.route || place.name || '';
            onPlace({
                address: [street, c.city, c.state, c.zipcode, c.country].filter(Boolean).join(', '),
                street,
                country: c.country,
                state: c.state,
                city: c.city,
                zipcode: c.zipcode,
                latitude: String(place.geometry.location.lat()),
                longitude: String(place.geometry.location.lng()),
            });
        });
        return ac;
    } catch {
        return null;
    }
}
