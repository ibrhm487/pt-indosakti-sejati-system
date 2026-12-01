import { Badge, Button, Card, CardContent, Input } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import { ChangeEvent, FormEvent, useState } from 'react';

type ScheduleFjp = {
    id: number;
    number: string;
    type: string;
    venue_name: string;
    address: string | null;
    city: string | null;
    province: string | null;
    brand: string | null;
    event_date: string | null;
    start_time: string | null;
    student_count: number | null;
    cups: number | null;
    needs: string | null;
    jug_required: boolean;
    team: string | null;
};

function formatDate(value: string) {
    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

export default function KitchenSchedule({
    date,
    tomorrow,
    fjps,
}: {
    date: string;
    tomorrow: string;
    fjps: ScheduleFjp[];
}) {
    const [selectedDate, setSelectedDate] = useState(date);

    const showDate = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            route('kitchen.schedule'),
            { date: selectedDate },
            { preserveScroll: true, preserveState: true, replace: true },
        );
    };

    const showTomorrow = () => {
        setSelectedDate(tomorrow);
        router.get(
            route('kitchen.schedule'),
            { date: tomorrow },
            { preserveScroll: true, preserveState: true, replace: true },
        );
    };

    const changeDate = (event: ChangeEvent<HTMLInputElement>) => {
        setSelectedDate(event.target.value);
    };

    return (
        <AppLayout title="JADWAL">
            <Head title="JADWAL Kitchen" />
            <div className="space-y-5">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm font-medium text-primary">FJP Confirm</p>
                        <h1 className="mt-1 text-2xl font-semibold text-text">JADWAL</h1>
                        <p className="mt-1 text-sm text-muted">
                            FJP Reguler dan Non Reguler berstatus Confirm · {formatDate(date)}
                        </p>
                    </div>
                    <form onSubmit={showDate} className="flex flex-wrap items-end gap-2">
                        <label className="grid gap-1 text-sm font-medium text-text">
                            Pilih tanggal
                            <Input type="date" value={selectedDate} onChange={changeDate} required />
                        </label>
                        <Button type="submit" variant="outline">
                            Tampilkan
                        </Button>
                        <Button type="button" onClick={showTomorrow}>
                            Lihat hari esok
                        </Button>
                    </form>
                </div>

                {fjps.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted">
                            Belum ada FJP Reguler atau Non Reguler berstatus Confirm pada tanggal ini.
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4 xl:grid-cols-2">
                        {fjps.map((fjp) => (
                            <Card key={fjp.id}>
                                <CardContent className="space-y-4">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h2 className="font-semibold text-text">{fjp.venue_name}</h2>
                                            <p className="mt-1 text-xs text-muted">
                                                {fjp.number} · {fjp.brand || 'Brand belum diisi'}
                                            </p>
                                        </div>
                                        <Badge variant={fjp.type === 'Reguler' ? 'info' : 'accent'}>
                                            FJP {fjp.type}
                                        </Badge>
                                    </div>

                                    <div className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                                        {fjp.start_time && <span>Mulai {fjp.start_time}</span>}
                                        {fjp.team && <span>{fjp.team}</span>}
                                        {fjp.jug_required && <span>Memerlukan JUG</span>}
                                    </div>

                                    {(fjp.address || fjp.city || fjp.province) && (
                                        <p className="text-sm text-muted">
                                            {[fjp.address, fjp.city, fjp.province].filter(Boolean).join(', ')}
                                        </p>
                                    )}

                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div className="rounded-lg bg-page p-3">
                                            <p className="text-xs text-muted">Jumlah murid</p>
                                            <p className="mt-1 font-semibold text-text">
                                                {fjp.student_count?.toLocaleString('id-ID') ?? 'Belum diisi'}
                                            </p>
                                        </div>
                                        <div className="rounded-lg bg-page p-3">
                                            <p className="text-xs text-muted">Target cups</p>
                                            <p className="mt-1 font-semibold text-text">
                                                {fjp.cups?.toLocaleString('id-ID') ?? 'Belum diisi'}
                                            </p>
                                        </div>
                                    </div>

                                    {fjp.needs && (
                                        <div className="rounded-lg border border-border p-3">
                                            <p className="text-xs font-medium text-muted">Kebutuhan / catatan</p>
                                            <p className="mt-1 whitespace-pre-wrap text-sm text-text">{fjp.needs}</p>
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
