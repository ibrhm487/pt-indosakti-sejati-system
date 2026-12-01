import { EmptyState, PageHeader } from '@/Components/AppBits';
import { Badge, Button, Card, CardContent, CardHeader, CardTitle, Input } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/utils';
import { Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    ClipboardList,
    Download,
    Eye,
    FileText,
    Image,
    Users,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

type ReportFile = {
    id: number | string;
    name: string;
    category: string;
    mime: string | null;
    view_url: string;
    download_url: string;
};

type TeamReport = {
    id: number;
    date: string;
    uploaded_at: string;
    type: 'quick' | 'dokumen' | 'activity';
    type_label: string;
    venue: string | null;
    account_name: string;
    account_email: string;
    members: string[];
    details: string;
    files: ReportFile[];
    detail_url: string | null;
    download_archive_url: string | null;
};

const reportTypes = [
    {
        id: 'quick',
        label: 'Quick Report',
        description: 'Ringkasan KPI dan catatan kegiatan tim.',
        icon: ClipboardList,
        tone: 'text-info',
        iconBackground: 'bg-info/10',
    },
    {
        id: 'dokumen',
        label: 'Laporan Dokumen',
        description: 'Dokumentasi foto dan video dari tim.',
        icon: FileText,
        tone: 'text-primary',
        iconBackground: 'bg-primary/10',
    },
    {
        id: 'activity',
        label: 'Laporan Activity',
        description: 'Dokumentasi aktivitas tim di venue.',
        icon: Activity,
        tone: 'text-success',
        iconBackground: 'bg-success/10',
    },
] as const;

type ReportType = (typeof reportTypes)[number]['id'];

export default function TeamReportsIndex({
    reports,
    selectedDate,
    availableDates,
    downloadUrl,
    downloadDocumentsUrl,
}: {
    reports: TeamReport[];
    selectedDate: string;
    availableDates: string[];
    downloadUrl: string;
    downloadDocumentsUrl: string;
}) {
    const [date, setDate] = useState(selectedDate);
    const [activeType, setActiveType] = useState<ReportType>('quick');
    const documentCount = reports.reduce((total, report) => total + report.files.length, 0);
    const reportCounts = reportTypes.reduce(
        (counts, type) => ({
            ...counts,
            [type.id]: reports.filter((report) => report.type === type.id).length,
        }),
        { quick: 0, dokumen: 0, activity: 0 },
    );
    const visibleReports = reports.filter((report) => report.type === activeType);
    const selectedType = reportTypes.find((type) => type.id === activeType)!;
    const SelectedIcon = selectedType.icon;

    const filterByDate = (event: FormEvent) => {
        event.preventDefault();
        router.get(route('team-reports.index'), date ? { date } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        setDate('');
        router.get(route('team-reports.index'), {}, { preserveState: true });
    };

    return (
        <AppLayout title="Laporan Tim">
            <Head title="Laporan Tim" />
            <PageHeader
                title="Laporan Tim"
                subtitle="Pilih jenis laporan untuk meninjau kiriman anggota tim."
            >
                <div className="flex flex-wrap gap-2">
                    {documentCount > 0 ? (
                        <a href={downloadDocumentsUrl}>
                            <Button variant="primary">
                                <Download className="h-4 w-4" />
                                Unduh dokumentasi ({documentCount}) ZIP
                            </Button>
                        </a>
                    ) : (
                        <Button variant="primary" disabled>
                            <Download className="h-4 w-4" />
                            Belum ada dokumentasi
                        </Button>
                    )}
                    <a href={downloadUrl}>
                        <Button variant="outline">
                            <Download className="h-4 w-4" />
                            Unduh rekap CSV
                        </Button>
                    </a>
                </div>
            </PageHeader>
            <p className="mb-5 text-xs text-muted">
                Semua dokumentasi Quick Report, Dokumen, dan Activity pada filter tanggal digabung dalam satu folder ZIP.
            </p>

            <div className="mb-5 grid gap-3 sm:grid-cols-3">
                {reportTypes.map((type) => {
                    const Icon = type.icon;
                    const isActive = activeType === type.id;

                    return (
                        <button
                            key={type.id}
                            type="button"
                            onClick={() => setActiveType(type.id)}
                            aria-pressed={isActive}
                            className={`rounded-xl border p-4 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 ${
                                isActive
                                    ? 'border-primary bg-primary/5 shadow-sm'
                                    : 'border-border bg-surface hover:border-primary/40 hover:bg-page/60'
                            }`}
                        >
                            <span className="flex items-start justify-between gap-3">
                                <span className={`flex h-10 w-10 items-center justify-center rounded-xl ${type.iconBackground} ${type.tone}`}>
                                    <Icon className="h-5 w-5" />
                                </span>
                                <span className="rounded-full bg-page px-2.5 py-1 text-xs font-semibold text-muted">
                                    {reportCounts[type.id]}
                                </span>
                            </span>
                            <span className="mt-3 block text-sm font-semibold text-text">{type.label}</span>
                            <span className="mt-1 block text-xs leading-5 text-muted">{type.description}</span>
                        </button>
                    );
                })}
            </div>

            <Card className="mb-5">
                <CardContent>
                    <form onSubmit={filterByDate} className="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <label className="flex flex-col gap-1 text-xs font-medium text-muted">
                            Filter tanggal laporan
                            <Input
                                type="date"
                                value={date}
                                list="team-report-dates"
                                onChange={(event) => setDate(event.target.value)}
                                className="sm:w-52"
                            />
                            <datalist id="team-report-dates">
                                {availableDates.map((availableDate) => (
                                    <option key={availableDate} value={availableDate} />
                                ))}
                            </datalist>
                        </label>
                        <Button type="submit" variant="default" className="h-10">Terapkan</Button>
                        <Button type="button" variant="ghost" className="h-10" onClick={reset}>
                            Semua tanggal
                        </Button>
                        <span className="text-sm text-muted sm:ml-auto">
                            {selectedDate ? `Tanggal ${formatDate(selectedDate)}` : 'Semua tanggal'}
                        </span>
                    </form>
                </CardContent>
            </Card>

            <section aria-labelledby="team-reports-section">
                <CardHeader className="mb-3 rounded-xl border border-border bg-surface px-4 py-3 sm:px-5">
                    <div className="flex items-center gap-3">
                        <span className={`flex h-10 w-10 items-center justify-center rounded-xl ${selectedType.iconBackground} ${selectedType.tone}`}>
                            <SelectedIcon className="h-5 w-5" />
                        </span>
                        <div>
                            <CardTitle id="team-reports-section">{selectedType.label}</CardTitle>
                            <p className="mt-1 text-xs text-muted">
                                {visibleReports.length} laporan
                                {selectedDate ? ` pada ${formatDate(selectedDate)}` : ''}
                            </p>
                        </div>
                    </div>
                </CardHeader>

                {visibleReports.length === 0 ? (
                    <Card>
                        <EmptyState
                            title={`Belum ada ${selectedType.label.toLowerCase()}`}
                            description={selectedDate
                                ? `Tidak ada laporan pada ${formatDate(selectedDate)}. Coba pilih tanggal lain atau tampilkan semua tanggal.`
                                : `Kiriman ${selectedType.label.toLowerCase()} dari anggota tim akan tampil di sini.`}
                        />
                    </Card>
                ) : (
                    <div className="space-y-3">
                        {visibleReports.map((report) => (
                            <Card key={`${report.type}-${report.id}`}>
                                <CardContent className="space-y-4">
                                    <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                        <div className="flex min-w-0 items-start gap-3">
                                            <span className={`mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ${selectedType.iconBackground} ${selectedType.tone}`}>
                                                <SelectedIcon className="h-4 w-4" />
                                            </span>
                                            <div className="min-w-0">
                                                <h3 className="truncate font-semibold text-text">{report.venue ?? 'Kegiatan tanpa nama'}</h3>
                                                <p className="mt-1 text-xs text-muted">
                                                    {formatDate(report.date)} · {report.uploaded_at} WIB
                                                </p>
                                            </div>
                                        </div>
                                        <Badge variant={report.type === 'quick' ? 'info' : report.type === 'dokumen' ? 'accent' : 'success'}>
                                            {report.type_label}
                                        </Badge>
                                    </div>

                                    <div className="grid gap-3 rounded-lg bg-page/70 p-3 sm:grid-cols-2">
                                        <div>
                                            <p className="text-xs font-medium uppercase tracking-wide text-muted">Akun pengirim</p>
                                            <p className="mt-1 text-sm font-medium text-text">{report.account_name}</p>
                                            {report.account_email && (
                                                <p className="text-xs text-muted">{report.account_email}</p>
                                            )}
                                        </div>
                                        <div>
                                            <p className="text-xs font-medium uppercase tracking-wide text-muted">Anggota tim</p>
                                            {report.members.length > 0 ? (
                                                <div className="mt-1 flex flex-wrap gap-1.5">
                                                    {report.members.map((member) => (
                                                        <span key={member} className="rounded-md border border-border bg-surface px-2 py-1 text-xs text-text">
                                                            {member}
                                                        </span>
                                                    ))}
                                                </div>
                                            ) : (
                                                <p className="mt-1 text-sm text-muted">Belum ada nama anggota</p>
                                            )}
                                        </div>
                                    </div>

                                    {report.type !== 'quick' && (
                                        <div className="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm text-muted">
                                            <Image className="h-4 w-4 shrink-0" />
                                            {report.details}
                                        </div>
                                    )}

                                    <div className="flex flex-col gap-3 border-t border-border pt-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="flex flex-wrap gap-2">
                                            {report.detail_url && (
                                                <Link href={report.detail_url}>
                                                    <Button size="sm" variant="outline">
                                                        <Eye className="h-4 w-4" />
                                                        Lihat detail
                                                    </Button>
                                                </Link>
                                            )}
                                        </div>
                                        {report.files.length > 0 && (
                                            <div className="space-y-3">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <p className="text-xs font-semibold uppercase tracking-wide text-muted">
                                                        Dokumentasi ({report.files.length})
                                                    </p>
                                                    {report.download_archive_url && (
                                                        <a href={report.download_archive_url}>
                                                            <Button size="sm" variant="outline">
                                                                <Download className="h-4 w-4" />
                                                                Unduh folder venue (ZIP)
                                                            </Button>
                                                        </a>
                                                    )}
                                                </div>
                                                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                                    {report.files.map((file) => (
                                                        <div key={file.id} className="overflow-hidden rounded-lg border border-border bg-surface">
                                                            {file.mime?.startsWith('image/') || file.category === 'photo' ? (
                                                                <img
                                                                    src={file.view_url}
                                                                    alt={file.name}
                                                                    className="h-56 w-full bg-page object-contain"
                                                                    loading="lazy"
                                                                />
                                                            ) : file.mime?.startsWith('video/') || file.category === 'video' ? (
                                                                <video
                                                                    src={file.view_url}
                                                                    controls
                                                                    preload="metadata"
                                                                    className="h-56 w-full bg-black object-contain"
                                                                />
                                                            ) : (
                                                                <iframe
                                                                    src={file.view_url}
                                                                    title={file.name}
                                                                    className="h-56 w-full bg-page"
                                                                />
                                                            )}
                                                            <div className="flex items-center justify-between gap-2 border-t border-border p-2.5">
                                                                <p className="min-w-0 truncate text-xs text-text" title={file.name}>
                                                                    {file.name}
                                                                </p>
                                                                <a href={file.download_url} className="shrink-0">
                                                                    <Button size="sm" variant="ghost">
                                                                        <Download className="h-4 w-4" />
                                                                        Unduh
                                                                    </Button>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}
                                        {report.type === 'quick' && report.files.length === 0 && !report.detail_url && (
                                            <span className="inline-flex items-center gap-2 text-xs text-muted">
                                                <Users className="h-4 w-4" />
                                                Data laporan tersimpan
                                            </span>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </section>

        </AppLayout>
    );
}
