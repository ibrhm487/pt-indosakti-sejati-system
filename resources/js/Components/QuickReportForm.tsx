import { Button, Field, Input, Select, Textarea } from '@/Components/ui';
import { InertiaFormProps } from '@inertiajs/react';
import {
    BarChart3,
    Copy,
    Check,
    MessageCircle,
    PenLine,
    Plus,
    ShoppingCart,
    Trash2,
    Users,
} from 'lucide-react';
import { ReactNode, useState } from 'react';

export type QuickReportVariant = 'school' | 'instore' | 'general';

export type QuickReportEventOption = {
    id: number;
    event_name: string;
    event_date: string | null;
    activity_date: string | null;
    activity_start_time: string | null;
    activity_end_time: string | null;
    sampling_target: number | null;
    brand: string | null;
    venue: string | null;
    city: string | null;
    event_type_slug: string | null;
    event_type_name: string | null;
    variant: QuickReportVariant;
};

export type QuickReportFormData = {
    entry_mode: 'manual';
    manual_event_name: string;
    manual_brand: string;
    manual_venue: string;
    manual_city: string;
    manual_variant: QuickReportVariant;
    activity_date: string;
    activity_start_time: string;
    activity_end_time: string;
    sampling_target: string;
    sampling_actual: string;
    channel: string;
    consumer_count: string;
    non_consumer_count: string;
    switching_target: string;
    switching_actual: string;
    barcode_scans: string;
    school_student_count: string;
    school_teacher_count: string;
    school_male_student_count: string;
    school_female_student_count: string;
    school_milo_sachet_count: string;
    school_milo_uht_count: string;
    school_venues: QuickReportSchoolVenue[];
    selling_target: string;
    selling_actual: string;
    booth_package_1: string;
    booth_package_2: string;
    booth_package_3: string;
    store_package_1: string;
    store_package_2: string;
    store_package_3: string;
    learning: string;
    team_members: { name: string; position: string }[];
};

export type QuickReportSchoolVenue = {
    venue_name: string;
    city: string;
    sampling_target: string;
    sampling_actual: string;
    student_count: string;
    teacher_count: string;
    male_student_count: string;
    female_student_count: string;
    milo_sachet_count: string;
    milo_uht_count: string;
};

const blankSchoolVenue = (): QuickReportSchoolVenue => ({
    venue_name: '', city: '', sampling_target: '', sampling_actual: '',
    student_count: '', teacher_count: '', male_student_count: '',
    female_student_count: '', milo_sachet_count: '', milo_uht_count: '',
});

export const EMPTY_QUICK_REPORT_FORM: QuickReportFormData = {
    entry_mode: 'manual',
    manual_event_name: '',
    manual_brand: '',
    manual_venue: '',
    manual_city: '',
    manual_variant: 'general',
    activity_date: '',
    activity_start_time: '',
    activity_end_time: '',
    sampling_target: '',
    sampling_actual: '',
    channel: '',
    consumer_count: '',
    non_consumer_count: '',
    switching_target: '',
    switching_actual: '',
    barcode_scans: '',
    school_student_count: '',
    school_teacher_count: '',
    school_male_student_count: '',
    school_female_student_count: '',
    school_milo_sachet_count: '',
    school_milo_uht_count: '',
    school_venues: [blankSchoolVenue()],
    selling_target: '',
    selling_actual: '',
    booth_package_1: '',
    booth_package_2: '',
    booth_package_3: '',
    store_package_1: '',
    store_package_2: '',
    store_package_3: '',
    learning: '',
    team_members: [{ name: '', position: '' }],
};

const variantLabel = (variant: QuickReportVariant): string => {
    if (variant === 'school') return 'School Sampling';
    if (variant === 'instore') return 'InStore';

    return 'Quick Report';
};

const formatRupiah = (value: string): string =>
    `Rp ${new Intl.NumberFormat('id-ID').format(Number(value) || 0)}`;

const formatSchoolDate = (value: string): string => {
    if (!value) {
        return '-';
    }

    const date = new Date(`${value}T00:00:00`);

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        weekday: 'long',
    })
        .format(date)
        .toUpperCase();
};

