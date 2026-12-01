import { Badge, Button, Card, CardContent, Field, Input } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChangeEvent, FormEvent, useRef } from 'react';

type Photo = {
    id: number;
    url: string;
    caption: string | null;
    original_name: string;
};

type DocumentationReport = {
    id: number;
    uploaded_at: string;
    uploader: string;
    photos: Photo[];
};

type PaginationLink = { url: string | null; label: string; active: boolean };

type PaginatedReports = {
    data: DocumentationReport[];
    links: PaginationLink[];
};

export default function KitchenDocumentation({
    type,
    title,
    reports,
}: {
    type: 'washing' | 'cooking';
    title: string;
    reports: PaginatedReports;
}) {
    const fileInput = useRef<HTMLInputElement | null>(null);
    const photoInputRefs = useRef<Record<number, HTMLInputElement | null>>({});
    const form = useForm<{ photos: File[]; captions: string[] }>({
        photos: [],
        captions: [],
    });

    const selectPhotos = (event: ChangeEvent<HTMLInputElement>) => {
        const photos = Array.from(event.target.files ?? []);
        form.setData({
            photos,
            captions: photos.map(() => ''),
        });
    };

    const updateCaption = (index: number, caption: string) => {
        form.setData(
            'captions',
            form.data.captions.map((value, captionIndex) =>
                captionIndex === index ? caption : value,
            ),
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(
            route(
                type === 'washing'
                    ? 'kitchen.documentation.washing.store'
                    : 'kitchen.documentation.cooking.store',
            ),
            {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
            },
        );
    };

    const replacePhoto = (photoId: number, event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];
        if (!file) {
            return;
        }

        router.put(
            route('kitchen.documentation.photo.replace', photoId),
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => {
                    if (photoInputRefs.current[photoId]) {
                        photoInputRefs.current[photoId]!.value = '';
                    }
                },
            },
        );
    };

    const deletePhoto = (photo: Photo) => {
        if (window.confirm(`Hapus foto "${photo.original_name}"?`)) {
            router.delete(route('kitchen.documentation.photo.destroy', photo.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AppLayout title={title}>
            <Head title={title} />
            <div className="space-y-5">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p className="text-sm font-medium text-primary">Dokumentasi Kitchen</p>
                        <h1 className="mt-1 text-2xl font-semibold text-text">{title}</h1>
                        <p className="mt-1 text-sm text-muted">
                            Unggah beberapa foto sekaligus dan tambahkan keterangan untuk setiap foto.
                        </p>
                    </div>
                    <Badge variant="outline">{type === 'washing' ? 'Cuci peralatan' : 'Masak'}</Badge>
                </div>

                <Card>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <Field label="Pilih foto (maksimal 20)" error={form.errors.photos}>
                                <Input
                                    ref={fileInput}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    onChange={selectPhotos}
                                />
                            </Field>
                            {form.data.photos.map((photo, index) => (
                                <div
                                    key={`${photo.name}-${index}`}
                                    className="grid gap-3 rounded-lg border border-border p-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium text-text">{photo.name}</p>
                                        <p className="text-xs text-muted">
                                            {(photo.size / 1024 / 1024).toFixed(2)} MB
                                        </p>
                                        {form.errors[`photos.${index}`] && (
                                            <p className="mt-1 text-xs text-danger">
                                                {form.errors[`photos.${index}`]}
                                            </p>
                                        )}
                                    </div>
                                    <Field
                                        label={`Keterangan foto ${index + 1}`}
                                        error={form.errors[`captions.${index}`]}
                                    >
                                        <Input
                                            maxLength={500}
                                            value={form.data.captions[index] ?? ''}
                                            onChange={(event) => updateCaption(index, event.target.value)}
                                            placeholder="Contoh: proses pencucian blender selesai"
                                        />
                                    </Field>
                                </div>
                            ))}
                            {form.progress && (
                                <p className="text-sm text-muted">
                                    Mengunggah {form.progress.percentage}%...
                                </p>
                            )}
                            <Button type="submit" disabled={form.processing || form.data.photos.length === 0}>
                                {form.processing
                                    ? 'Mengunggah...'
                                    : `Kirim ${form.data.photos.length || ''} foto`}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    <h2 className="text-lg font-semibold text-text">Riwayat dokumentasi</h2>
                    {reports.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted">
                                Belum ada dokumentasi.
                            </CardContent>
                        </Card>
                    ) : (
                        reports.data.map((report) => (
                            <Card key={report.id}>
                                <CardContent className="space-y-4">
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <p className="text-sm font-medium text-text">
                                            {new Date(report.uploaded_at).toLocaleString('id-ID')}
                                        </p>
                                        <p className="text-sm text-muted">{report.uploader}</p>
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        {report.photos.map((photo) => (
                                            <div key={photo.id} className="overflow-hidden rounded-lg border border-border">
                                                <a href={photo.url} target="_blank" rel="noreferrer">
                                                    <img
                                                        src={photo.url}
                                                        alt={photo.caption || photo.original_name}
                                                        className="aspect-video w-full bg-page object-cover"
                                                    />
                                                    <div className="space-y-1 p-3">
                                                        <p className="text-sm font-medium text-text">
                                                            {photo.caption || 'Tanpa keterangan'}
                                                        </p>
                                                        <p className="truncate text-xs text-muted">
                                                            {photo.original_name}
                                                        </p>
                                                    </div>
                                                </a>
                                                <div className="flex flex-wrap gap-2 border-t border-border p-3">
                                                    <input
                                                        ref={(element) => {
                                                            photoInputRefs.current[photo.id] = element;
                                                        }}
                                                        type="file"
                                                        accept="image/jpeg,image/png,image/webp"
                                                        className="hidden"
                                                        onChange={(event) => replacePhoto(photo.id, event)}
                                                    />
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => photoInputRefs.current[photo.id]?.click()}
                                                    >
                                                        Ganti foto
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="destructive"
                                                        onClick={() => deletePhoto(photo)}
                                                    >
                                                        Hapus foto
                                                    </Button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>

                {reports.links.length > 3 && (
                    <nav className="flex flex-wrap gap-2" aria-label="Navigasi halaman dokumentasi">
                        {reports.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={`${link.label}-${index}`}
                                    href={link.url}
                                    preserveScroll
                                    className={`rounded-lg border px-3 py-2 text-sm ${
                                        link.active
                                            ? 'border-primary bg-primary text-white'
                                            : 'border-border bg-surface text-text'
                                    }`}
                                >
                                    {link.label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»')}
                                </Link>
                            ) : (
                                <span
                                    key={`${link.label}-${index}`}
                                    className="rounded-lg border border-border px-3 py-2 text-sm text-muted"
                                >
                                    {link.label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»')}
                                </span>
                            ),
                        )}
                    </nav>
                )}
            </div>
        </AppLayout>
    );
}
