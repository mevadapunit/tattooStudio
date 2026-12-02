/**
 * Google Places address autocomplete for the consent form, as on the Blade form: picking a
 * suggestion fills street, country, state (short), city and zip. Fails silently (plain input).
 */
let loading = null;

function load(key) {
    if (window.google?.maps?.places) return Promise.resolve();
    if (!loading) {
        loading = new Promise((resolve, reject) => {
            const cb = `__tmPlaces${Date.now()}`;
            window[cb] = () => resolve();
            const s = document.createElement('script');
            s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&libraries=places&callback=${cb}`;
            s.async = true;
            s.onerror = reject;
            document.head.appendChild(s);
        }).catch(() => (loading = null));
    }
    return loading;
}

export async function attachPlaces(input, key, onPick) {
    if (!input || !key) return;
    try {
        await load(key);
        if (!window.google?.maps?.places) return;
        const ac = new window.google.maps.places.Autocomplete(input, { types: ['geocode'] });
        ac.addListener('place_changed', () => {
            const place = ac.getPlace();
            if (!place?.geometry) return;
            const out = { address: '', country: '', state: '', city: '', zipcode: '' };
            let num = '';
            let route = '';
            for (const c of place.address_components ?? []) {
                if (c.types.includes('country')) out.country = c.long_name;
                if (c.types.includes('administrative_area_level_1')) out.state = c.short_name;
                if (c.types.includes('locality')) out.city = c.long_name;
                if (c.types.includes('postal_code')) out.zipcode = c.long_name;
                if (c.types.includes('street_number')) num = c.long_name;
                if (c.types.includes('route')) route = c.long_name;
            }
            out.address = num && route ? `${num} ${route}` : route || place.name || '';
            onPick(out);
        });
    } catch {
        /* keep the plain input */
    }
}
