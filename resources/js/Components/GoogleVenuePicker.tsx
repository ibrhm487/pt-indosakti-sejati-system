import { Field, Input } from '@/Components/ui';
import { useEffect, useRef, useState } from 'react';

declare global {
    interface Window {
        google?: any;
        initGoogleVenuePicker?: () => void;
    }
}

export type VenueSelection = {
    venue_name: string;
    address: string;
    city: string;
    province: string;
    google_place_id: string;
    latitude: string;
    longitude: string;
    maps_url: string;
};

type SavedVenue = VenueSelection & { source?: 'saved' | 'map' };

function googleMapsSearchUrl(values: VenueSelection): string {
    const query = [values.venue_name, values.address, values.city, values.province]
        .map((value) => value.trim())
        .filter(Boolean)
        .join(', ');

    return query ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}` : '';
}

export default function GoogleVenuePicker({
    values,
    onChange,
    mapsApiKey,
    errors,
}: {
    values: VenueSelection;
    onChange: (field: keyof VenueSelection, value: string) => void;
    mapsApiKey?: string | null;
    errors?: Partial<Record<keyof VenueSelection, string>>;
}) {
    const venueRef = useRef<HTMLInputElement>(null);
    const [savedVenues, setSavedVenues] = useState<SavedVenue[]>([]);
    const [venueInputFocused, setVenueInputFocused] = useState(false);
    const [isSearchingVenue, setIsSearchingVenue] = useState(false);
    const [searchNotice, setSearchNotice] = useState('');

    const applyVenue = (venue: SavedVenue) => {
        const { source: _source, ...selection } = venue;
        (Object.keys(selection) as (keyof VenueSelection)[]).forEach((field) => onChange(field, selection[field]));
        if (!selection.maps_url) onChange('maps_url', googleMapsSearchUrl(selection));
    };

    useEffect(() => {
        const query = values.venue_name.trim();
        if (!venueInputFocused || query.length < 3) {
            setSavedVenues([]);
            return;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            setIsSearchingVenue(true);
            fetch(route('fjp.non-regular.venues.search', { q: query }), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) => response.ok ? response.json() : { venues: [] })
                .then((result: { venues?: SavedVenue[] }) => {
                    const venues = result.venues ?? [];
                    setSavedVenues(venues);
                    if (venues.length === 0) {
                        setSearchNotice('Venue belum ditemukan. Periksa nama venue atau isi alamat manual.');
                    } else {
                        setSearchNotice('Pilih lokasi venue yang benar dari hasil peta agar alamat, kota, dan provinsi terisi otomatis.');
                    }
                })
                .catch((error: unknown) => {
                    if (error instanceof DOMException && error.name === 'AbortError') return;
                    setSavedVenues([]);
                    setSearchNotice('Pencarian venue tidak tersedia. Coba lagi atau isi alamat manual.');
                })
                .finally(() => {
                    if (!controller.signal.aborted) setIsSearchingVenue(false);
                });
        }, 650);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [values.venue_name, venueInputFocused]);

    useEffect(() => {
        if (!mapsApiKey || !venueRef.current) return;

        let cancelled = false;
        let attached = false;
        const attach = () => {
            if (cancelled || attached || !window.google?.maps?.places || !venueRef.current) return;
            attached = true;
            const autocomplete = new window.google.maps.places.Autocomplete(venueRef.current, {
                fields: ['name', 'formatted_address', 'geometry', 'place_id', 'url', 'address_components'],
                types: ['establishment'],
            });
            autocomplete.addListener('place_changed', () => {
                const place = autocomplete.getPlace();
                if (!place.geometry?.location) return;
                const components = place.address_components ?? [];
                const component = (type: string) => components.find((item: any) => item.types.includes(type));
                const city = component('locality')?.long_name ?? component('administrative_area_level_2')?.long_name ?? '';
                const province = component('administrative_area_level_1')?.long_name ?? '';
                onChange('venue_name', place.name ?? venueRef.current?.value ?? '');
                onChange('address', place.formatted_address ?? '');
                onChange('city', city);
                onChange('province', province);
                onChange('google_place_id', place.place_id ?? '');
                onChange('latitude', String(place.geometry.location.lat()));
                onChange('longitude', String(place.geometry.location.lng()));
                onChange('maps_url', place.url ?? `https://www.google.com/maps/place/?q=place_id:${place.place_id}`);
            });
        };

        if (window.google?.maps?.places) {
            attach();
            return () => { cancelled = true; };
        }

        const existing = document.querySelector<HTMLScriptElement>('script[data-google-places="true"]');
        if (existing) {
            existing.addEventListener('load', attach, { once: true });
            return () => { cancelled = true; };
        }

        const script = document.createElement('script');
        script.dataset.googlePlaces = 'true';
        script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(mapsApiKey)}&libraries=places`;
        script.async = true;
        script.defer = true;
        script.addEventListener('load', attach, { once: true });
        document.head.appendChild(script);
        return () => { cancelled = true; };
    }, [mapsApiKey]);

    const query = values.latitude && values.longitude
        ? `${values.latitude},${values.longitude}`
        : values.venue_name || values.address;

    const chooseSavedVenue = (venue: SavedVenue) => {
        applyVenue(venue);
        setSavedVenues([]);
        setVenueInputFocused(false);
        setSearchNotice('Alamat, kota, provinsi, dan tautan Maps sudah terisi.');
    };

    return (
        <div className="space-y-3">
            <Field label="Nama venue" error={errors?.venue_name}>
                <div className="relative">
                    <div className="flex items-center gap-2">
                    <Input
                        className="min-w-0 flex-1"
                        ref={venueRef}
                        value={values.venue_name}
                        onFocus={() => setVenueInputFocused(true)}
                        onChange={(event) => {
                            const venueName = event.target.value;
                            setSearchNotice('');
                            onChange('venue_name', venueName);
                            onChange('maps_url', googleMapsSearchUrl({ ...values, venue_name: venueName }));
                        }}
                        placeholder="Ketik nama venue, lalu pilih lokasi yang benar dari hasil peta"
                        autoComplete="off"
                    />
                    </div>
                    {venueInputFocused && savedVenues.length > 0 && (
                        <ul className="absolute z-20 mt-1 max-h-80 w-full overflow-auto rounded-lg border border-border bg-surface p-1 shadow-lg">
                            {savedVenues.map((venue, index) => (
                                <li key={`${venue.venue_name}-${venue.address}-${index}`} className="flex items-center gap-2 rounded-md pr-2 hover:bg-page">
                                    <button
                                        type="button"
                                        className="min-w-0 flex-1 rounded-md px-3 py-2 text-left"
                                        onMouseDown={(event) => event.preventDefault()}
                                        onClick={() => chooseSavedVenue(venue)}
                                    >
                                        <span className="block text-sm font-medium text-text">{venue.venue_name}</span>
                                        <span className="block text-xs text-muted">{[venue.address, venue.city, venue.province].filter(Boolean).join(', ')}</span>
                                    </button>
                                    {venue.maps_url && <a className="shrink-0 px-2 py-1 text-xs text-primary underline" href={venue.maps_url} target="_blank" rel="noreferrer" onMouseDown={(event) => event.preventDefault()}>Lihat Maps</a>}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </Field>
            {searchNotice && <p className="-mt-3 text-xs text-muted" role="status">{searchNotice}</p>}
            <Field label="Alamat lengkap" error={errors?.address}>
                <Input value={values.address} onChange={(event) => {
                    const address = event.target.value;
                    onChange('address', address);
                    onChange('maps_url', googleMapsSearchUrl({ ...values, address }));
                }} placeholder="Alamat venue" />
            </Field>
            {!mapsApiKey && <p className="text-xs text-muted">Pencarian nama venue menggunakan data OpenStreetMap. Data peta: <a className="text-primary underline" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">© OpenStreetMap contributors</a>.</p>}
            {query && (
                <iframe
                    title="Peta venue"
                    className="h-64 w-full rounded-lg border border-border"
                    loading="lazy"
                    referrerPolicy="no-referrer-when-downgrade"
                    src={`https://www.google.com/maps?q=${encodeURIComponent(query)}&output=embed`}
                />
            )}
        </div>
    );
}
