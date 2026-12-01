import { ConfirmButton, EmptyState, PageHeader } from '@/Components/AppBits';
import {
    Button,
    Card,
    CardHeader,
    CardTitle,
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
import { formatDate, formatNumber } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { CalendarPlus, Pencil, Trash2 } from 'lucide-react';
import { FormEvent, ReactNode, useEffect, useState } from 'react';

type Brand = {
    id: number;
    name: string;
};

type Rule = {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    target_cups: number;
    target_shifts: number;
};

type RuleFormData = {
    brand_id: number | null;
    year: number;
    name: string;
    start_date: string;
    end_date: string;
    target_cups: string;
    target_shifts: string;
};

function RuleModal({
    open,
    onClose,
    brandId,
    year,
    rule,
    storeRoute,
    updateRoute,
}: {
    open: boolean;
    onClose: () => void;
    brandId: number | null;
    year: number;
    rule: Rule | null;
    storeRoute: string;
    updateRoute: string;
}) {
    const { data, setData, post, put, processing, errors, reset } =
        useForm<RuleFormData>({
            brand_id: brandId,
            year,
            name: '',
            start_date: `${year}-01-01`,
            end_date: `${year}-03-31`,
            target_cups: '0',
            target_shifts: '0',
        });

    useEffect(() => {
        if (!open) return;

        reset();
        setData({
            brand_id: brandId,
            year,
            name: rule?.name ?? '',
            start_date: rule?.start_date ?? `${year}-01-01`,
            end_date: rule?.end_date ?? `${year}-03-31`,
            target_cups: String(rule?.target_cups ?? 0),
            target_shifts: String(rule?.target_shifts ?? 0),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, brandId, year, rule]);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: onClose,
        };

        if (rule) {
            put(route(updateRoute, rule.id), options);
            return;
        }

        post(route(storeRoute), options);
    };

    return (
        <Modal
            open={open}
            onClose={onClose}
            size="md"
            title={rule ? 'Edit Aturan Kuartal' : 'Tambah Aturan Kuartal'}
            description="Masukkan nama kuartal, tanggal mulai dan akhir, serta target shift dan cups. Tanggal kuartal dalam brand dan tahun yang sama tidak boleh bertumpang tindih."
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
                        form="quarterly-target-rule-form"
                        variant="primary"
                        size="sm"
                        disabled={processing || !brandId}
                    >
                        {processing ? 'Menyimpan…' : 'Simpan Aturan'}
                    </Button>
                </>
            }
        >
            <form id="quarterly-target-rule-form" onSubmit={submit}>
                <Field label="Nama Kuartal" error={errors.name} required>
                    <Input
                        autoFocus
                        maxLength={80}
                        required
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        aria-invalid={Boolean(errors.name)}
                    />
                </Field>
                <div className="grid gap-3 sm:grid-cols-2">
                    <Field label="Tanggal Mulai" error={errors.start_date} required>
                        <Input
                            type="date"
                            required
                            value={data.start_date}
                            onChange={(event) =>
                                setData('start_date', event.target.value)
                            }
                            aria-invalid={Boolean(errors.start_date)}
                        />
                    </Field>
                    <Field label="Tanggal Akhir" error={errors.end_date} required>
                        <Input
                            type="date"
                            required
                            value={data.end_date}
                            onChange={(event) =>
                                setData('end_date', event.target.value)
                            }
                            aria-invalid={Boolean(errors.end_date)}
                        />
                    </Field>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <Field label="Target Shift" error={errors.target_shifts} required>
                        <Input
                            type="number"
                            min={0}
                            step={1}
                            required
                            value={data.target_shifts}
                            onChange={(event) =>
                                setData('target_shifts', event.target.value)
                            }
                            aria-invalid={Boolean(errors.target_shifts)}
                        />
                    </Field>
                    <Field label="Target Cups" error={errors.target_cups} required>
                        <Input
                            type="number"
                            min={0}
                            step={1}
                            required
                            value={data.target_cups}
                            onChange={(event) =>
                                setData('target_cups', event.target.value)
                            }
                            aria-invalid={Boolean(errors.target_cups)}
                        />
                    </Field>
                </div>
                {!brandId && (
                    <p className="text-xs text-warning">
                        Pilih brand terlebih dahulu sebelum menyimpan aturan.
                    </p>
                )}
            </form>
        </Modal>
    );
}

