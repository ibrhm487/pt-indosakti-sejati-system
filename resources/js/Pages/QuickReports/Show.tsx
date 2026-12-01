import { PageHeader } from '@/Components/AppBits';
import { Badge, Button, Card } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency, formatDate, formatDateTime, formatNumber } from '@/lib/utils';
import { Head, Link } from '@inertiajs/react';

type QuickReport = {
    id: number;
    title: string;
    body: string | null;
    created_at: string | null;
    event: string | null;
    event_date: string | null;
    activity_date: string | null;
    activity_start_time: string | null;
    activity_end_time: string | null;
    brand: string | null;
    venue: string | null;
    city: string | null;
    user: string | null;
    team_members: { name: string; position: string | null }[];
    variant: 'school' | 'instore' | 'general';
    sampling_target: number | null;
    sampling_actual: number | null;
    channel: string | null;
    consumer_count: number | null;
    non_consumer_count: number | null;
    switching_target: number | null;
    switching_actual: number | null;
    barcode_scans: number | null;
    school_student_count: number | null;
    school_teacher_count: number | null;
    school_male_student_count: number | null;
    school_female_student_count: number | null;
    school_milo_sachet_count: number | null;
    school_milo_uht_count: number | null;
    school_venues: {
        venue_name: string; city: string; sampling_target: number | null; sampling_actual: number | null;
        student_count: number | null; teacher_count: number | null; male_student_count: number | null;
        female_student_count: number | null; milo_sachet_count: number | null; milo_uht_count: number | null;
    }[];
    selling_target: string | null;
    selling_actual: string | null;
    booth_package_1: number | null;
    booth_package_2: number | null;
    booth_package_3: number | null;
    store_package_1: number | null;
    store_package_2: number | null;
    store_package_3: number | null;
    learning: string | null;
    photos: { id: number | null; url: string }[];
    videos: { id: number; url: string; mime: string | null }[];
};