export const buildQuickReportMessage = (
    event: QuickReportEventOption | undefined,
    data: QuickReportFormData,
): string => {
    if (!event) {
        return '';
    }

    if (event.variant === 'school') {
        const venues = data.school_venues.length > 0 ? data.school_venues : [{
            ...blankSchoolVenue(), venue_name: event.venue || event.event_name, city: event.city || '',
            sampling_target: data.sampling_target, sampling_actual: data.sampling_actual,
            student_count: data.school_student_count, teacher_count: data.school_teacher_count,
            male_student_count: data.school_male_student_count, female_student_count: data.school_female_student_count,
            milo_sachet_count: data.school_milo_sachet_count, milo_uht_count: data.school_milo_uht_count,
        }];
        const lines = [
            `*${(event.brand ?? 'MILO').toUpperCase()} SCHOOL*`,
            `*${formatSchoolDate(data.activity_date || event.activity_date || event.event_date || '')}*`,
        ];
        venues.forEach((venue, index) => {
            lines.push(
                '', `${index + 1}.`, `Venue* ${index + 1} : ${venue.venue_name || '-'}`,
                `Kota : ${venue.city || '-'}`, '', 'KPI', 'Sampling',
                `- Target : ${venue.sampling_target || '-'}`,
                `- Actual : ${venue.sampling_actual || '-'}`,
                `- Jumlah Siswa : ${venue.student_count || '-'}`,
                `- Jumlah Guru  : ${venue.teacher_count || '-'}`,
                `- Jumlah siswa laki laki: ${venue.male_student_count || '-'}`,
                `- Jumlah siswa perempuan: ${venue.female_student_count || '-'}`,
                '', 'Selling',
                `* ${event.brand ?? 'MILO'} 3IN1 SACHET : ${venue.milo_sachet_count || '-'} SACHET`,
                `* ${event.brand ?? 'MILO'} UHT : ${venue.milo_uht_count || '-'}`,
            );
        });
        lines.push('', 'Learning:', data.learning || '-');
        return lines.join('\n');
    }

    const date = data.activity_date || event.activity_date || event.event_date || '';

    if (event.variant === 'instore') {
        return [
            `*IN STORE ${(data.channel || `${event.brand ?? 'MILO'} 3 IN 1`).toUpperCase()}*`,
            `Channel : ${data.channel || `${event.brand ?? 'MILO'} 3 IN 1`}`,
            `Hari/Tanggal : ${formatSchoolDate(date)}`,
            `Venue : ${event.venue ?? '-'}`,
            `Kota : ${event.city ?? '-'}`,
            '',
            'KPI',
            '*Sampling',
            `* Target : ${data.sampling_target || 0}`,
            `* Actual : ${data.sampling_actual || 0}`,
            `* Konsumen : ${data.consumer_count || '-'}`,
            `* Non Konsumen : ${data.non_consumer_count || '-'}`,
            '',
            '*Switching',
            `* Target : ${data.switching_target || 0}`,
            `* Actual : ${data.switching_actual || 0}`,
            '',
            `* Scan Barcode/1st party data : ${data.barcode_scans || 0}`,
            '',
            '*Selling IDR',
            `* Target : ${formatRupiah(data.selling_target)}`,
            `* Actual : ${formatRupiah(data.selling_actual)}`,
            '',
            'Learning:',
            data.learning || '-',
        ].join('\n');
    }

    const lines = [
        '*QUICK REPORT*',
        `*${event.event_name.toUpperCase()}*`,
        '',
        `Hari : ${date ? formatSchoolDate(date).split(', ')[0] : '-'}`,
        `Tgl : ${date ? formatSchoolDate(date).split(', ').slice(1).join(', ') : '-'}`,
        `Venue : ${event.venue ?? '-'}`,
        `Kota : ${event.city ?? '-'}`,
        '',
        'KPI',
        'Sampling',
        `Target : ${data.sampling_target || 0}`,
        `Actual : ${data.sampling_actual || 0}`,
        '',
        'Selling',
        `Target : ${formatRupiah(data.selling_target)}`,
        `Actual : ${formatRupiah(data.selling_actual)}`,
    ];

    if (event.variant === 'general') {
        lines.push(
            '',
            'Selling Booth',
            `- Paket 1 Renceng : ${data.booth_package_1 || '-'} Pcs`,
            `- Paket 2 Renceng : ${data.booth_package_2 || '-'} Pcs`,
            `- Paket 3 Renceng : ${data.booth_package_3 || '-'} Pcs`,
        );
    }

    lines.push(
        '',
        'Selling Toko',
        `- Paket 1 Renceng : ${data.store_package_1 || '-'} Pcs`,
        `- Paket 2 Renceng : ${data.store_package_2 || '-'} Pcs`,
        `- Paket 3 Renceng : ${data.store_package_3 || '-'} Pcs`,
    );

    lines.push('', 'Learning:', data.learning || '-');

    return lines.join('\n');
};

