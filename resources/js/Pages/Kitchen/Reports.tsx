import { Badge, Button, Card, CardContent, Input } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import { ChangeEvent, FormEvent, useState } from 'react';

type KitchenPhoto = {
    id: number;
    source: 'documentation' | 'workflow';
    report_name: string;
    type: string;
    caption: string | null;
    original_name: string;
    uploader: string;
    uploaded_at: string | null;
    preview_url: string;
    download_url: string;
};

type KitchenPhotoGroup = {
    key: string;
    title: string;
    photos: KitchenPhoto[];
    download_url: string;
};

type EquipmentMovement = {
    id: number;
    equipment_name: string;
    type: string;
    quantity_before: number | null;
    quantity_after: number | null;
    condition_before: string | null;
    condition_after: string | null;
    from_location: string | null;
    to_location: string | null;
    notes: string | null;
    occurred_at: string | null;
    user: string;
};

type EquipmentItem = {
    id: number;
    name: string;
    quantity: number;
    condition: string;
    location: string | null;
    movements: EquipmentMovement[];
};

const MOVEMENT_LABELS: Record<string, string> = {
    opening_balance: 'Saldo awal',
    stock_in: 'Barang masuk',
    stock_out: 'Barang keluar',
    relocation: 'Perpindahan lokasi',
    condition_change: 'Perubahan kondisi',
    details_updated: 'Perubahan data',
    removed: 'Dihapus dari inventaris',
};

