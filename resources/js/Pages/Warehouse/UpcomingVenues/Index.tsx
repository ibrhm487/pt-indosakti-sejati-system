import { CardTable, EmptyState, PageHeader, Pagination } from '@/Components/AppBits';
import { Button, Input, Table, TBody, TD, TH, THead, TR } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/utils';
import { Head, Link, router } from '@inertiajs/react';
import { Clock, MapPin, PackagePlus } from 'lucide-react';
import { FormEvent, useState } from 'react';

type PlannedVenueItem = {
    id: number;
    fjp_number: string | null;
    venue_name: string;
    start_time: string | null;
    end_time: string | null;
    address: string | null;
    city: string | null;
};

type PlannedVenue = {
    id: number;
    team_group_label: string | null;
    type: string;
    brand: string | null;
    venues: PlannedVenueItem[];
};

type PaginatedVenues = {
    data: PlannedVenue[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
};

export default function UpcomingVenues({
    venues,
    filters,
    canCreateMrv,
}: {
    venues: PaginatedVenues;
    filters: { event_date: string };
    canCreateMrv: boolean;
}) {
    const [eventDate, setEventDate] = useState(filters.event_date);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            route('warehouse.venues.upcoming'),
            { event_date: eventDate },
            { preserveState: true, preserveScroll: true },
        );
    };

    const showTomorrow = () => {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const tomorrowDate = [
            tomorrow.getFullYear(),
            String(tomorrow.getMonth() + 1).padStart(2, '0'),
            String(tomorrow.getDate()).padStart(2, '0'),
        ].join('-');
        setEventDate(tomorrowDate);
        router.get(
            route('warehouse.venues.upcoming'),
            { event_date: tomorrowDate },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <AppLayout title="Venue Akan Berjalan">
            <Head title="Venue Akan Berjalan" />
            <PageHeader
                title="Venue Akan Berjalan"
                subtitle="Jadwal FJP reguler dan non-reguler yang sudah Confirm untuk persiapan gudang."
            />

            <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
                <form onSubmit={submit} className="flex flex-wrap items-end gap-3">
                    <label className="grid gap-1 text-sm font-medium text-text">
                        Tanggal kegiatan
                        <Input
                            type="date"
                            value={eventDate}
                            onChange={(event) => setEventDate(event.target.value)}
                        />
                    </label>
                    <Button type="submit">Tampilkan</Button>
                    <Button type="button" variant="outline" onClick={showTomorrow}>
                        Besok
                    </Button>
                </form>
                <p className="text-sm text-muted">
                    Jadwal {formatDate(filters.event_date)} · {venues.total} venue
                </p>
            </div>

            <CardTable>
                {venues.data.length === 0 ? (
                    <EmptyState
                        title="Belum ada venue terkonfirmasi"
                        description="FJP reguler atau non-reguler berstatus Confirm pada tanggal ini akan tampil otomatis."
                    />
                ) : (
                    <>
                        <Table>
                            <THead>
                                <TR>
                                    <TH>Waktu</TH>
                                    <TH>Venue / Sekolah</TH>
                                    <TH>Jenis FJP</TH>
                                    <TH>Brand</TH>
                                    <TH>Lokasi</TH>
                                    {canCreateMrv && <TH>Aksi</TH>}
                                </TR>
                            </THead>
                            <TBody>
                                {venues.data.map((venue) => (
                                    <TR key={venue.id}>
                                        <TD className="whitespace-nowrap">
                                            <div className="space-y-2">
                                                {venue.venues.map((item) => (
                                                    <p key={item.id} className="inline-flex items-center gap-1.5">
                                                        <Clock className="h-4 w-4 shrink-0 text-muted" />
                                                        {item.start_time ?? 'Belum ditentukan'}
                                                        {item.end_time ? ` - ${item.end_time}` : ''}
                                                    </p>
                                                ))}
                                            </div>
                                        </TD>
                                        <TD>
                                            {venue.team_group_label && venue.venues.length > 1 && (
                                                <p className="mb-1 text-xs font-semibold text-primary">
                                                    {venue.team_group_label} · {venue.venues.length} sekolah
                                                </p>
                                            )}
                                            <div className="space-y-2">
                                                {venue.venues.map((item) => (
                                                    <div key={item.id}>
                                                        <p className="font-medium text-text">{item.venue_name}</p>
                                                        <p className="mt-1 text-xs text-muted">{item.fjp_number}</p>
                                                    </div>
                                                ))}
                                            </div>
                                        </TD>
                                        <TD>{venue.type}</TD>
                                        <TD>{venue.brand ?? '—'}</TD>
                                        <TD>
                                            <div className="space-y-2">
                                                {venue.venues.map((item) => (
                                                    <div key={item.id} className="inline-flex items-start gap-1.5 text-sm text-muted">
                                                        <MapPin className="mt-0.5 h-4 w-4 shrink-0" />
                                                        <span>
                                                            {[item.address, item.city].filter(Boolean).join(', ') || 'Lokasi belum diisi'}
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        </TD>
                                        {canCreateMrv && (
                                            <TD>
                                                <Link
                                                    href={route('warehouse.mrv.create', { fjp_venue: venue.id })}
                                                    className="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:text-primary-hover"
                                                >
                                                    <PackagePlus className="h-4 w-4" />
                                                    Buat MRV
                                                </Link>
                                            </TD>
                                        )}
                                    </TR>
                                ))}
                            </TBody>
                        </Table>
                        <Pagination paginator={venues} />
                    </>
                )}
            </CardTable>
        </AppLayout>
    );
}
