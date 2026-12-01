import { Button, Card, CardContent, Field, Input } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type EquipmentItem = {
    id: number;
    name: string;
    quantity: number;
    condition: string;
    location: string | null;
    movements: EquipmentMovement[];
};

type EquipmentMovement = {
    id: number;
    type: string;
    quantity_before: number | null;
    quantity_after: number | null;
    condition_before: string | null;
    condition_after: string | null;
    from_location: string | null;
    to_location: string | null;
    notes: string | null;
    occurred_at: string;
    user: string;
};

type EquipmentForm = {
    name: string;
    quantity: string;
    condition: string;
    location: string;
    notes: string;
};

const EMPTY_FORM: EquipmentForm = {
    name: '',
    quantity: '',
    condition: '',
    location: '',
    notes: '',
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

export default function KitchenEquipment({ equipment }: { equipment: EquipmentItem[] }) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const form = useForm<EquipmentForm>(EMPTY_FORM);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (editingId) {
            form.put(route('kitchen.equipment.update', editingId), {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset();
                    setEditingId(null);
                },
            });
            return;
        }

        form.post(route('kitchen.equipment.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const edit = (item: EquipmentItem) => {
        setEditingId(item.id);
        form.setData({
            name: item.name,
            quantity: String(item.quantity),
            condition: item.condition,
            location: item.location ?? '',
            notes: '',
        });
    };

    const cancelEdit = () => {
        setEditingId(null);
        form.reset();
        form.clearErrors();
    };

    const remove = (item: EquipmentItem) => {
        if (window.confirm(`Hapus peralatan "${item.name}"?`)) {
            router.delete(route('kitchen.equipment.destroy', item.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AppLayout title="Peralatan">
            <Head title="Peralatan Kitchen" />
            <div className="space-y-5">
                <div>
                    <p className="text-sm font-medium text-primary">Inventaris Kitchen</p>
                    <h1 className="mt-1 text-2xl font-semibold text-text">Peralatan</h1>
                    <p className="mt-1 text-sm text-muted">
                        Catat nama peralatan, jumlah, dan kondisinya secara manual.
                    </p>
                </div>

                <Card>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <Field label="Nama peralatan" required error={form.errors.name}>
                                    <Input
                                        required
                                        maxLength={255}
                                        value={form.data.name}
                                        onChange={(event) => form.setData('name', event.target.value)}
                                        placeholder="Contoh: Blender"
                                    />
                                </Field>
                                <Field label="Jumlah" required error={form.errors.quantity}>
                                    <Input
                                        required
                                        type="number"
                                        min={0}
                                        value={form.data.quantity}
                                        onChange={(event) => form.setData('quantity', event.target.value)}
                                        placeholder="0"
                                    />
                                </Field>
                                <Field label="Kondisi" required error={form.errors.condition}>
                                    <Input
                                        required
                                        maxLength={120}
                                        value={form.data.condition}
                                        onChange={(event) => form.setData('condition', event.target.value)}
                                        placeholder="Baik, perlu perbaikan, rusak..."
                                    />
                                </Field>
                                <Field label="Lokasi penyimpanan" error={form.errors.location}>
                                    <Input
                                        maxLength={255}
                                        value={form.data.location}
                                        onChange={(event) => form.setData('location', event.target.value)}
                                        placeholder="Contoh: Gudang Kitchen"
                                    />
                                </Field>
                                <Field label="Catatan perubahan" error={form.errors.notes}>
                                    <Input
                                        maxLength={1000}
                                        value={form.data.notes}
                                        onChange={(event) => form.setData('notes', event.target.value)}
                                        placeholder="Contoh: tambahan stok atau dipindahkan ke venue"
                                    />
                                </Field>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing
                                        ? 'Menyimpan...'
                                        : editingId
                                          ? 'Simpan perubahan'
                                          : 'Tambah peralatan'}
                                </Button>
                                {editingId && (
                                    <Button type="button" variant="outline" onClick={cancelEdit}>
                                        Batal
                                    </Button>
                                )}
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    {equipment.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted">
                                Belum ada peralatan. Tambahkan data melalui formulir di atas.
                            </CardContent>
                        </Card>
                    ) : (
                        equipment.map((item) => (
                            <Card key={item.id}>
                                <CardContent className="flex flex-wrap items-center justify-between gap-4">
                                    <div className="grid min-w-0 flex-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
                                            <p className="font-medium text-text">{item.location || 'Belum ditentukan'}</p>
                                        </div>
                                    </div>
                                    <div className="flex gap-2">
                                        <Button type="button" size="sm" variant="outline" onClick={() => edit(item)}>
                                            Ubah
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="destructive"
                                            onClick={() => remove(item)}
                                        >
                                            Hapus
                                        </Button>
                                    </div>
                                    {item.movements.length > 0 && (
                                        <details className="w-full border-t border-border pt-3">
                                            <summary className="cursor-pointer text-sm font-medium text-primary">
                                                Riwayat stok dan perpindahan ({item.movements.length})
                                            </summary>
                                            <div className="mt-3 space-y-3">
                                                {item.movements.map((movement) => (
                                                    <div
                                                        key={movement.id}
                                                        className="rounded-lg bg-page p-3 text-sm"
                                                    >
                                                        <div className="flex flex-wrap justify-between gap-2">
                                                            <p className="font-medium text-text">
                                                                {MOVEMENT_LABELS[movement.type] || 'Perubahan inventaris'}
                                                            </p>
                                                            <p className="text-muted">
                                                                {new Date(movement.occurred_at).toLocaleString('id-ID')}
                                                            </p>
                                                        </div>
                                                        <div className="mt-2 grid grid-cols-2 gap-3">
                                                            <div>
                                                                <p className="text-xs text-muted">Stok awal</p>
                                                                <p className="font-semibold text-text">
                                                                    {movement.quantity_before?.toLocaleString('id-ID') ?? '—'}
                                                                </p>
                                                            </div>
                                                            <div>
                                                                <p className="text-xs text-muted">Stok akhir</p>
                                                                <p className="font-semibold text-text">
                                                                    {movement.quantity_after?.toLocaleString('id-ID') ?? '—'}
                                                                </p>
                                                            </div>
                                                        </div>
                                                        <p className="mt-1 text-muted">
                                                            Kondisi: {movement.condition_before || '—'} →{' '}
                                                            {movement.condition_after || '—'}
                                                        </p>
                                                        {(movement.from_location || movement.to_location) && (
                                                            <p className="text-muted">
                                                                Lokasi: {movement.from_location || '—'} → {movement.to_location || '—'}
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
                        ))
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
