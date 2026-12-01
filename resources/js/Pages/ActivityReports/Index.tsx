import { EmptyState, PageHeader, Pagination } from '@/Components/AppBits';
import { Button, Card, CardContent, CardHeader, CardTitle, Field, Input, Select } from '@/Components/ui';
import ReportManagement from '@/Components/ReportManagement';
import ReportMediaReplace from '@/Components/ReportMediaReplace';
import AppLayout from '@/Layouts/AppLayout';
import { formatDateTime } from '@/lib/utils';
import { Head, useForm } from '@inertiajs/react';
import { Camera, FileVideo, ImagePlus, Plus, Trash2, Upload } from 'lucide-react';
import { FormEvent, useRef } from 'react';

type DocumentReportMedia = {
    id: number;
    name: string;
    category: 'photo' | 'video';
    mime: string | null;
    preview_url: string;
};

type DocumentReport = {
    id: number;
    venue_name: string;
    uploaded_at: string | null;
    uploader_name: string;
    members: { id: number; name: string; position: 'TL' | 'SPG' | 'CREW' }[];
    photos: DocumentReportMedia[];
    video: DocumentReportMedia | null;
};

type Paginator = {
    data: DocumentReport[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
};

export default function DocumentReportsIndex({
    reports,
    isReviewer,
    canUpload,
}: {
    reports: Paginator;
    isReviewer: boolean;
    canUpload: boolean;
}) {
    const photosInput = useRef<HTMLInputElement | null>(null);
    const videoInput = useRef<HTMLInputElement | null>(null);
    const form = useForm<{ venue_name: string; photos: File[]; video: File | null; members: { name: string; position: string }[] }>({
        venue_name: '',
        photos: [],
        video: null,
        members: [{ name: '', position: '' }],
    });

    const updateMember = (index: number, key: 'name' | 'position', value: string) => {
        form.setData('members', form.data.members.map((member, memberIndex) =>
            memberIndex === index ? { ...member, [key]: value } : member,
        ));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('activity-reports.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                if (photosInput.current) photosInput.current.value = '';
                if (videoInput.current) videoInput.current.value = '';
            },
        });
    };

    return (
        <AppLayout title="Laporan Activity">
            <Head title="Laporan Activity" />
            <PageHeader
                title="Laporan Activity"
                subtitle={isReviewer
                    ? 'Periksa foto dan video dokumentasi yang dikirim oleh anggota tim.'
                    : 'Unggah dokumentasi venue. Tanggal upload dicatat otomatis saat laporan dikirim.'}
            />

            {canUpload && (
                <Card className="mb-5">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <ImagePlus className="h-5 w-5 text-primary" /> Unggah dokumentasi venue
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
                            <Field label="Nama venue" required error={form.errors.venue_name}>
                                <Input
                                    required
                                    value={form.data.venue_name}
                                    onChange={(event) => form.setData('venue_name', event.target.value)}
                                    placeholder="Masukkan nama venue"
                                    maxLength={255}
                                />
                            </Field>

                            <Field label="Foto dokumentasi" required error={form.errors.photos}>
                                <input
                                    ref={photosInput}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    required
                                    onChange={(event) => form.setData('photos', Array.from(event.target.files ?? []))}
                                    className="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text file:me-3 file:rounded-md file:border-0 file:bg-page file:px-3 file:py-1.5 file:text-sm file:font-medium"
                                />
                                <p className="mt-1 text-xs text-muted">
                                    Bisa memilih lebih dari 5 foto sekaligus. Format JPG, PNG, atau WebP; maksimal 10 MB per foto.
                                </p>
                                {form.data.photos.length > 0 && (
                                    <p className="mt-1 text-xs font-medium text-text">
                                        {form.data.photos.length} foto dipilih
                                    </p>
                                )}
                                {form.errors['photos.0'] && <p className="mt-1 text-xs text-danger">{form.errors['photos.0']}</p>}
                            </Field>

                            <Field label="Video (opsional)" error={form.errors.video}>
                                <input
                                    ref={videoInput}
                                    type="file"
                                    accept="video/mp4,video/quicktime,video/webm"
                                    onChange={(event) => form.setData('video', event.target.files?.[0] ?? null)}
                                    className="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text file:me-3 file:rounded-md file:border-0 file:bg-page file:px-3 file:py-1.5 file:text-sm file:font-medium"
                                />
                                <p className="mt-1 text-xs text-muted">MP4, MOV, atau WebM; maksimal 100 MB.</p>
                                {form.data.video && (
                                    <p className="mt-1 flex items-center gap-1 text-xs font-medium text-text">
                                        <FileVideo className="h-3.5 w-3.5" /> {form.data.video.name}
                                    </p>
                                )}
                            </Field>

                            <div className="space-y-3 md:col-span-2">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 className="text-sm font-semibold text-text">Anggota tim</h3>
                                        <p className="text-xs text-muted">Tambahkan nama dan jabatan setiap anggota. Jumlah anggota tidak dibatasi.</p>
                                    </div>
                                    <Button type="button" variant="outline" onClick={() => form.setData('members', [...form.data.members, { name: '', position: '' }])}>
                                        <Plus className="h-4 w-4" /> Tambah anggota
                                    </Button>
                                </div>
                                {form.errors.members && <p className="text-xs text-danger">{form.errors.members}</p>}
                                {form.data.members.map((member, index) => (
                                    <div key={index} className="grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-[1fr_180px_auto]">
                                        <Field label={`Nama anggota ${index + 1}`} required error={form.errors[`members.${index}.name`]}>
                                            <Input required maxLength={255} value={member.name} onChange={(event) => updateMember(index, 'name', event.target.value)} placeholder="Nama anggota" />
                                        </Field>
                                        <Field label="Jabatan" required error={form.errors[`members.${index}.position`]}>
                                            <Select required value={member.position} onChange={(event) => updateMember(index, 'position', event.target.value)}>
                                                <option value="">Pilih jabatan</option>
                                                <option value="TL">TL</option>
                                                <option value="SPG">SPG</option>
                                                <option value="CREW">CREW</option>
                                            </Select>
                                        </Field>
                                        <div className="flex items-end">
                                            <Button type="button" variant="outline" aria-label={`Hapus anggota ${index + 1}`} disabled={form.data.members.length <= 1} onClick={() => form.setData('members', form.data.members.filter((_, memberIndex) => memberIndex !== index))}>
                                                <Trash2 className="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <div className="flex items-end">
                                <Button type="submit" variant="primary" disabled={form.processing || form.data.photos.length === 0}>
                                    <Upload className="h-4 w-4" />
                                    {form.processing ? 'Mengunggah...' : 'Kirim Laporan Activity'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="mb-3 text-sm text-muted">
                {reports.from ?? 0}â€“{reports.to ?? 0} dari {reports.total} laporan
            </div>

            {reports.data.length === 0 ? (
                <Card>
                    <EmptyState
                        title={isReviewer ? 'Belum ada laporan activity' : 'Belum ada dokumentasi venue'}
                        description={isReviewer
                            ? 'Laporan foto dan video dari tim akan tampil di halaman ini.'
                            : 'Gunakan form di atas untuk mengunggah foto venue.'}
                    />
                </Card>
            ) : (
                <div className="space-y-4">
                    {reports.data.map((report) => (
                        <Card key={report.id}>
                            <CardHeader>
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <CardTitle>{report.venue_name}</CardTitle>
                                        <p className="mt-1 text-xs text-muted">
                                            Diunggah {report.uploaded_at ? formatDateTime(report.uploaded_at) : 'â€”'}
                                            {isReviewer ? ` Â· ${report.uploader_name}` : ''}
                                        </p>
                                    </div>
                                    <span className="inline-flex items-center gap-1 rounded-full bg-page px-2.5 py-1 text-xs font-medium text-muted">
                                        <Camera className="h-3.5 w-3.5" /> {report.photos.length} foto
                                    </span>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                {canUpload && (
                                    <ReportManagement
                                        kind="activity"
                                        reportId={report.id}
                                        venueName={report.venue_name}
                                        members={report.members}
                                    />
                                )}
                                {report.members.length > 0 && (
                                    <div>
                                        <h3 className="mb-2 text-sm font-semibold text-text">Anggota tim</h3>
                                        <div className="flex flex-wrap gap-2">
                                            {report.members.map((member) => (
                                                <span key={member.id} className="rounded-full bg-page px-3 py-1 text-xs text-text">{member.name} Â· {member.position}</span>
                                            ))}
                                        </div>
                                    </div>
                                )}
                                {report.photos.length > 0 && (
                                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                                        {report.photos.map((photo) => (
                                            <div key={photo.id} className="overflow-hidden rounded-lg border border-border bg-page">
                                                <a href={photo.preview_url} target="_blank" rel="noreferrer" title={photo.name}>
                                                    <img src={photo.preview_url} alt={photo.name} className="h-36 w-full object-cover" />
                                                    <span className="block truncate px-2 py-1 text-[11px] text-muted">{photo.name}</span>
                                                </a>
                                                {canUpload && <ReportMediaReplace routeName="activity-reports.documents.replace" deleteRouteName="activity-reports.documents.destroy" reportId={report.id} documentId={photo.id} category="photo" />}
                                            </div>
                                        ))}
                                    </div>
                                )}
                                {report.video && (
                                    <div className="max-w-2xl">
                                        <p className="mb-2 flex items-center gap-1 text-xs font-medium text-muted">
                                            <FileVideo className="h-4 w-4" /> {report.video.name}
                                        </p>
                                        <video src={report.video.preview_url} controls preload="metadata" className="max-h-[420px] w-full rounded-lg bg-black" />
                                        {canUpload && <ReportMediaReplace routeName="activity-reports.documents.replace" deleteRouteName="activity-reports.documents.destroy" reportId={report.id} documentId={report.video.id} category="video" />}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}

            {reports.data.length > 0 && <Pagination paginator={reports} />}
        </AppLayout>
    );
}