export default function QuarterlyTargetsEditor({
    title,
    subtitle,
    brands,
    brandId,
    year,
    rules,
    indexRoute,
    storeRoute,
    updateRoute,
    destroyRoute,
    headerActions,
}: {
    title: string;
    subtitle?: string;
    brands: Brand[];
    brandId: number | null;
    year: number;
    rules: Rule[];
    indexRoute: string;
    storeRoute: string;
    updateRoute: string;
    destroyRoute: string;
    headerActions?: ReactNode;
}) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingRule, setEditingRule] = useState<Rule | null>(null);
    const [yearInput, setYearInput] = useState(String(year));
    const brandName = brands.find((brand) => brand.id === brandId)?.name ?? '—';

    useEffect(() => {
        setYearInput(String(year));
    }, [year]);

    const navigate = (params: { brand?: number | null; year?: number }) => {
        router.get(
            route(indexRoute),
            {
                brand: params.brand ?? brandId,
                year: params.year ?? year,
            },
            { preserveScroll: true },
        );
    };

    const applyYear = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const selectedYear = Number(yearInput);

        if (Number.isInteger(selectedYear) && selectedYear >= 2020 && selectedYear <= 2100) {
            navigate({ year: selectedYear });
        }
    };

    const closeModal = () => {
        setModalOpen(false);
        setEditingRule(null);
    };

    return (
        <>
            <PageHeader title={title} subtitle={subtitle}>
                <Select
                    value={brandId ?? ''}
                    onChange={(event) =>
                        navigate({ brand: Number(event.target.value) || null })
                    }
                    aria-label="Pilih brand"
                    className="w-auto min-w-40"
                >
                    {brands.map((brand) => (
                        <option key={brand.id} value={brand.id}>
                            {brand.name}
                        </option>
                    ))}
                    {brands.length === 0 && (
                        <option value="">Belum ada brand aktif</option>
                    )}
                </Select>
                <form onSubmit={applyYear} className="flex items-end gap-2">
                    <Field label="Tahun" className="mb-0 w-28">
                        <Input
                            type="number"
                            min={2020}
                            max={2100}
                            step={1}
                            required
                            value={yearInput}
                            onChange={(event) => setYearInput(event.target.value)}
                            aria-label="Tahun aturan"
                        />
                    </Field>
                    <Button type="submit" variant="outline" size="sm">
                        Terapkan
                    </Button>
                </form>
                {headerActions}
            </PageHeader>

            <Card>
                <CardHeader className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle>Aturan Kuartal Manual</CardTitle>
                        <p className="mt-0.5 text-xs text-muted">
                            {brandName} · {year} · {rules.length} periode
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="primary"
                        size="sm"
                        disabled={!brandId || brands.length === 0}
                        onClick={() => {
                            setEditingRule(null);
                            setModalOpen(true);
                        }}
                    >
                        <CalendarPlus className="h-3.5 w-3.5" />
                        Tambah Aturan
                    </Button>
                </CardHeader>

                {brands.length === 0 ? (
                    <EmptyState
                        title="Belum ada brand aktif"
                        description="Aktifkan brand di Data Master untuk mengatur targetnya."
                    />
                ) : rules.length === 0 ? (
                    <EmptyState
                        title="Belum ada aturan untuk tahun ini"
                        description="Tambahkan periode kuartal dengan tanggal serta target shift dan cups secara manual."
                    />
                ) : (
                    <Table>
                        <THead>
                            <TR>
                                <TH>Nama Kuartal</TH>
                                <TH>Tanggal Mulai</TH>
                                <TH>Tanggal Akhir</TH>
                                <TH className="text-right">Target Shift</TH>
                                <TH className="text-right">Target Cups</TH>
                                <TH className="w-28" />
                            </TR>
                        </THead>
                        <TBody>
                            {rules.map((rule) => (
                                <TR key={rule.id}>
                                    <TD className="font-medium text-text">
                                        {rule.name}
                                    </TD>
                                    <TD className="text-muted">
                                        {formatDate(rule.start_date)}
                                    </TD>
                                    <TD className="text-muted">
                                        {formatDate(rule.end_date)}
                                    </TD>
                                    <TD className="text-right font-mono text-text">
                                        {formatNumber(rule.target_shifts)}
                                    </TD>
                                    <TD className="text-right font-mono text-text">
                                        {formatNumber(rule.target_cups)}
                                    </TD>
                                    <TD>
                                        <div className="flex justify-end gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Edit ${rule.name}`}
                                                onClick={() => {
                                                    setEditingRule(rule);
                                                    setModalOpen(true);
                                                }}
                                            >
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <ConfirmButton
                                                variant="ghost"
                                                size="icon"
                                                title="Hapus aturan kuartal"
                                                description={`Hapus aturan "${rule.name}"? Data target yang sudah dihapus tidak dapat dipulihkan.`}
                                                onConfirm={() =>
                                                    router.delete(
                                                        route(destroyRoute, rule.id),
                                                        { preserveScroll: true },
                                                    )
                                                }
                                            >
                                                <Trash2
                                                    className="h-4 w-4 text-danger"
                                                    aria-hidden
                                                />
                                                <span className="sr-only">
                                                    Hapus {rule.name}
                                                </span>
                                            </ConfirmButton>
                                        </div>
                                    </TD>
                                </TR>
                            ))}
                        </TBody>
                    </Table>
                )}
            </Card>

            <RuleModal
                open={modalOpen}
                onClose={closeModal}
                brandId={brandId}
                year={year}
                rule={editingRule}
                storeRoute={storeRoute}
                updateRoute={updateRoute}
            />
        </>
    );
}
