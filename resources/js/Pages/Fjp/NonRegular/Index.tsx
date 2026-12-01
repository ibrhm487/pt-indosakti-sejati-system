import { PageHeader, Pagination } from '@/Components/AppBits';
import GoogleVenuePicker, { VenueSelection } from '@/Components/GoogleVenuePicker';
import { Button, Card, CardContent, Field, Input, Select, Textarea, TBody, TD, TH, THead, TR } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';
import { MapPinned, Pencil, Plus, Trash2, X } from 'lucide-react';

type Row = VenueSelection & {
    id: number;
    number: number;
    brand: string | null;
    brand_id?: number;
    event_date: string | null;
    start_time: string | null;
    status: string;
    status_label: string;
    needs: string | null;
    notes: string | null;
    kecamatan: string | null;
    kelurahan: string | null;
};

type DatasetVenue = Pick<VenueSelection, 'venue_name' | 'address' | 'city' | 'province'> & {
    kecamatan: string;
    kelurahan: string;
    latitude?: string;
    longitude?: string;
};

type Props = {
    rows: { data: Row[]; links: { url: string | null; label: string; active: boolean }[]; from: number | null; to: number | null; total: number };
    brands: { id: number; name: string }[];
    mapsApiKey?: string | null;
    canCreate: boolean;
    canUpdate: boolean;
    canUpdateStatus: boolean;
    canDelete: boolean;
    statusOptions: { value: string; label: string }[];
};

type FormData = VenueSelection & { brand_id: string; event_date: string; start_time: string; needs: string; notes: string; kecamatan: string; kelurahan: string };
const emptyVenue: VenueSelection = { venue_name: '', address: '', city: '', province: '', google_place_id: '', latitude: '', longitude: '', maps_url: '' };

