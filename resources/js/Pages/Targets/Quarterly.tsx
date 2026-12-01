import { CardTable, EmptyState, PageHeader } from '@/Components/AppBits';
import {
    Button,
    Card,
    Field,
    Input,
    Modal,
    Select,
    Table,
    TBody,
    TD,
    TH,
    THead,
    TR,
} from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate, formatNumber } from '@/lib/utils';
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';

type Brand = {
    id: number;
    name: string;
};

type QuarterTarget = {
    id: number;
    quarter: number | null;
    name: string;
    start_date: string | null;
    end_date: string | null;
    start_month: number;
    end_month: number;
    target_cups: number;
    actual_cups: number;
    remaining_cups: number;
    percentage: number;
    target_shifts: number;
    actual_shifts: number;
    remaining_shifts: number;
    shift_percentage: number;
    is_manual_rule: boolean;
    is_configured: boolean;
};

type FilterForm = {
    year: number;
    brand: number | null;
};

const MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

function EditTargetModal({
    period,
    brandId,
    brandName,
    year,
    onClose,
}: {
    period: QuarterTarget | null;
    brandId: number | null;
    brandName: string;
    year: number;
    onClose: () => void;
}) {
    const { data, setData, put, processing, errors, reset } = useForm({
        target_cups: String(period?.target_cups ?? 0),
        target_shifts: String(period?.target_shifts ?? 0),
        year,
        quarter: period?.quarter ?? 1,
    });

    useEffect(() => {
        if (period) {
            reset();
            setData({
                target_cups: String(period.target_cups),
                target_shifts: String(period.target_shifts),
                year,
                quarter: period.quarter ?? 1,
            });
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [period, year]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (!period || !brandId) return;

        put(route('quarterly-targets.update', brandId), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Modal
            open={period !== null}
            onClose={onClose}
            size="sm"
            title="Edit Target Kuartal"
            description={
                period
                    ? `Target untuk ${period.name} brand ${brandName}.`
                    : undefined
            }
            footer={
                <>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={onClose}
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        form="edit-quarterly-target-form"
                        variant="primary"
                        size="sm"
                        disabled={processing}
                    >
                        {processing ? 'Menyimpan…' : 'Simpan'}
                    </Button>
                </>
            }
        >
            <form id="edit-quarterly-target-form" onSubmit={submit}>
                <Field label="Target Shift" error={errors.target_shifts}>
                    <Input
                        type="number"
                        min={0}
                        step={1}
                        autoFocus
                        value={data.target_shifts}
                        onChange={(event) =>
                            setData('target_shifts', event.target.value)
                        }
                        aria-invalid={Boolean(errors.target_shifts)}
                    />
                </Field>
                <Field label="Target Cups" error={errors.target_cups}>
                    <Input
                        type="number"
                        min={0}
                        step={1}
                        value={data.target_cups}
                        onChange={(event) =>
                            setData('target_cups', event.target.value)
                        }
                        aria-invalid={Boolean(errors.target_cups)}
                    />
                </Field>
                <p className="text-xs text-muted">
                    Realisasi menghitung satu shift per grup tim FJP Done dan
                    jumlah siswa yang diisi manual sebagai cups. Realisasi saat
                    ini {period ? formatNumber(period.actual_shifts) : 0} shift
                    dan {period ? formatNumber(period.actual_cups) : 0} cups.
                </p>
            </form>
        </Modal>
    );
}

export default function QuarterlyTargets({
    brands,
    brandId,
    filters,
    periods,
}: {
    brands: Brand[];
    brandId: number | null;
    filters: FilterForm;
    periods: QuarterTarget[];
}) {
    const [editing, setEditing] = useState<QuarterTarget | null>(null);
    const brandName = brands.find((brand) => brand.id === brandId)?.name ?? '—';

    const submitFilter = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const selectedBrand = Number(form.get('brand')) || null;

        router.get(
            route('quarterly-targets.index'),
            {
                year: Number(form.get('year')),
                brand: selectedBrand,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const manageQuarters = () => {
        router.get(
            route('fjp.quarterly-targets.index'),
            { brand: brandId, year: filters.year },
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout title="Target Kuartal">
            <Head title="Target Kuartal" />
            <PageHeader
                title="Target Kuartal per Brand"
                subtitle="Satu tim FJP berstatus Done dihitung satu shift; jumlah siswa yang diisi manual mengurangi sisa cups."
            >
                <Button
                    type="button"
                    variant="primary"
                    disabled={!brandId}
                    onClick={manageQuarters}
                >
                    Tambah / Edit Kuartal
                </Button>
            </PageHeader>

            <p className="mb-4 text-sm text-muted">
                Target kuartal adalah nilai tetap. Menghapus FJP berstatus Done
                mengurangi realisasi dan menambah sisa target setelah data dimuat
                ulang.
            </p>

            <Card className="mb-4 p-4">
                <form
                    onSubmit={submitFilter}
                    className="flex flex-col gap-3 sm:flex-row sm:items-end"
                >
                    <Field label="Tahun" className="mb-0 sm:w-40">
                        <Input
                            name="year"
                            type="number"
                            min={2000}
                            max={2100}
                            defaultValue={filters.year}
                            required
                        />
                    </Field>
                    <Field label="Brand" className="mb-0 sm:w-52">
                        <Select
                            name="brand"
                            defaultValue={brandId ?? ''}
                            required
                        >
                            {brands.map((brand) => (
                                <option key={brand.id} value={brand.id}>
                                    {brand.name}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Button type="submit" variant="default">
                        Tampilkan
                    </Button>
                </form>
            </Card>

            <CardTable>
                {brands.length === 0 ? (
                    <EmptyState
                        title="Belum ada brand aktif"
                        description="Aktifkan brand di Data Master untuk mengatur targetnya."
                    />
                ) : periods.length === 0 ? (
                    <EmptyState
                        title="Belum ada kuartal"
                        description={`Tambahkan kuartal untuk ${brandName} tahun ${filters.year}.`}
                    />
                ) : (
                    <Table>
                        <THead>
                            <TR>
                                <TH>Nama Kuartal</TH>
                                <TH className="text-right">Sisa shift / target</TH>
                                <TH className="text-right">Sisa cups / target</TH>
                                <TH className="text-right">Pencapaian</TH>
                                <TH className="w-28" />
                            </TR>
                        </THead>
                        <TBody>
                            {periods.map((period) => {
                                const reached =
                                    period.percentage >= 100 &&
                                    period.target_cups > 0;
                                const dateLabel =
                                    period.start_date && period.end_date
                                        ? `${formatDate(period.start_date)}–${formatDate(period.end_date)}`
                                        : `${MONTHS[period.start_month - 1]}–${MONTHS[period.end_month - 1]}`;

                                return (
                                    <TR key={`${period.is_manual_rule ? 'rule' : 'legacy'}-${period.id}`}>
                                        <TD>
                                            <p className="font-medium text-text">
                                                {period.name}
                                            </p>
                                            <p className="text-xs text-muted">
                                                {brandName} · {filters.year} · {dateLabel}
                                            </p>
                                            {!period.is_configured && (
                                                <p className="text-xs text-muted">
                                                    Menggunakan target default brand
                                                </p>
                                            )}
                                        </TD>
                                        <TD className="text-right font-mono">
                                            {formatNumber(period.remaining_shifts)} / {formatNumber(period.target_shifts)}
                                            <span className="block text-xs text-muted">
                                                {formatNumber(period.actual_shifts)} selesai · {period.target_shifts > 0 ? `${period.shift_percentage.toFixed(1)}%` : '—'}
                                            </span>
                                        </TD>
                                        <TD className="text-right font-mono">
                                            {formatNumber(period.remaining_cups)} / {formatNumber(period.target_cups)}
                                            <span className="block text-xs text-muted">
                                                {formatNumber(period.actual_cups)} sudah tercapai
                                            </span>
                                        </TD>
                                        <TD className="min-w-40">
                                            <div className="flex items-center justify-end gap-2">
                                                <div
                                                    className="h-2 w-20 overflow-hidden rounded-full bg-page"
                                                    role="progressbar"
                                                    aria-label={`Pencapaian ${brandName} ${period.name}`}
                                                    aria-valuenow={period.percentage}
                                                    aria-valuemin={0}
                                                    aria-valuemax={100}
                                                >
                                                    <div
                                                        className={`h-full rounded-full transition-[width] duration-500 ${
                                                            reached
                                                                ? 'bg-success/100'
                                                                : 'bg-primary'
                                                        }`}
                                                        style={{
                                                            width: `${Math.min(period.percentage, 100)}%`,
                                                        }}
                                                    />
                                                </div>
                                                <span className="w-14 text-right text-sm tabular-nums">
                                                    {period.target_cups > 0
                                                        ? `${period.percentage.toFixed(1)}%`
                                                        : '-'}
                                                </span>
                                            </div>
                                        </TD>
                                        <TD className="text-right">
                                            {period.is_manual_rule ? (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={manageQuarters}
                                                >
                                                    <Pencil className="h-3.5 w-3.5" />
                                                    Kelola
                                                </Button>
                                            ) : (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() => setEditing(period)}
                                                >
                                                    <Pencil className="h-3.5 w-3.5" />
                                                    Edit
                                                </Button>
                                            )}
                                        </TD>
                                    </TR>
                                );
                            })}
                        </TBody>
                    </Table>
                )}
            </CardTable>

            <EditTargetModal
                period={editing}
                brandId={brandId}
                brandName={brandName}
                year={filters.year}
                onClose={() => setEditing(null)}
            />
        </AppLayout>
    );
}