function Section({
    icon,
    title,
    children,
}: {
    icon: ReactNode;
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-3">
            <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted">
                <span className="flex h-6 w-6 items-center justify-center rounded-lg bg-page text-muted">
                    {icon}
                </span>
                {title}
            </div>
            {children}
        </div>
    );
}

function NumberField({
    label,
    value,
    error,
    onChange,
    prefix,
}: {
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
    prefix?: string;
}) {
    return (
        <Field label={label} error={error}>
            <div className="relative">
                {prefix && (
                    <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted">
                        {prefix}
                    </span>
                )}
                <Input
                    type="number"
                    min={0}
                    step={prefix === 'Rp' ? 1000 : 1}
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    className={prefix ? 'pl-10' : undefined}
                />
            </div>
        </Field>
    );
}

export default function QuickReportForm({
    form,
}: {
    form: InertiaFormProps<QuickReportFormData>;
}) {
    const { data, setData, errors } = form;
    const [copied, setCopied] = useState(false);
    const selectedEvent = {
            id: 0,
            event_name: data.manual_event_name || 'Nama kegiatan',
            event_date: data.activity_date || null,
            activity_date: data.activity_date || null,
            activity_start_time: data.activity_start_time || null,
            activity_end_time: data.activity_end_time || null,
            sampling_target: null,
            brand: data.manual_brand || null,
            venue: data.manual_venue || null,
            city: data.manual_city || null,
            event_type_slug: data.manual_variant,
            event_type_name: data.manual_variant,
            variant: data.manual_variant,
        } satisfies QuickReportEventOption;
    const message = buildQuickReportMessage(selectedEvent, data);
    return (
        <div className="space-y-6">
            <Section icon={<PenLine className="h-3.5 w-3.5" />} title="Informasi Event">
                <Field label="Nama kegiatan" required error={errors.manual_event_name}>
                    <Input required maxLength={180} value={data.manual_event_name} onChange={(e) => setData('manual_event_name', e.target.value)} placeholder="Contoh: MILO PESTA PASAR" />
                </Field>
                <Field label="Jenis kegiatan" required error={errors.manual_variant}>
                    <Select required value={data.manual_variant} onChange={(e) => setData('manual_variant', e.target.value as QuickReportVariant)}>
                        <option value="school">Reguler (School)</option>
                        <option value="instore">In Store</option>
                        <option value="general">Non Reguler / Pesta Pasar</option>
                    </Select>
                </Field>
                <Field label="Brand" error={errors.manual_brand}>
                    <Input maxLength={120} value={data.manual_brand} onChange={(e) => setData('manual_brand', e.target.value)} placeholder="Contoh: MILO" />
                </Field>
                {data.manual_variant !== 'school' && <>
                    <Field label="Venue" required error={errors.manual_venue}>
                        <Input required maxLength={255} value={data.manual_venue} onChange={(e) => setData('manual_venue', e.target.value)} placeholder="Nama venue" />
                    </Field>
                    <Field label="Kota" required error={errors.manual_city}>
                        <Input required maxLength={120} value={data.manual_city} onChange={(e) => setData('manual_city', e.target.value)} placeholder="Nama kota" />
                    </Field>
                </>}
                <div className="rounded-xl bg-page/60 p-3 text-xs text-muted">
                    <span className="inline-flex rounded-full bg-primary/10 px-2 py-0.5 font-semibold uppercase tracking-wide text-primary">Template {variantLabel(selectedEvent.variant)}</span>
                    <p className="mt-2">Isi laporan secara manual. Susunan form dan preview mengikuti jenis kegiatan yang dipilih.</p>
                </div>
                {selectedEvent?.variant === 'instore' && (
                    <Field label="Channel" error={errors.channel}>
                        <Input
                            value={data.channel}
                            maxLength={120}
                            onChange={(e) => setData('channel', e.target.value)}
                            placeholder="Contoh: MILO 3 IN 1"
                        />
                    </Field>
                )}
            </Section>

            <Section icon={<Users className="h-3.5 w-3.5" />} title="Anggota Tim">
                <p className="text-xs text-muted">
                    Masukkan nama dan jabatan setiap anggota yang ikut dalam kegiatan ini.
                </p>
                <div className="space-y-2">
                    {data.team_members.map((member, index) => (
                        <div key={index} className="flex items-end gap-2">
                            <div className="grid flex-1 gap-2 sm:grid-cols-2">
                                <Field
                                    label={`Nama anggota ${index + 1}`}
                                    required
                                    error={errors[`team_members.${index}.name`]}
                                >
                                    <Input
                                        required
                                        maxLength={255}
                                        value={member.name}
                                        onChange={(event) => setData('team_members', data.team_members.map((current, memberIndex) =>
                                            memberIndex === index ? { ...current, name: event.target.value } : current,
                                        ))}
                                        placeholder="Nama anggota tim"
                                    />
                                </Field>
                                <Field
                                    label="Jabatan"
                                    required
                                    error={errors[`team_members.${index}.position`]}
                                >
                                    <Select
                                        required
                                        value={member.position}
                                        onChange={(event) => setData('team_members', data.team_members.map((current, memberIndex) =>
                                            memberIndex === index ? { ...current, position: event.target.value } : current,
                                        ))}
                                    >
                                        <option value="">Pilih jabatan</option>
                                        <option value="TL">TL</option>
                                        <option value="SPG">SPG</option>
                                        <option value="CREW">CREW</option>
                                    </Select>
                                </Field>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                aria-label={`Hapus anggota ${index + 1}`}
                                disabled={data.team_members.length <= 1}
                                onClick={() => setData('team_members', data.team_members.filter((_, memberIndex) => memberIndex !== index))}
                            >
                                <Trash2 className="h-4 w-4" />
                            </Button>
                        </div>
                    ))}
                </div>
                {errors.team_members && <p className="text-xs text-danger">{errors.team_members}</p>}
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setData('team_members', [...data.team_members, { name: '', position: '' }])}
                >
                    <Plus className="h-4 w-4" />
                    Tambah anggota tim
                </Button>
            </Section>

            {selectedEvent?.variant === 'school' && (
                <Section icon={<BarChart3 className="h-3.5 w-3.5" />} title="Venue Sekolah & KPI per Venue">
                    <p className="text-xs text-muted">Tambahkan satu baris untuk setiap sekolah dalam tim ini. KPI dan penjualan disimpan terpisah untuk tiap sekolah.</p>
                    <div className="space-y-4">
                        {data.school_venues.map((venue, index) => (
                            <div key={index} className="space-y-3 rounded-xl border border-border p-4">
                                <div className="flex items-center justify-between">
                                    <h3 className="text-sm font-semibold text-text">Venue {index + 1}</h3>
                                    {data.school_venues.length > 1 && <Button type="button" size="sm" variant="outline" onClick={() => setData('school_venues', data.school_venues.filter((_, row) => row !== index))}><Trash2 className="h-4 w-4" /> Hapus</Button>}
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <Field label="Nama sekolah / venue" required error={errors[`school_venues.${index}.venue_name`]}><Input required maxLength={255} value={venue.venue_name} onChange={(e) => setData('school_venues', data.school_venues.map((row, i) => i === index ? { ...row, venue_name: e.target.value } : row))} placeholder="Contoh: SDN JATIMELATI 1" /></Field>
                                    <Field label="Kota" required error={errors[`school_venues.${index}.city`]}><Input required maxLength={120} value={venue.city} onChange={(e) => setData('school_venues', data.school_venues.map((row, i) => i === index ? { ...row, city: e.target.value } : row))} placeholder="Contoh: BEKASI" /></Field>
                                    {([
                                        ['sampling_target', 'Target Sampling'], ['sampling_actual', 'Actual Sampling'],
                                        ['student_count', 'Jumlah Siswa'], ['teacher_count', 'Jumlah Guru'],
                                        ['male_student_count', 'Jumlah siswa laki laki'], ['female_student_count', 'Jumlah siswa perempuan'],
                                        ['milo_sachet_count', 'MILO 3IN1 Sachet'], ['milo_uht_count', 'MILO UHT'],
                                    ] as const).map(([key, label]) => <NumberField key={key} label={label} value={venue[key]} error={errors[`school_venues.${index}.${key}`]} onChange={(value) => setData('school_venues', data.school_venues.map((row, i) => i === index ? { ...row, [key]: value } : row))} />)}
                                </div>
                            </div>
                        ))}
                    </div>
                    <Button type="button" variant="outline" onClick={() => setData('school_venues', [...data.school_venues, blankSchoolVenue()])}><Plus className="h-4 w-4" /> Tambah venue / sekolah</Button>
                </Section>
            )}

            {selectedEvent?.variant === 'instore' && (
                <Section icon={<BarChart3 className="h-3.5 w-3.5" />} title="Konsumen, Switching & Barcode">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <NumberField label="Jumlah Konsumen" value={data.consumer_count} error={errors.consumer_count} onChange={(value) => setData('consumer_count', value)} />
                        <NumberField label="Jumlah Non Konsumen" value={data.non_consumer_count} error={errors.non_consumer_count} onChange={(value) => setData('non_consumer_count', value)} />
                        <NumberField label="Target Switching" value={data.switching_target} error={errors.switching_target} onChange={(value) => setData('switching_target', value)} />
                        <NumberField label="Actual Switching" value={data.switching_actual} error={errors.switching_actual} onChange={(value) => setData('switching_actual', value)} />
                        <NumberField label="Scan Barcode / 1st party data" value={data.barcode_scans} error={errors.barcode_scans} onChange={(value) => setData('barcode_scans', value)} />
                    </div>
                </Section>
            )}

            <Section icon={<PenLine className="h-3.5 w-3.5" />} title="Jadwal & Absensi">
                <p className="text-xs text-muted">
                    Isi tanggal kegiatan secara manual. Jam kegiatan bersifat opsional.
                </p>
                <div className="grid gap-4 sm:grid-cols-3">
                    <Field label="Tanggal Kegiatan" required={data.entry_mode === 'manual'} error={errors.activity_date}>
                        <Input
                            type="date"
                            required={data.entry_mode === 'manual'}
                            value={data.activity_date}
                            onChange={(e) => setData('activity_date', e.target.value)}
                        />
                    </Field>
                    <Field label="Jam Mulai" error={errors.activity_start_time}>
                        <Input
                            type="time"
                            value={data.activity_start_time}
                            onChange={(e) => setData('activity_start_time', e.target.value)}
                        />
                    </Field>
                    <Field label="Jam Selesai" error={errors.activity_end_time}>
                        <Input
                            type="time"
                            value={data.activity_end_time}
                            onChange={(e) => setData('activity_end_time', e.target.value)}
                        />
                    </Field>
                </div>
            </Section>

            {selectedEvent?.variant !== 'school' && <Section icon={<BarChart3 className="h-3.5 w-3.5" />} title="KPI Sampling">
                <div className="grid gap-4 sm:grid-cols-2">
                    <NumberField
                        label="Target"
                        value={data.sampling_target}
                        error={errors.sampling_target}
                        onChange={(value) => setData('sampling_target', value)}
                    />
                    <NumberField
                        label="Actual"
                        value={data.sampling_actual}
                        error={errors.sampling_actual}
                        onChange={(value) => setData('sampling_actual', value)}
                    />
                </div>
                <p className="text-xs text-muted">
                    Target terisi otomatis dari Jumlah Siswa versi Sekolah pada FJP dan dapat
                    disesuaikan sebelum dikirim.
                </p>
            </Section>}

            {selectedEvent?.variant !== 'school' && (
                <Section icon={<ShoppingCart className="h-3.5 w-3.5" />} title="KPI Selling">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <NumberField
                            label="Target"
                            prefix="Rp"
                            value={data.selling_target}
                            error={errors.selling_target}
                            onChange={(value) => setData('selling_target', value)}
                        />
                        <NumberField
                            label="Actual"
                            prefix="Rp"
                            value={data.selling_actual}
                            error={errors.selling_actual}
                            onChange={(value) => setData('selling_actual', value)}
                        />
                    </div>
                </Section>
            )}

            {selectedEvent?.variant !== 'instore' && selectedEvent?.variant !== 'school' && (
                <Section
                    icon={<ShoppingCart className="h-3.5 w-3.5" />}
                    title="Selling Booth (Pcs)"
                >
                    <div className="grid gap-4 sm:grid-cols-3">
                        <NumberField
                            label="Paket 1 Renceng"
                            value={data.booth_package_1}
                            error={errors.booth_package_1}
                            onChange={(value) => setData('booth_package_1', value)}
                        />
                        <NumberField
                            label="Paket 2 Renceng"
                            value={data.booth_package_2}
                            error={errors.booth_package_2}
                            onChange={(value) => setData('booth_package_2', value)}
                        />
                        <NumberField
                            label="Paket 3 Renceng"
                            value={data.booth_package_3}
                            error={errors.booth_package_3}
                            onChange={(value) => setData('booth_package_3', value)}
                        />
                    </div>
                </Section>
            )}

            {selectedEvent?.variant !== 'school' && (
                <Section
                    icon={<ShoppingCart className="h-3.5 w-3.5" />}
                    title="Selling Toko (Pcs)"
                >
                    <div className="grid gap-4 sm:grid-cols-3">
                        <NumberField
                            label="Paket 1 Renceng"
                            value={data.store_package_1}
                            error={errors.store_package_1}
                            onChange={(value) => setData('store_package_1', value)}
                        />
                        <NumberField
                            label="Paket 2 Renceng"
                            value={data.store_package_2}
                            error={errors.store_package_2}
                            onChange={(value) => setData('store_package_2', value)}
                        />
                        <NumberField
                            label="Paket 3 Renceng"
                            value={data.store_package_3}
                            error={errors.store_package_3}
                            onChange={(value) => setData('store_package_3', value)}
                        />
                    </div>
                </Section>
            )}

            <Section icon={<PenLine className="h-3.5 w-3.5" />} title="Learning">
                <Field label="Pembelajaran lapangan" error={errors.learning}>
                    <Textarea
                        rows={4}
                        maxLength={3000}
                        value={data.learning}
                        onChange={(e) => setData('learning', e.target.value)}
                        placeholder="Contoh: pengunjung pasar kebanyakan pedagang, pasar ramai pada malam hari."
                    />
                </Field>
            </Section>

            <Section
                icon={<MessageCircle className="h-3.5 w-3.5" />}
                title="Preview WhatsApp"
            >
                <div className="rounded-xl border border-border bg-page/60 p-3">
                    <pre className="max-h-72 overflow-auto whitespace-pre-wrap font-sans text-sm text-text">
                        {message || 'Pilih event untuk melihat preview pesan.'}
                    </pre>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={!message}
                    onClick={async () => {
                        await navigator.clipboard.writeText(message);
                        setCopied(true);
                        window.setTimeout(() => setCopied(false), 2000);
                    }}
                >
                    {copied ? (
                        <Check className="h-4 w-4" />
                    ) : (
                        <Copy className="h-4 w-4" />
                    )}
                    {copied ? 'Tersalin' : 'Salin Pesan'}
                </Button>
            </Section>

        </div>
    );
}