export default function KitchenReports({
    date,
    groups,
    equipment,
}: {
    date: string;
    groups: KitchenPhotoGroup[];
    equipment: EquipmentItem[];
}) {
    const [selectedDate, setSelectedDate] = useState(date);
    const photoCount = groups.reduce((count, group) => count + group.photos.length, 0);

    const updateDate = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            route('kitchen-reports.index'),
            { date: selectedDate },
            { preserveScroll: true, preserveState: true, replace: true },
        );
    };

    const changeDate = (event: ChangeEvent<HTMLInputElement>) => {
        setSelectedDate(event.target.value);
    };

    return (
        <AppLayout title="Laporan Kitchen">
            <Head title="Laporan Kitchen" />
            <div className="space-y-5">
                <div>
                    <p className="text-sm font-medium text-primary">Dokumentasi dan inventaris</p>
                    <h1 className="mt-1 text-2xl font-semibold text-text">Laporan Kitchen</h1>
                    <p className="mt-1 text-sm text-muted">
                        Lihat foto dokumentasi dan kondisi stok peralatan Kitchen.
                    </p>
                </div>

                <Card>
                    <CardContent className="flex flex-wrap items-end justify-between gap-4">
                        <form onSubmit={updateDate} className="flex flex-wrap items-end gap-3">
                            <label className="grid gap-1 text-sm font-medium text-text">
                                Tanggal laporan
                                <Input type="date" value={selectedDate} onChange={changeDate} required />
                            </label>
                            <Button type="submit">Tampilkan</Button>
                        </form>
                    </CardContent>
                </Card>

                <section className="space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-lg font-semibold text-text">
                            Dokumentasi {new Date(`${date}T00:00:00`).toLocaleDateString('id-ID')}
                        </h2>
                        <Badge variant="outline">{photoCount} foto</Badge>
                    </div>
                    <div className="space-y-5">
                        {groups.map((group) => (
                            <section key={group.key} className="space-y-3 rounded-xl border border-border p-4">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div className="flex items-center gap-2">
                                        <h3 className="font-semibold text-text">{group.title}</h3>
                                        <Badge variant="outline">{group.photos.length} foto</Badge>
                                    </div>
                                    {group.photos.length > 0 && (
                                        <a
                                            href={group.download_url}
                                            className="inline-flex min-h-9 items-center justify-center rounded-lg bg-primary px-3 py-2 text-sm font-medium text-white hover:opacity-90"
                                        >
                                            Unduh {group.title}
                                        </a>
                                    )}
                                </div>
                                {group.photos.length === 0 ? (
                                    <p className="rounded-lg bg-page px-4 py-6 text-center text-sm text-muted">
                                        Belum ada foto {group.title.toLowerCase()} pada tanggal ini.
                                    </p>
                                ) : (
                                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                        {group.photos.map((photo) => (
                                            <Card key={`${photo.source}-${photo.id}`}>
                                                <CardContent className="space-y-3">
                                                    <a
                                                        href={photo.preview_url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="block overflow-hidden rounded-lg border border-border"
                                                    >
                                                        <img
                                                            src={photo.preview_url}
                                                            alt={photo.caption || photo.original_name}
                                                            className="aspect-video w-full bg-page object-cover"
                                                        />
                                                    </a>
                                                    <div className="space-y-1">
                                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                                            <p className="font-medium text-text">{photo.report_name}</p>
                                                            <Badge variant="outline">{photo.type}</Badge>
                                                        </div>
                                                        <p className="text-sm text-text">
                                                            {photo.caption || photo.original_name}
                                                        </p>
                                                        <p className="text-xs text-muted">
                                                            Diunggah oleh {photo.uploader}
                                                            {photo.uploaded_at
                                                                ? ` · ${new Date(photo.uploaded_at).toLocaleString('id-ID')}`
                                                                : ''}
                                                        </p>
                                                    </div>
                                                    <a
                                                        href={photo.download_url}
                                                        className="inline-flex min-h-9 items-center rounded-lg border border-border px-3 py-2 text-sm font-medium text-text hover:bg-page"
                                                    >
                                                        Unduh foto
                                                    </a>
                                                </CardContent>
                                            </Card>
                                        ))}
                                    </div>
                                )}
                            </section>
                        ))}
                    </div>
                </section>

                <section className="space-y-3">
                    <div>
                        <h2 className="text-lg font-semibold text-text">Inventaris Kitchen</h2>
                        <p className="text-sm text-muted">
                            Jumlah, kondisi, lokasi, dan riwayat barang masuk atau perpindahan.
                        </p>
                    </div>
                    {equipment.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted">
                                Belum ada peralatan Kitchen yang tercatat.
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="space-y-3">
                            {equipment.map((item) => (
                                <Card key={item.id}>
                                    <CardContent className="space-y-3">
                                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                            <div>
                                                <p className="text-xs text-muted">Nama peralatan</p>
                                                <p className="font-medium text-text">{item.name}</p>
                                            </div>
                                            <div>
                                                <p className="text-xs text-muted">Jumlah</p>
                                                <p className="font-medium text-text">
                                                    {item.quantity.toLocaleString('id-ID')}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-xs text-muted">Kondisi</p>
                                                <p className="font-medium text-text">{item.condition}</p>
                                            </div>
                                            <div>
                                                <p className="text-xs text-muted">Lokasi</p>
                                                <p className="font-medium text-text">
                                                    {item.location || 'Belum ditentukan'}
                                                </p>
                                            </div>
                                        </div>
                                        {item.movements.length > 0 && (
                                            <details className="border-t border-border pt-3">
                                                <summary className="cursor-pointer text-sm font-medium text-primary">
                                                    Riwayat perubahan ({item.movements.length})
                                                </summary>
                                                <div className="mt-3 space-y-3">
                                                    {item.movements.map((movement) => (
                                                        <div
                                                            key={movement.id}
                                                            className="rounded-lg bg-page p-3 text-sm"
                                                        >
                                                            <div className="flex flex-wrap justify-between gap-2">
                                                                <p className="font-medium text-text">
                                                                    {MOVEMENT_LABELS[movement.type] ||
                                                                        'Perubahan inventaris'}
                                                                </p>
                                                                <p className="text-muted">
                                                                    {movement.occurred_at
                                                                        ? new Date(
                                                                              movement.occurred_at,
                                                                          ).toLocaleString('id-ID')
                                                                        : 'Waktu tidak diketahui'}
                                                                </p>
                                                            </div>
                                                            <div className="mt-2 grid grid-cols-2 gap-3">
                                                                <div>
                                                                    <p className="text-xs text-muted">Stok awal</p>
                                                                    <p className="font-semibold text-text">
                                                                        {movement.quantity_before?.toLocaleString('id-ID') ??
                                                                            '—'}
                                                                    </p>
                                                                </div>
                                                                <div>
                                                                    <p className="text-xs text-muted">Stok akhir</p>
                                                                    <p className="font-semibold text-text">
                                                                        {movement.quantity_after?.toLocaleString('id-ID') ??
                                                                            '—'}
                                                                    </p>
                                                                </div>
                                                            </div>
                                                            <p className="mt-1 text-muted">
                                                                Kondisi: {movement.condition_before || '—'} →{' '}
                                                                {movement.condition_after || '—'}
                                                            </p>
                                                            {(movement.from_location || movement.to_location) && (
                                                                <p className="text-muted">
                                                                    Lokasi: {movement.from_location || '—'} →{' '}
                                                                    {movement.to_location || '—'}
                                                                </p>
                                                            )}
                                                            <p className="text-xs text-muted">
                                                                Oleh {movement.user}
                                                                {movement.notes ? ` · ${movement.notes}` : ''}
                                                            </p>
                                                        </div>
                                                    ))}
                                                </div>
                                            </details>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
