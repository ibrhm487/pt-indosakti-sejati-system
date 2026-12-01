import { EmptyState, FilterCard, PageHeader } from '@/Components/AppBits';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    ChartCard,
    Input,
    Select,
    StatCard,
    StatusBadge,
    Table,
    TBody,
    TD,
    TH,
    THead,
    TR,
} from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { cn, formatDate, formatNumber } from '@/lib/utils';
import { Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    ClipboardCheck,
    ClipboardList,
    Clock,
    FileCheck2,
    FileClock,
    FileText,
    FileWarning,
    Package,
    PackageCheck,
    PackageX,
    ShieldCheck,
    Sparkles,
    TrendingUp,
    Truck,
    Utensils,
} from 'lucide-react';
import { ComponentType, FormEvent, useEffect, useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Legend,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

const MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

const KITCHEN_DAILY_MESSAGES = [
    'Terima kasih sudah menyiapkan yang terbaik hari ini. Kerja keras kalian berarti bagi banyak orang.',
    'Setiap hidangan yang disiapkan dengan perhatian adalah bentuk kepedulian. Terima kasih atas usaha kalian.',
    'Hari ini mungkin melelahkan, tetapi kebaikan yang kalian sajikan akan selalu berarti.',
    'Jangan lupa beristirahat dan minum air. Kalian sudah melakukan hal yang berarti hari ini.',
    'Dapur yang hangat dimulai dari tangan yang penuh semangat. Terima kasih sudah hadir hari ini.',
    'Satu hari, satu hidangan, banyak kebaikan. Semoga hari ini berjalan lancar untuk kalian.',
];

function kitchenMessageForDate(date: Date): string {
    const calendarDay = Math.floor(
        Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()) / 86_400_000,
    );
    const messageIndex = calendarDay % KITCHEN_DAILY_MESSAGES.length;

    return KITCHEN_DAILY_MESSAGES[messageIndex];
}