export default function NonRegularFjpIndex({ rows, brands, mapsApiKey, canCreate, canUpdate, canUpdateStatus, canDelete, statusOptions }: Props) {
    const form = useForm<FormData>({ ...emptyVenue, brand_id: '', event_date: '', start_time: '', needs: '', notes: '', kecamatan: '', kelurahan: '' });
    const [editingId, setEditingId] = useState<number | null>(null);
    const [datasetVenues, setDatasetVenues] = useState<DatasetVenue[]>([]);
    const [datasetLoading, setDatasetLoading] = useState(false);
    const [datasetMessage, setDatasetMessage] = useState('');
    useEffect(() => {
        const query = form.data.venue_name.trim();
        if (query.length < 2) { setDatasetVenues([]); setDatasetMessage(''); setDatasetLoading(false); return; }
        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            setDatasetLoading(true);
            setDatasetMessage('');
            fetch(`${route('fjp.non-regular.dataset.search')}?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then(async (response) => {
                    if (!response.ok) throw new Error('Pencarian dataset gagal.');
                    return response.json();
                })
                .then((payload) => {
                    const venues = payload.venues ?? [];
                    const normalizedQuery = query.trim().toLocaleLowerCase('id-ID');
                    const exactMatches = venues.filter((venue: DatasetVenue) => venue.venue_name.trim().toLocaleLowerCase('id-ID') === normalizedQuery);
                    if (exactMatches.length === 1) {
                        const match = exactMatches[0];
                        form.setData('venue_name', match.venue_name);
                        if (match.address) form.setData('address', match.address);
                        if (match.city) form.setData('city', match.city);
                        if (match.province) form.setData('province', match.province);
                        if (match.kecamatan) form.setData('kecamatan', match.kecamatan);
                        if (match.kelurahan) form.setData('kelurahan', match.kelurahan);
                        if (match.latitude) form.setData('latitude', match.latitude);
                        if (match.longitude) form.setData('longitude', match.longitude);
                        if (match.latitude && match.longitude) form.setData('maps_url', `https://www.google.com/maps?q=${match.latitude},${match.longitude}`);
                        setDatasetVenues([]);
                        setDatasetMessage('Alamat, kota, provinsi, kecamatan, dan kelurahan terisi otomatis dari dataset.');
                        return;
                    }
                    setDatasetVenues(venues);
                    setDatasetMessage(venues.length ? 'Pilih gerai dari dataset untuk mengisi alamat dan wilayah.' : 'Gerai tidak ditemukan di dataset. Silakan lanjutkan isi manual.');
                })
                .catch(() => {
                    if (!controller.signal.aborted) {
                        setDatasetVenues([]);
                        setDatasetMessage('Dataset tidak dapat dicari saat ini. Silakan lanjutkan isi manual.');
                    }
                })
                .finally(() => { if (!controller.signal.aborted) setDatasetLoading(false); });
        }, 300);
        return () => { window.clearTimeout(timeout); controller.abort(); };
    }, [form.data.venue_name]);

    const chooseDatasetVenue = (venue: DatasetVenue) => {
        form.setData('venue_name', venue.venue_name);
        form.setData('address', venue.address);
        form.setData('city', venue.city);
        form.setData('province', venue.province);
        form.setData('kecamatan', venue.kecamatan);
        form.setData('kelurahan', venue.kelurahan);
        if (venue.latitude) form.setData('latitude', venue.latitude);
        if (venue.longitude) form.setData('longitude', venue.longitude);
        if (venue.latitude && venue.longitude) form.setData('maps_url', `https://www.google.com/maps?q=${venue.latitude},${venue.longitude}`);
        setDatasetVenues([]);
        setDatasetMessage('Alamat dan wilayah terisi dari dataset supermarket.');
    };
    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { onSuccess: () => { form.reset(); setEditingId(null); } };
        if (editingId) form.put(route('fjp.non-regular.update', editingId), options);
        else form.post(route('fjp.non-regular.store'), options);
    };
    const edit = (row: Row) => {
        setEditingId(row.id);
        form.setData({
            ...emptyVenue,
            venue_name: row.venue_name,
            address: row.address ?? '',
            city: row.city ?? '',
            province: row.province ?? '',
            google_place_id: row.google_place_id ?? '',
            latitude: row.latitude ?? '',
            longitude: row.longitude ?? '',
            maps_url: row.maps_url ?? '',
            brand_id: String(row.brand_id ?? brands.find((brand) => brand.name === row.brand)?.id ?? ''),
            event_date: row.event_date ?? '',
            start_time: row.start_time?.slice(0, 5) ?? '',
            needs: row.needs ?? '',
            notes: row.notes ?? '',
            kecamatan: row.kecamatan ?? '',
            kelurahan: row.kelurahan ?? '',
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };
    const cancelEdit = () => { form.reset(); setEditingId(null); };

    return (
        <AppLayout>
            <Head title="FJP Non Reguler" />
            <div className="space-y-5">
                <PageHeader title="FJP Non Reguler" subtitle="Pencatatan venue untuk brand KitKat, Bear Brand, Milo, dan Dancow di luar kegiatan sekolah reguler." />
                {(canCreate || (editingId && canUpdate)) && <Card><CardContent>
                    <h2 className="mb-4 text-base font-semibold">{editingId ? 'Edit FJP Non Reguler' : 'Formulir FJP Non Reguler'}</h2>
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field label="Brand" error={form.errors.brand_id}>
                                <Select value={form.data.brand_id} onChange={(event) => form.setData('brand_id', event.target.value)}>
                                    <option value="">Pilih brand</option>
                                    {brands.map((brand) => <option key={brand.id} value={brand.id}>{brand.name}</option>)}
                                </Select>
                            </Field>
                            <Field label="Tanggal">
                                <Input type="date" value={form.data.event_date} onChange={(event) => form.setData('event_date', event.target.value)} />
                            </Field>
                            <Field label="Jam mulai">
                                <Input type="time" value={form.data.start_time} onChange={(event) => form.setData('start_time', event.target.value)} />
                            </Field>
                        </div>
                        <GoogleVenuePicker
                            values={form.data}
                            mapsApiKey={mapsApiKey}
                            errors={form.errors}
                            onChange={(key, value) => form.setData(key, value)}
                        />
                        {datasetVenues.length > 0 && <div className="-mt-3 rounded-lg border border-border bg-surface p-2 shadow-sm">
                            <p className="px-2 pb-1 text-xs font-medium text-muted">Saran dataset supermarket</p>
                            {datasetVenues.map((venue) => <button key={`${venue.venue_name}-${venue.address}`} type="button" onClick={() => chooseDatasetVenue(venue)} className="block w-full rounded-md px-2 py-2 text-left hover:bg-muted/50">
                                <span className="block text-sm font-medium">{venue.venue_name}</span>
                                <span className="block text-xs text-muted">
                                    {[venue.address, venue.kelurahan, venue.kecamatan, venue.city].filter(Boolean).join(' · ') || (venue.latitude && venue.longitude ? `Koordinat peta ${venue.latitude}, ${venue.longitude}` : 'Lokasi OpenStreetMap')}
                                </span>
                            </button>)}
                        </div>}
                        {(datasetLoading || datasetMessage) && <p className="-mt-3 text-xs text-muted" role="status">
                            {datasetLoading ? 'Mencari gerai di dataset…' : datasetMessage}
                        </p>}
                        <p className="-mt-3 text-xs text-muted">
                            Data tambahan OpenStreetMap © kontributor OpenStreetMap · <a className="text-primary underline" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">ketentuan data</a>.
                        </p>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Kota"><Input value={form.data.city} onChange={(event) => form.setData('city', event.target.value)} /></Field>
                            <Field label="Provinsi"><Input value={form.data.province} onChange={(event) => form.setData('province', event.target.value)} /></Field>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Kecamatan"><Input value={form.data.kecamatan} onChange={(event) => form.setData('kecamatan', event.target.value)} /></Field>
                            <Field label="Kelurahan"><Input value={form.data.kelurahan} onChange={(event) => form.setData('kelurahan', event.target.value)} /></Field>
                        </div>
                        <Field label="Kebutuhan" error={form.errors.needs}>
                            <Textarea value={form.data.needs} onChange={(event) => form.setData('needs', event.target.value)} placeholder="Contoh: Milo biskuit, Milo UHT, meja sampling, atau kebutuhan lainnya" rows={3} />
                        </Field>
                        <Field label="Catatan" error={form.errors.notes}>
                            <Textarea value={form.data.notes} onChange={(event) => form.setData('notes', event.target.value)} placeholder="Catatan tambahan" rows={2} />
                        </Field>
                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={form.processing || !brands.length || (!editingId && !canCreate)}>
                                {editingId ? <Pencil className="h-4 w-4" /> : <Plus className="h-4 w-4" />}
                                {editingId ? 'Simpan Perubahan' : 'Tambah FJP Non Reguler'}
                            </Button>
                            {editingId && <Button type="button" variant="outline" onClick={cancelEdit}><X className="h-4 w-4" />Batal Edit</Button>}
                        </div>
                    </form>
                </CardContent></Card>}
                <Card>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full min-w-[1100px] text-left text-sm">
                            <THead><TR><TH>Nomor FJP</TH><TH>Brand</TH><TH>Venue</TH><TH>Kecamatan</TH><TH>Kelurahan</TH><TH>Kebutuhan & Catatan</TH><TH>Tanggal & Jam</TH><TH>Status</TH><TH>Peta</TH><TH>Aksi</TH></TR></THead>
                            <TBody>
                                {rows.data.length ? rows.data.map((row) => <TR key={row.id}>
                                    <TD className="font-mono">{row.number}</TD><TD>{row.brand ?? '—'}</TD>
                                    <TD><div className="font-medium">{row.venue_name}</div><div className="max-w-sm truncate text-xs text-muted">{row.address}</div><div className="text-xs text-muted">{[row.city, row.province].filter(Boolean).join(', ')}</div></TD><TD>{row.kecamatan || '—'}</TD><TD>{row.kelurahan || '—'}</TD><TD className="max-w-xs whitespace-pre-wrap">{row.needs || '—'}{row.notes && <div className="mt-1 text-xs text-muted">{row.notes}</div>}</TD>
                                    <TD>{row.event_date ?? '—'}{row.start_time ? ` · ${row.start_time.slice(0, 5)}` : ''}</TD>
                                    <TD>{canUpdateStatus && row.status !== 'done' ? <div className="space-y-1.5"><span className="inline-flex rounded-md bg-page px-2 py-1 text-xs font-medium">{row.status_label}</span><Select className="min-w-32" value={row.status} onChange={(e) => router.patch(route('fjp.non-regular.status', row.id), { status: e.target.value }, { preserveScroll: true })}>{statusOptions.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}</Select></div> : <span className="capitalize">{row.status_label}</span>}</TD>
                                    <TD>{row.maps_url ? <a className="inline-flex items-center gap-1 text-primary" href={row.maps_url} target="_blank" rel="noreferrer"><MapPinned className="h-4 w-4" />Buka</a> : '—'}</TD>
                                    <TD><div className="flex items-center gap-1">{canUpdate && <Button type="button" variant="ghost" size="icon" aria-label="Edit FJP" onClick={() => edit(row)}><Pencil className="h-4 w-4" /></Button>}{canDelete && <Button type="button" variant="ghost" size="icon" aria-label="Hapus FJP" onClick={() => { if (window.confirm('Hapus FJP Non Reguler ini?')) router.delete(route('fjp.non-regular.destroy', row.id)); }}><Trash2 className="h-4 w-4 text-danger" /></Button>}</div></TD>
                                </TR>) : <TR><TD colSpan={10} className="py-8 text-center text-muted">Belum ada data FJP Non Reguler.</TD></TR>}
                            </TBody>
                        </table>
                        <Pagination paginator={rows} />
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