export default function QuickReportsShow({ report }: { report: QuickReport }) {
    return (
        <AppLayout title="Detail Quick Report">
            <Head title="Detail Quick Report" />
            <PageHeader
                title="Detail Laporan"
                subtitle="Data yang tersimpan dari Quick Report."
            >
                <Link href={route('quick-reports.history')}>
                    <Button variant="outline">Kembali ke riwayat</Button>
                </Link>
            </PageHeader>

            <div className="space-y-4">
                <Card className="space-y-4 p-5">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <Badge variant="success">Terkirim</Badge>
                            <h2 className="mt-2 text-xl font-semibold text-text">
                                {report.event ?? report.title}
                            </h2>
                            <p className="text-sm text-muted">
                                {report.brand ?? 'Event'}
                                {report.venue ? ` · ${report.venue}` : ''}
                                {report.city ? `, ${report.city}` : ''}
                            </p>
                        </div>
                        <p className="text-sm text-muted">
                            Dikirim {formatDateTime(report.created_at)}
                        </p>
                    </div>
                    <dl className="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <Detail label="Tanggal Event" value={formatDate(report.event_date)} />
                        <Detail label="Jenis Laporan" value={variantLabel(report.variant)} />
                        {report.variant === 'instore' && <Detail label="Channel" value={report.channel ?? '-'} />}
                        <Detail label="Pengirim" value={report.user ?? '-'} />
                        <Detail label="Tanggal Kegiatan" value={formatDate(report.activity_date)} />
                        <Detail
                            label="Jam Kegiatan"
                            value={`${report.activity_start_time ?? '-'} - ${report.activity_end_time ?? '-'}`}
                        />
                    </dl>
                    <div className="border-t border-border pt-3">
                        <h3 className="text-xs font-semibold uppercase tracking-wide text-muted">Anggota Tim</h3>
                        {report.team_members.length > 0 ? (
                            <div className="mt-2 flex flex-wrap gap-2">
                                {report.team_members.map((member, index) => (
                                    <span key={`${member}-${index}`} className="rounded-full bg-page px-3 py-1 text-xs text-text">
                                        {member.name}{member.position ? ` · ${member.position}` : ''}
                                    </span>
                                ))}
                            </div>
                        ) : (
                            <p className="mt-1 text-sm text-muted">Tidak ada nama anggota yang tersimpan.</p>
                        )}
                    </div>
                </Card>

                {(report.photos.length > 0 || report.videos.length > 0) && (
                    <Card className="space-y-4 p-5">
                        <h2 className="font-semibold text-text">Dokumentasi</h2>
                        {report.photos.length > 0 && (
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                {report.photos.map((photo, index) => (
                                    <a
                                        key={photo.id ?? `photo-${index}`}
                                        href={photo.url}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <img
                                            src={photo.url}
                                            alt={`Foto laporan ${index + 1}`}
                                            className="h-52 w-full rounded-lg object-cover"
                                        />
                                    </a>
                                ))}
                            </div>
                        )}
                        {report.videos.map((video) => (
                            <video
                                key={video.id}
                                src={video.url}
                                controls
                                preload="metadata"
                                className="max-h-96 w-full rounded-lg bg-black"
                            />
                        ))}
                    </Card>
                )}

                <Card className="space-y-4 p-5">
                    <h2 className="font-semibold text-text">Hasil Kegiatan</h2>
                    {report.variant !== 'school' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Metric
                                title="Sampling"
                                target={formatNumber(report.sampling_target ?? 0)}
                                actual={formatNumber(report.sampling_actual ?? 0)}
                            />
                            <Metric
                                title="Selling"
                                target={formatCurrency(report.selling_target ?? 0)}
                                actual={formatCurrency(report.selling_actual ?? 0)}
                            />
                        </div>
                    )}
                    {report.variant === 'school' && report.school_venues.length > 0 && (
                        <div className="space-y-4">
                            {report.school_venues.map((venue, index) => (
                                <div key={`${venue.venue_name}-${index}`} className="rounded-xl border border-border p-4">
                                    <h3 className="font-semibold text-text">Venue {index + 1}: {venue.venue_name}</h3>
                                    <p className="mb-3 text-sm text-muted">Kota: {venue.city}</p>
                                    <dl className="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                        <Detail label="Target Sampling" value={formatNumber(venue.sampling_target ?? 0)} />
                                        <Detail label="Actual Sampling" value={formatNumber(venue.sampling_actual ?? 0)} />
                                        <Detail label="Jumlah Siswa" value={formatNumber(venue.student_count ?? 0)} />
                                        <Detail label="Jumlah Guru" value={formatNumber(venue.teacher_count ?? 0)} />
                                        <Detail label="Siswa Laki-laki" value={formatNumber(venue.male_student_count ?? 0)} />
                                        <Detail label="Siswa Perempuan" value={formatNumber(venue.female_student_count ?? 0)} />
                                        <Detail label="MILO 3IN1 Sachet" value={`${formatNumber(venue.milo_sachet_count ?? 0)} sachet`} />
                                        <Detail label="MILO UHT" value={`${formatNumber(venue.milo_uht_count ?? 0)} pcs`} />
                                    </dl>
                                </div>
                            ))}
                        </div>
                    )}
                    {report.variant === 'school' && report.school_venues.length === 0 && (
                        <div>
                            <h3 className="mb-2 font-semibold text-text">Data Siswa & Guru</h3>
                            <dl className="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                <Detail label="Jumlah Siswa" value={formatNumber(report.school_student_count ?? 0)} />
                                <Detail label="Jumlah Guru" value={formatNumber(report.school_teacher_count ?? 0)} />
                                <Detail label="Siswa Laki-laki" value={formatNumber(report.school_male_student_count ?? 0)} />
                                <Detail label="Siswa Perempuan" value={formatNumber(report.school_female_student_count ?? 0)} />
                            </dl>
                            <h3 className="mb-2 mt-4 font-semibold text-text">Selling Produk Sekolah</h3>
                            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                <Detail label="MILO 3IN1 Sachet" value={`${formatNumber(report.school_milo_sachet_count ?? 0)} sachet`} />
                                <Detail label="MILO UHT" value={`${formatNumber(report.school_milo_uht_count ?? 0)} pcs`} />
                            </dl>
                        </div>
                    )}
                    {report.variant === 'instore' && (
                        <div>
                            <h3 className="mb-2 font-semibold text-text">Konsumen, Switching & Barcode</h3>
                            <dl className="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                <Detail label="Konsumen" value={formatNumber(report.consumer_count ?? 0)} />
                                <Detail label="Non Konsumen" value={formatNumber(report.non_consumer_count ?? 0)} />
                                <Detail label="Target Switching" value={formatNumber(report.switching_target ?? 0)} />
                                <Detail label="Actual Switching" value={formatNumber(report.switching_actual ?? 0)} />
                                <Detail label="Scan Barcode / 1st party data" value={formatNumber(report.barcode_scans ?? 0)} />
                            </dl>
                        </div>
                    )}
                    {report.variant !== 'school' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            {report.variant === 'general' && (
                                <PackageList
                                    title="Selling Booth"
                                    packages={[
                                        report.booth_package_1,
                                        report.booth_package_2,
                                        report.booth_package_3,
                                    ]}
                                />
                            )}
                            <PackageList
                                title="Selling Toko"
                                packages={[
                                    report.store_package_1,
                                    report.store_package_2,
                                    report.store_package_3,
                                ]}
                            />
                        </div>
                    )}
                    <div>
                        <h3 className="text-sm font-semibold text-muted">Learning / Catatan</h3>
                        <p className="mt-1 whitespace-pre-wrap text-sm text-text">
                            {report.learning || report.body || 'Tidak ada catatan.'}
                        </p>
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs text-muted">{label}</dt>
            <dd className="font-medium text-text">{value}</dd>
        </div>
    );
}

function Metric({
    title,
    target,
    actual,
}: {
    title: string;
    target: string;
    actual: string;
}) {
    return (
        <div className="rounded-xl bg-page/60 p-4">
            <h3 className="text-xs font-semibold uppercase tracking-wide text-muted">{title}</h3>
            <dl className="mt-2 flex justify-between gap-3 text-sm">
                <dt className="text-muted">Target</dt>
                <dd className="font-medium text-text">{target}</dd>
            </dl>
            <dl className="flex justify-between gap-3 text-sm">
                <dt className="text-muted">Actual</dt>
                <dd className="font-medium text-text">{actual}</dd>
            </dl>
        </div>
    );
}

function PackageList({ title, packages }: { title: string; packages: (number | null)[] }) {
    return (
        <div className="rounded-xl border border-border p-3">
            <h3 className="text-xs font-semibold uppercase tracking-wide text-muted">{title}</h3>
            <ul className="mt-2 space-y-1 text-sm">
                {packages.map((value, index) => (
                    <li key={index} className="flex justify-between gap-3">
                        <span className="text-muted">Paket {index + 1}</span>
                        <span className="font-medium text-text">
                            {value === null ? '-' : `${formatNumber(value)} pcs`}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function variantLabel(variant: QuickReport['variant']): string {
    if (variant === 'school') {
        return 'School Sampling';
    }

    if (variant === 'instore') {
        return 'InStore';
    }

    return 'Umum';
}