function KitchenDashboard({ stats }: { stats: Record<string, number> }) {
    const [today, setToday] = useState<Date | null>(null);

    useEffect(() => {
        let timeout: number;

        const updateMessageAtMidnight = () => {
            const now = new Date();
            const nextDay = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);

            setToday(now);
            timeout = window.setTimeout(
                updateMessageAtMidnight,
                nextDay.getTime() - now.getTime() + 100,
            );
        };

        updateMessageAtMidnight();

        return () => window.clearTimeout(timeout);
    }, []);

    const message = today ? kitchenMessageForDate(today) : KITCHEN_DAILY_MESSAGES[0];
    const dateLabel = today
        ? today.toLocaleDateString('id-ID', {
              weekday: 'long',
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          })
        : 'Hari ini';

    return (
        <AppLayout title="Dashboard">
            <Head title="Dashboard" />
            <div className="mx-auto max-w-6xl space-y-6 py-6">
                <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    {KITCHEN_STAT_ORDER.map((key) => {
                        const meta = STAT_META[key];

                        return (
                            <StatCard
                                key={key}
                                label={meta.label}
                                value={formatNumber(stats[key] ?? 0)}
                                icon={<meta.icon className="h-5 w-5" />}
                                tone={meta.tone}
                            />
                        );
                    })}
                </div>
                <Card className="w-full overflow-hidden border-primary/20 bg-gradient-to-br from-surface via-surface to-primary/10 shadow-sm">
                    <CardContent className="flex flex-col items-center gap-5 p-8 text-center sm:p-12">
                        <div className="flex size-14 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <Sparkles className="size-7" aria-hidden="true" />
                        </div>
                        <div className="space-y-2">
                            <p className="text-sm font-semibold uppercase tracking-[0.16em] text-primary">
                                Semangat Kitchen Hari Ini
                            </p>
                            <p className="text-sm text-muted">{dateLabel}</p>
                        </div>
                        <p
                            aria-live="polite"
                            className="max-w-2xl text-xl font-semibold leading-relaxed text-text sm:text-2xl"
                        >
                            “{message}”
                        </p>
                        <p className="text-sm text-muted">
                            Terima kasih atas kerja keras dan perhatian kalian setiap hari.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

type StatMeta = {
    label: string;
    icon: ComponentType<{ className?: string }>;
    tone?: 'default' | 'success' | 'warning' | 'danger' | 'info' | 'accent';
    href?: string;
};

const STAT_META: Record<string, StatMeta> = {
    total_events: { label: 'Total Event', icon: CalendarDays, tone: 'info' },
    active_events: { label: 'Event Aktif', icon: Activity, tone: 'success' },
    upcoming_events: { label: 'Event Mendatang', icon: CalendarClock, tone: 'info' },
    completed_events: { label: 'Event Selesai', icon: CheckCircle2, tone: 'success' },
    pending_reports: {
        label: 'Laporan Menunggu',
        icon: FileClock,
        tone: 'warning',
        href: route('reports.index'),
    },
    events_revision: {
        label: 'Laporan Revisi',
        icon: FileWarning,
        tone: 'warning',
        href: route('reports.index'),
    },
    low_stock: {
        label: 'Stok Menipis',
        icon: PackageX,
        tone: 'danger',
        href: route('warehouse.inventory.index'),
    },
    out_of_stock: {
        label: 'Stok Habis',
        icon: PackageX,
        tone: 'danger',
        href: route('warehouse.inventory.index'),
    },
    total_sku: {
        label: 'Total SKU',
        icon: Package,
        tone: 'info',
        href: route('warehouse.inventory.index'),
    },
    pending_requests: {
        label: 'Permintaan Stok',
        icon: ClipboardList,
        tone: 'warning',
        href: route('warehouse.mrv.index'),
    },
    pending: { label: 'Menunggu', icon: Clock, tone: 'warning' },
    preparing: { label: 'Disiapkan', icon: Utensils, tone: 'info' },
    ready: { label: 'Siap', icon: PackageCheck, tone: 'success' },
    dispatched: { label: 'Dikirim', icon: Truck, tone: 'accent' },
    pending_permits: {
        label: 'Perizinan Menunggu',
        icon: FileCheck2,
        tone: 'warning',
        href: route('permits.index'),
    },
    approved_permits: { label: 'Perizinan Disetujui', icon: ShieldCheck, tone: 'success' },
    draft_fjp: { label: 'FJP Draft', icon: FileText, tone: 'default', href: route('fjp.index') },
    mrv_pending: {
        label: 'MRV Menunggu',
        icon: ClipboardCheck,
        tone: 'warning',
        href: route('warehouse.mrv.index'),
    },
    kitchen_pending: {
        label: 'Kitchen Menunggu',
        icon: Utensils,
        tone: 'warning',
    },
    kitchen_confirmed: {
        label: 'Dikonfirmasi',
        icon: ClipboardCheck,
        tone: 'info',
    },
    fjp_plan: { label: 'FJP Plan', icon: FileText, tone: 'default' },
    fjp_team_pending: {
        label: 'Tim Reguler Belum Lengkap',
        icon: Clock,
        tone: 'warning',
        href: route('fjp.index'),
    },
};

const STAT_ORDER = [
    'total_events',
    'active_events',
    'upcoming_events',
    'completed_events',
    'pending_reports',
    'events_revision',
    'total_sku',
    'low_stock',
    'out_of_stock',
    'pending_requests',
    'pending_permits',
    'approved_permits',
    'draft_fjp',
    'mrv_pending',
    'kitchen_pending',
    'pending',
    'kitchen_confirmed',
    'preparing',
    'ready',
    'dispatched',
];

const KITCHEN_STAT_ORDER = [
    'pending',
    'kitchen_confirmed',
    'preparing',
    'ready',
    'dispatched',
];

const PIC_STAT_ORDER = [
    'total_events',
    'active_events',
    'upcoming_events',
    'completed_events',
    'fjp_plan',
    'fjp_team_pending',
    'pending_reports',
    'events_revision',
];

const FJP_STAT_LABELS: Record<string, string> = {
    total_events: 'Total FJP',
    active_events: 'FJP Confirm',
    upcoming_events: 'FJP Mendatang',
    completed_events: 'FJP Selesai',
};

const ROLE_LABELS: Record<string, string> = {
    developer: 'Developer',
    system_admin: 'Admin Sistem',
    permitter: 'Permitter',
    pic: 'PIC',
    team: 'Tim Lapangan',
    warehouse: 'Gudang',
    kitchen: 'Kitchen',
    admin_event: 'Admin Event',
};

const COLORS = {
    primary: '#D91E2A',
    success: '#16845B',
    accent: '#D9A441',
    border: '#E5E7EB',
    muted: '#667085',
};

function progressTone(percentage: number) {
    if (percentage >= 100) return 'bg-success';
    if (percentage >= 60) return 'bg-primary';
    return 'bg-warning';
}

function SectionCard({
    title,
    action,
    children,
}: {
    title: string;
    action?: React.ReactNode;
    children: React.ReactNode;
}) {
    return (
        <Card>
            <CardHeader className="flex items-center justify-between">
                <CardTitle>{title}</CardTitle>
                {action}
            </CardHeader>
            {children}
        </Card>
    );
}

function TrendChart({
    trend,
    subject = 'event',
}: {
    trend: { month: string; total: number; completed: number }[];
    subject?: 'event' | 'FJP';
}) {
    const hasData = trend.some((row) => row.total > 0);

    if (!hasData) {
        return (
            <EmptyState
                title={`Belum ada tren ${subject}`}
                description={`Grafik muncul begitu ada ${subject} pada 6 bulan terakhir.`}
            />
        );
    }

    return (
        <div
            className="h-64 w-full"
            role="img"
            aria-label={`Grafik tren ${subject} 6 bulan terakhir`}
        >
            <ResponsiveContainer width="100%" height="100%">
                <BarChart data={trend} margin={{ top: 8, right: 8, left: -16, bottom: 0 }}>
                    <CartesianGrid strokeDasharray="3 3" stroke={COLORS.border} vertical={false} />
                    <XAxis
                        dataKey="month"
                        tick={{ fontSize: 11, fill: COLORS.muted }}
                        axisLine={{ stroke: COLORS.border }}
                        tickLine={false}
                    />
                    <YAxis
                        allowDecimals={false}
                        tick={{ fontSize: 11, fill: COLORS.muted }}
                        axisLine={false}
                        tickLine={false}
                    />
                    <Tooltip
                        cursor={{ fill: 'rgba(31,58,95,0.05)' }}
                        contentStyle={{
                            borderRadius: 10,
                            border: `1px solid ${COLORS.border}`,
                            fontSize: 12,
                        }}
                    />
                    <Legend wrapperStyle={{ fontSize: 12 }} />
                    <Bar
                        dataKey="total"
                        name={subject === 'FJP' ? 'FJP Terjadwal' : 'Terjadwal'}
                        fill={COLORS.primary}
                        radius={[4, 4, 0, 0]}
                        maxBarSize={32}
                    />
                    <Bar dataKey="completed" name="Selesai" fill={COLORS.success} radius={[4, 4, 0, 0]} maxBarSize={32} />
                </BarChart>
            </ResponsiveContainer>
        </div>
    );
}

export default function Dashboard({
    role,
    fjpBasedStats = false,
    stats = {},
    quarterly = [],
    picAssignedRegularFjpGroups = [],
    trend = [],
    schoolComparison = [],
    filters = {},
    brands = [],
}: {
    role: string | null;
    fjpBasedStats?: boolean;
    stats: Record<string, number>;
    quarterly: {
        brand: string;
        quarter: number | null;
        period_label: string;
        period_start_date: string | null;
        period_end_date: string | null;
        period_start_month: number | null;
        period_end_month: number | null;
        actual: number;
        target: number;
        percentage: number;
        actual_shifts: number;
        target_shifts: number;
        shift_percentage: number;
    }[];
    picAssignedRegularFjpGroups: {
        id: number;
        team_group_label: string | null;
        event_date: string | null;
        team_leader_name: string;
        spg_name: string;
        schools: {
            id: number;
            fjp_number: string;
            event_name: string;
            brand: string | null;
            venue: string | null;
            city: string | null;
            start_time: string | null;
            end_time: string | null;
        }[];
    }[];
    trend: { month: string; total: number; completed: number }[];
    schoolComparison: any[];
    filters: { brand_id?: number | string | null; date_from?: string | null; date_to?: string | null };
    brands: { id: number; name: string }[];
}) {
    const [brandId, setBrandId] = useState(
        filters.brand_id != null ? String(filters.brand_id) : '',
    );
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            route('dashboard'),
            {
                brand_id: brandId || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const resetFilters = () => {
        setBrandId('');
        setDateFrom('');
        setDateTo('');
        router.get(route('dashboard'), {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const statOrder = role === 'pic' ? PIC_STAT_ORDER : STAT_ORDER;
    const orderedKeys = [
        ...statOrder.filter((k) => k in stats),
        ...Object.keys(stats).filter((k) => !statOrder.includes(k)),
    ];

    const totalQuarterlyActual = quarterly.reduce((s, r) => s + r.actual, 0);
    const totalQuarterlyTarget = quarterly.reduce((s, r) => s + r.target, 0);
    const totalQuarterlyActualShifts = quarterly.reduce((s, r) => s + r.actual_shifts, 0);
    const totalQuarterlyTargetShifts = quarterly.reduce((s, r) => s + r.target_shifts, 0);
    const totalQuarterlyRemainingCups = quarterly.reduce(
        (sum, row) => sum + Math.max(0, row.target - row.actual),
        0,
    );
    const totalQuarterlyRemainingShifts = quarterly.reduce(
        (sum, row) => sum + Math.max(0, row.target_shifts - row.actual_shifts),
        0,
    );
    const totalQuarterlyPct =
        totalQuarterlyTarget > 0
            ? Math.round((totalQuarterlyActual / totalQuarterlyTarget) * 100)
            : 0;

    const periodLabel =
        dateFrom || dateTo
            ? `${dateFrom ? formatDate(dateFrom) : 'Awal'} – ${dateTo ? formatDate(dateTo) : 'Sekarang'}`
            : new Date().toLocaleDateString('id-ID', {
                  month: 'long',
                  year: 'numeric',
              });

    if (role === 'kitchen') {
        return <KitchenDashboard stats={stats} />;
    }

    if (role === 'team') {
        return (
            <AppLayout title="Dashboard">
                <Head title="Dashboard" />
                <PageHeader
                    title="Dashboard Tim Lapangan"
                    subtitle={`FJP reguler berstatus Confirm · Periode ${periodLabel}`}
                />
                <SectionCard title="FJP Reguler yang Ditugaskan PIC">
                    <CardContent className={picAssignedRegularFjpGroups.length === 0 ? '' : 'p-0'}>
                        {picAssignedRegularFjpGroups.length === 0 ? (
                            <EmptyState
                                title="Belum ada FJP yang ditugaskan"
                                description="FJP reguler berstatus Confirm akan muncul setelah PIC mengisi nama Team Leader dan SPG."
                            />
                        ) : (
                            <div className="divide-y divide-border">
                                {picAssignedRegularFjpGroups.map((team) => (
                                    <div
                                        key={team.id}
                                        className="grid gap-4 p-4 sm:grid-cols-[minmax(0,1fr)_14rem] sm:p-5"
                                    >
                                        <div className="min-w-0 space-y-3">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="font-semibold text-text">
                                                    {team.team_group_label ?? 'Kelompok Tim'}
                                                </h3>
                                                <StatusBadge status="confirm" label="Confirm" />
                                                <span className="inline-flex items-center gap-1.5 text-sm text-muted">
                                                    <CalendarDays className="h-4 w-4" />
                                                    {team.event_date ? formatDate(team.event_date) : 'Tanggal belum ditentukan'}
                                                </span>
                                            </div>
                                            <div className="grid gap-2">
                                                {team.schools.map((school) => {
                                                    const time = [school.start_time, school.end_time]
                                                        .filter(Boolean)
                                                        .join(' - ');

                                                    return (
                                                        <div
                                                            key={school.id}
                                                            className="rounded-lg border border-border bg-page/50 p-3"
                                                        >
                                                            <div className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                                                <p className="font-medium text-text">{school.event_name}</p>
                                                                <span className="text-xs text-muted">{school.fjp_number}</span>
                                                            </div>
                                                            {(school.brand || school.venue || school.city || time) && (
                                                                <p className="mt-1 text-xs text-muted">
                                                                    {[
                                                                        school.brand,
                                                                        [school.venue, school.city].filter(Boolean).join(' · '),
                                                                        time ? `Jam ${time}` : null,
                                                                    ].filter(Boolean).join(' · ')}
                                                                </p>
                                                            )}
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                        <div className="grid content-start gap-2 rounded-lg bg-page/60 p-3 text-sm">
                                            <p>
                                                <span className="text-muted">Team Leader: </span>
                                                <span className="font-medium text-text">{team.team_leader_name}</span>
                                            </p>
                                            <p>
                                                <span className="text-muted">SPG: </span>
                                                <span className="font-medium text-text">{team.spg_name}</span>
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </SectionCard>
            </AppLayout>
        );
    }

    return (
        <AppLayout title="Dashboard">
            <Head title="Dashboard" />
            <PageHeader
                title={role === 'pic' ? 'Dashboard PIC' : 'Ringkasan Operasional'}
                subtitle={
                    role === 'pic'
                        ? `Pantau FJP reguler dan non-reguler, penugasan tim, serta laporan · Periode ${periodLabel}`
                        : `${ROLE_LABELS[role ?? ''] ?? 'Semua Peran'} · Periode ${periodLabel}`
                }
            />

            <FilterCard>
                <form
                    onSubmit={applyFilters}
                    className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end"
                >
                    <Select
                        className="sm:w-56"
                        value={brandId}
                        onChange={(e) => setBrandId(e.target.value)}
                    >
                        <option value="">Semua brand</option>
                        {brands.map((b) => (
                            <option key={b.id} value={b.id}>
                                {b.name}
                            </option>
                        ))}
                    </Select>
                    <label className="flex flex-col gap-1 text-xs font-medium text-muted">
                        Dari Tanggal
                        <Input
                            type="date"
                            className="sm:w-44"
                            value={dateFrom}
                            onChange={(e) => setDateFrom(e.target.value)}
                        />
                    </label>
                    <label className="flex flex-col gap-1 text-xs font-medium text-muted">
                        Sampai Tanggal
                        <Input
                            type="date"
                            className="sm:w-44"
                            value={dateTo}
                            onChange={(e) => setDateTo(e.target.value)}
                        />
                    </label>
                    <Button
                        type="submit"
                        variant="default"
                        className="h-11 rounded-xl px-5"
                    >
                        Terapkan
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        className="h-11 rounded-xl px-5"
                        onClick={resetFilters}
                    >
                        Reset
                    </Button>
                </form>
            </FilterCard>

            <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                {orderedKeys.map((key) => {
                    const meta = STAT_META[key];
                    const card = (
                        <StatCard
                            label={
                                fjpBasedStats
                                    ? FJP_STAT_LABELS[key] ?? meta?.label ?? key
                                    : meta?.label ?? key
                            }
                            value={formatNumber(stats[key])}
                            icon={meta?.icon && <meta.icon className="h-5 w-5" />}
                            tone={meta?.tone}
                        />
                    );
                    return meta?.href ? (
                        <Link key={key} href={meta.href} className="block transition-transform hover:-translate-y-0.5">
                            {card}
                        </Link>
                    ) : (
                        <div key={key}>{card}</div>
                    );
                })}
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                <ChartCard
                    title={fjpBasedStats ? 'Tren FJP — 6 Bulan Terakhir' : 'Tren Event — 6 Bulan Terakhir'}
                    subtitle={
                        fjpBasedStats
                            ? 'Jumlah FJP reguler dan non-reguler terjadwal dibanding FJP Done.'
                            : 'Jumlah event terjadwal dibanding yang sudah selesai, mengikuti cakupan peran Anda.'
                    }
                >
                    <TrendChart trend={trend} subject={fjpBasedStats ? 'FJP' : 'event'} />
                </ChartCard>

                <SectionCard title="Target Kuartal per Brand">
                    <CardContent className="space-y-4">
                        <p className="text-xs text-muted">
                            Tim FJP berstatus Done dihitung sesuai nomor tim (Tim 1 = 1 shift, Tim 2 = 2 shift); jumlah siswa yang diisi manual dihitung sebagai cups.
                        </p>
                        {quarterly.length === 0 && (
                            <EmptyState
                                title="Belum ada target"
                                description="Atur target kuartal per brand di menu Target Kuartal."
                            />
                        )}
                        {quarterly.length > 0 && (
                            <div className="rounded-xl border border-border bg-page/60 px-4 py-3">
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-medium uppercase tracking-wide text-muted">
                                        Total periode ini
                                    </span>
                                    <span className="text-sm font-semibold text-text">
                                        {totalQuarterlyPct}%
                                    </span>
                                </div>
                                <div className="mt-1 font-mono text-sm text-muted">
                                    {formatNumber(totalQuarterlyActual)} / {formatNumber(totalQuarterlyTarget)} cups
                                    <span className="ml-3 text-xs">
                                        {formatNumber(totalQuarterlyActualShifts)} / {formatNumber(totalQuarterlyTargetShifts)} shift
                                    </span>
                                </div>
                                <p className="mt-1 text-xs text-muted">
                                    Sisa target: {formatNumber(totalQuarterlyRemainingCups)} cups · {formatNumber(totalQuarterlyRemainingShifts)} shift
                                </p>
                            </div>
                        )}
                        {quarterly.map((row) => (
                            <div key={row.brand}>
                                <div className="mb-1.5 flex items-center justify-between text-sm">
                                    <span>
                                        <span className="font-medium text-text">{row.brand}</span>
                                        <span className="ml-2 text-xs text-muted">
                                            {row.period_label} · {row.period_start_date && row.period_end_date
                                                ? `${formatDate(row.period_start_date)}–${formatDate(row.period_end_date)}`
                                                : `${MONTHS[(row.period_start_month ?? 1) - 1]}–${MONTHS[(row.period_end_month ?? 1) - 1]}`}
                                        </span>
                                    </span>
                                    <span className="font-mono text-xs text-muted">
                                        {formatNumber(row.actual)} / {formatNumber(row.target)}
                                        <span className="ml-1.5 tabular-nums font-semibold text-text">
                                            {row.percentage}%
                                        </span>
                                        <span className="ml-2">
                                            · {formatNumber(row.actual_shifts)} / {formatNumber(row.target_shifts)} shift
                                            {row.target_shifts > 0 ? ` (${row.shift_percentage}%)` : ''}
                                        </span>
                                    </span>
                                </div>
                                <p className="mb-1 text-right text-xs text-muted">
                                    Sisa {formatNumber(Math.max(0, row.target - row.actual))} cups · {formatNumber(Math.max(0, row.target_shifts - row.actual_shifts))} shift
                                </p>
                                <div
                                    className="h-2 w-full overflow-hidden rounded-full bg-border/60"
                                    role="progressbar"
                                    aria-label={`Pencapaian ${row.brand}`}
                                    aria-valuenow={row.percentage}
                                    aria-valuemin={0}
                                    aria-valuemax={100}
                                >
                                    <div
                                        className={cn(
                                            'h-full rounded-full transition-[width] duration-500',
                                            progressTone(row.percentage),
                                        )}
                                        style={{ width: `${Math.min(100, row.percentage)}%` }}
                                    />
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </SectionCard>
            </div>

            {(schoolComparison.length > 0 ||
                role === 'permitter' ||
                role === 'system_admin' ||
                role === 'developer') && (
                <Card className="mt-6">
                    <CardHeader>
                        <CardTitle className="inline-flex items-center gap-2">
                            <TrendingUp className="h-4 w-4 text-primary" />
                            Perbandingan Jumlah Siswa (Sekolah vs Dapodik)
                        </CardTitle>
                    </CardHeader>
                    <CardContent className={schoolComparison.length === 0 ? '' : 'p-0'}>
                        {schoolComparison.length === 0 ? (
                            <EmptyState
                                title="Belum ada data perbandingan"
                                description="Data muncul setelah FJP memiliki jumlah siswa versi sekolah dan versi Dapodik."
                            />
                        ) : (
                            <Table>
                            <THead>
                                <TR>
                                    <TH>FJP</TH>
                                    <TH className="text-right">Sekolah</TH>
                                    <TH className="text-right">Dapodik</TH>
                                    <TH className="text-right">Selisih</TH>
                                </TR>
                            </THead>
                            <TBody>
                                {schoolComparison.map((row) => (
                                    <TR key={row.id}>
                                        <TD>
                                            <Link
                                                href={route('fjp.show', row.id)}
                                                className="font-medium text-text hover:text-primary"
                                            >
                                                {row.event_name}
                                            </Link>
                                        </TD>
                                        <TD className="text-right font-mono">
                                            {formatNumber(row.sekolah)}
                                        </TD>
                                        <TD className="text-right font-mono">
                                            {formatNumber(row.dapodik)}
                                        </TD>
                                        <TD className="text-right">
                                            {row.difference === null ? (
                                                <span className="text-muted">-</span>
                                            ) : row.difference === 0 ? (
                                                <span className="font-mono text-sm font-medium text-success">0</span>
                                            ) : (
                                                <span
                                                    className={cn(
                                                        'inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-mono text-xs font-medium',
                                                        row.difference > 0
                                                            ? 'bg-warning/10 text-warning'
                                                            : 'bg-info/10 text-info',
                                                    )}
                                                >
                                                    {row.difference > 0 ? '+' : ''}
                                                    {formatNumber(row.difference)}
                                                </span>
                                            )}
                                        </TD>
                                    </TR>
                                ))}
                            </TBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            )}
        </AppLayout>
    );
}
